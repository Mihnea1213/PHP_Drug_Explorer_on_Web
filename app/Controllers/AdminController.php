<?php
require_once __DIR__ . '/../Repositories/AdminRepository.php';

class AdminController {
    private AdminRepository $adminRepo;

    public function __construct() {
        $this->adminRepo = new AdminRepository();
    }

    private function checkAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["status" => "error", "message" => "Metoda HTTP nepermisa."]);
            exit;
        }
        if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Acces interzis!"]);
            exit;
        }
        $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if ($providedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $providedToken)) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Token CSRF invalid sau lipsa."]);
            exit;
        }
    }

    public function loginAdmin() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["status" => "error", "message" => "Metoda HTTP nepermisa."]);
            exit;
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Te rog introdu username si parola."]);
            return;
        }

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                if ($admin['needs_setup'] == 1) {
                    $_SESSION['pending_setup_admin_id'] = $admin['id'];
                    echo json_encode([
                        "status" => "setup_required", 
                        "message" => "Pentru siguranța sistemului, trebuie să îți schimbi parola inițială și să setezi întrebarea de securitate!"
                    ]);
                    return;
                }
            
                session_regenerate_id(true);
                $_SESSION['is_admin'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                echo json_encode([
                    "status" => "success",
                    "message" => "Login efectuat cu succes!",
                    "csrf_token" => $_SESSION['csrf_token']
                ]);
            } else {
                http_response_code(401);
                echo json_encode(["status" => "error", "message" => "Date de autentificare incorecte."]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Eroare de server."]);
        }
    }

    private function getDrugId(PDO $db, string $name): ?int {
        $name = trim($name);
        if (empty($name) || $name == "Total") return null;
        $stmt = $db->prepare("INSERT OR IGNORE INTO drugs (name) VALUES (?)");
        $stmt->execute([$name]);
        $stmt = $db->prepare("SELECT id FROM drugs WHERE name = ?");
        $stmt->execute([$name]);
        return (int)$stmt->fetchColumn() ?: null;
    }

    public function importCsv() {
        $this->checkAuth();
        $year = filter_input(INPUT_POST, 'year', FILTER_VALIDATE_INT);
        $dataType = $_POST['data_type'] ?? '';

        if (!$year || !$dataType || !isset($_FILES['csv_file'])) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Lipsesc parametri: an, tip date sau fișier."]);
            return;
        }

        $file = $_FILES['csv_file'];
        
        try {
            $db = Database::getInstance();
            $tableMap = [
                'tdi' => 'treatment_admissions',
                'urgente' => 'medical_emergencies',
                'capturi' => 'seizures',
                'infractiuni' => 'offences',
                'prevenire' => 'prevention_campaigns'
            ];
            
            if (!array_key_exists($dataType, $tableMap)) throw new Exception("Tip de date invalid.");
            $tableName = $tableMap[$dataType];

            $stmtCheck = $db->prepare("SELECT COUNT(*) FROM $tableName WHERE year = ?");
            $stmtCheck->execute([$year]);
            $exists = $stmtCheck->fetchColumn();

            if ($exists > 0) {
                http_response_code(409);
                echo json_encode(["status" => "error", "message" => "EXISTĂ DEJA DATE! Pentru anul $year la categoria selectată există deja $exists înregistrări. Operațiune anulată."]);
                return;
            }

            $handle = fopen($file['tmp_name'], "r");
            $recordsImported = 0;
            $db->beginTransaction();

            switch($dataType) {
                case 'capturi':
                    $row = 0;
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        $row++;
                        if ($row <= 3 || empty(trim($data[0] ?? ''))) continue;
                        $drugName = trim($data[0]);
                        $drugId = $this->getDrugId($db, $drugName);
                        if (!$drugId) continue;
                        for ($col = 1; $col <= 4; $col++) {
                            if (isset($data[$col]) && is_numeric(trim($data[$col])) && (float)$data[$col] > 0) {
                                $stmt = $db->prepare("INSERT INTO seizures (drug_id, quantity, unit_id, year) VALUES (?, ?, ?, ?)");
                                $stmt->execute([$drugId, (float)$data[$col], $col, $year]);
                                $recordsImported++;
                            }
                        }
                    }
                    break;
                case 'urgente':
                    $drugMap = [1 => 'Canabis', 2 => 'Stimulanți', 3 => 'Opiacee', 4 => 'NSP'];
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (empty($data) || !isset($data[0])) continue;
                        $firstCol = trim($data[0], " \t\n\r\0\x0B\"");
                        if ($firstCol === 'Masculin' || $firstCol === 'Feminin') {
                            $genderId = ($firstCol === 'Masculin') ? 1 : 2;
                            foreach ($drugMap as $colIndex => $drugName) {
                                if (isset($data[$colIndex]) && is_numeric($data[$colIndex])) {
                                    $drugId = $this->getDrugId($db, $drugName);
                                    $db->prepare("INSERT INTO medical_emergencies (drug_id, case_count, year, category_age, gender_id) VALUES (?, ?, ?, ?, ?)")
                                       ->execute([$drugId, (int)$data[$colIndex], $year, 'Total', $genderId]);
                                    $recordsImported++;
                                }
                            }
                        }
                        if (in_array($firstCol, ['<25', '25-34', '>35'])) {
                            foreach ($drugMap as $colIndex => $drugName) {
                                if (isset($data[$colIndex]) && is_numeric($data[$colIndex])) {
                                    $drugId = $this->getDrugId($db, $drugName);
                                    $db->prepare("INSERT INTO medical_emergencies (drug_id, case_count, year, category_age, gender_id) VALUES (?, ?, ?, ?, ?)")
                                       ->execute([$drugId, (int)$data[$colIndex], $year, $firstCol, 3]);
                                    $recordsImported++;
                                }
                            }
                        }
                    }
                    break;
                case 'infractiuni':
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (empty($data) || !isset($data[0])) continue;
                        $label = trim($data[0], " \t\n\r\0\x0B\"");
                        if (in_array($label, ['Persoane cercetate', 'Persoane trimise în judecată', 'Persoane condamnate']) || strpos($label, 'Art.') !== false || strpos($label, 'Legea nr. 194') !== false) {
                            $db->prepare("INSERT INTO offences (category, count_value, year) VALUES (?, ?, ?)")
                               ->execute([$label, (int)$data[1], $year]);
                            $recordsImported++;
                        }
                        if ($label === 'Bărbați' || $label === 'Femei') {
                            $genderId = ($label === 'Bărbați') ? 1 : 2;
                            $db->prepare("INSERT INTO offences (category, count_value, year, gender_id, is_minor) VALUES (?, ?, ?, ?, ?)")
                               ->execute(['Condamnati pe sex', (int)$data[1], $year, $genderId, 0]);
                            $recordsImported++;
                            if (isset($data[2]) && $data[2] !== '') {
                                $db->prepare("INSERT INTO offences (category, count_value, year, gender_id, is_minor) VALUES (?, ?, ?, ?, ?)")
                                   ->execute(['Condamnati pe sex', (int)$data[2], $year, $genderId, 1]);
                                $recordsImported++;
                            }
                        }
                    }
                    break;
                case 'prevenire':
                    $currentType = 'Proiect National';
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (empty($data) || !isset($data[0]) || trim($data[0]) === '') continue;
                        $label = preg_replace('/^[\xef\xbb\xbf]+/', '', trim($data[0], " \t\n\r\0\x0B\""));
                        $labelUpper = mb_strtoupper($label, 'UTF-8');
                        if (strpos($labelUpper, 'CAMPANII NAȚIONALE') === 0 || strpos($labelUpper, 'CAMPANII NATIONALE') === 0) { $currentType = 'Campanie'; continue; }
                        if (strpos($labelUpper, 'ACTIVITĂȚI DE PREVENIRE') === 0 || strpos($labelUpper, 'ACTIVITATI DE PREVENIRE') === 0) { $currentType = 'Activitate'; continue; }
                        if (strpos($labelUpper, 'PROIECTE NAȚIONALE') === 0 || strpos($labelUpper, 'PROIECTE NATIONALE') === 0) { $currentType = 'Proiect National'; continue; }
                        if (strpos($labelUpper, 'BENEFICIARI') !== false || strpos($labelUpper, 'CADRE DIDACTICE') !== false) continue;
                        
                        $cleanName = $label; $targetAudience = 'General'; $activities = null; $participants = 0;
                        
                        if ($currentType === 'Activitate') {
                            $targetAudience = trim(str_ireplace(['În mediul ', 'În '], '', $label));
                            $cleanName = 'Activitati preventive - ' . ucfirst($targetAudience);
                            $actVal = preg_replace('/[^0-9]/', '', $data[1] ?? '');
                            $activities = ($actVal !== '') ? (int)$actVal : null;
                            $participantsStr = implode(" ", array_slice($data, 2));
                            preg_match_all('!\d+!', $participantsStr, $matches);
                            $participants = array_sum($matches[0]);
                        } else if ($currentType === 'Campanie') {
                            $targetAudience = 'Publicul larg';
                            $cleanName = trim(preg_replace('/\([^)]*\d{4}[^)]*\)/', '', $label));
                            $participants = (int)preg_replace('/[^0-9]/', '', $data[1] ?? '0');
                        } else {
                            if (preg_match('/\((Nivel.*?|adresat.*?)\)/i', $label, $match)) {
                                $targetAudience = ucfirst(trim($match[1]));
                                $cleanName = trim(str_replace($match[0], '', $label));
                            } else { $targetAudience = 'General / Nedefinit'; }
                            if (preg_match('/(\d+)\s*activit[^\/]*\/proiect/iu', $cleanName, $m)) { $activities = (int)$m[1]; } 
                            elseif (preg_match('/(\d+)\s*ore\/proiect/iu', $cleanName, $m)) { $activities = (int)$m[1]; }
                            $cleanName = preg_replace('/-?\s*\d+\s*activit[^\/]*\/proiect/iu', '', $cleanName);
                            $cleanName = preg_replace('/-?\s*minimum\s*\d+\s*ore\/proiect/iu', '', $cleanName);
                            $cleanName = trim($cleanName);
                            $participants = (int)preg_replace('/[^0-9]/', '', $data[1] ?? '0');
                        }
                        
                        if ($participants > 0 || $activities > 0) {
                            $db->prepare("INSERT INTO prevention_campaigns (name, type, target_audience, activity_count, participants_count, year) VALUES (?, ?, ?, ?, ?, ?)")
                               ->execute([$cleanName, $currentType, $targetAudience, $activities, $participants, $year]);
                            $recordsImported++;
                        }
                    }
                    break;
                case 'tdi':
                    $currentSection = null;
                    $headers = [];
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        if (empty($data) || !isset($data[0]) || trim($data[0]) === '') continue;
                        $firstCol = preg_replace('/^[\xef\xbb\xbf]+/', '', trim($data[0], " \t\n\r\0\x0B\""));
                        if (strpos($firstCol, 'funcție de drogul principal de consum și regimul') !== false) { $currentSection = 'regimen'; $headers = fgetcsv($handle, 1000, ","); continue; }
                        if (strpos($firstCol, 'funcție de drogul principal de consum și sex') !== false) { $currentSection = 'sex'; $headers = fgetcsv($handle, 1000, ","); continue; }
                        if (strpos($firstCol, 'funcție de drogul principal de consum și categoria de vârstă') !== false) { $currentSection = 'age'; $headers = fgetcsv($handle, 1000, ","); continue; }
                        if (strpos($firstCol, 'Admiterile la tratament, în funcție de') !== false) { $currentSection = 'other'; continue; }
                        
                        if (in_array($currentSection, ['regimen', 'sex', 'age']) && !empty($firstCol)) {
                            $drugName = preg_replace('/^\d+(\.\d+)?\.?\s*/', '', $firstCol);
                            $drugName = trim(str_ireplace(['(Total)', '(1)', '(fără prescripție)'], '', $drugName));
                            if (empty($drugName) || stripos($drugName, 'Total general') !== false) continue;
                            
                            $drugId = $this->getDrugId($db, $drugName);
                            if (!$drugId) continue;
                            
                            foreach ($headers as $index => $headerName) {
                                $headerName = preg_replace('/^[\xef\xbb\xbf]+/', '', trim($headerName));
                                if ($index == 0 || empty($headerName) || stripos($headerName, 'total') !== false) continue;
                                $val = (int)preg_replace('/[^0-9]/', '', $data[$index] ?? '0');
                                if ($val === 0) continue;
                                
                                $age = 'Total'; $gender = null; $regimen = 'Total';
                                if ($currentSection == 'regimen') { $regimen = $headerName; } 
                                elseif ($currentSection == 'sex') { $gender = ($headerName == 'Masculin') ? 1 : (($headerName == 'Feminin') ? 2 : 3); } 
                                elseif ($currentSection == 'age') { $age = $headerName; }
                                
                                $db->prepare("INSERT INTO treatment_admissions (drug_id, admission_count, year, category_age, gender_id, treatment_type) VALUES (?, ?, ?, ?, ?, ?)")
                                   ->execute([$drugId, $val, $year, $age, $gender, $regimen]);
                                $recordsImported++;
                            }
                        }
                    }
                    break;
                default:
                    throw new Exception("Tipul de date selectat nu există sau nu este implementat.");
            }

            fclose($handle);
            $db->commit();

            echo json_encode([
                "status" => "success",
                "message" => "Import realizat cu succes! Au fost adăugate $recordsImported înregistrări pentru anul $year."
            ]);
        } catch (Exception $e) {
            if (isset($db)) $db->rollBack();
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Eroare DB: " . $e->getMessage()]);
        }
    }

    //Actiunea pt stergerea unui singur an
    public function deleteSpecificYear() {
        $this->checkAuth();
        
        $data = json_decode(file_get_contents("php://input"), true);
        $year = filter_var($data['year'] ?? null, FILTER_VALIDATE_INT);
        $dataType = $data['data_type'] ?? '';

        if (!$year || !$dataType) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Date incomplete."]);
            return;
        }

        try {
            $deletedCount = $this->adminRepo->deleteDataByYear($dataType, $year);
            if ($deletedCount > 0) {
                echo json_encode(["status" => "success", "message" => "Au fost sterse $deletedCount inregistrari din categoria $dataType pentru anul $year."]);
            } else {
                echo json_encode(["status" => "info", "message" => "Nu s-a gasit nicio inregistrare pentru anul si categoria specificate."]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }

    //Stergem tot
    public function nukeAllData() {
        $this->checkAuth();

        try {
            $this->adminRepo->nukeDatabase();
            echo json_encode(["status" => "success", "message" => "Baza de date a fost curatata cu succes. Conturile au ramas intacte."]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }

    // Actiune pentru Setup Initial Admin
    public function firstTimeSetup() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }

        if (!isset($_SESSION['pending_setup_admin_id'])) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Nu ești autorizat să faci acest setup."]);
            return;
        }

        $data = json_decode(file_get_contents("php://input"), true);
        $newPass = $data['new_password'] ?? '';
        $confirmPass = $data['confirm_password'] ?? '';
        $questionId = filter_var($data['question_id'] ?? null, FILTER_VALIDATE_INT);
        $answer = trim($data['security_answer'] ?? '');

        if (empty($newPass) || empty($confirmPass) || !$questionId || empty($answer)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Toate câmpurile sunt obligatorii."]);
            return;
        }

        if ($newPass !== $confirmPass) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Parolele noi nu coincid!"]);
            return;
        }

        if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $newPass)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Parola trebuie să aibă minim 8 caractere, o majusculă și o cifră."]);
            return;
        }

        $passHash = password_hash($newPass, PASSWORD_DEFAULT);
        $ansHash = password_hash(strtolower($answer), PASSWORD_DEFAULT);
        $adminId = $_SESSION['pending_setup_admin_id'];

        try {
            $this->adminRepo->updateAdminSetup($adminId, $passHash, $questionId, $ansHash);
            unset($_SESSION['pending_setup_admin_id']);
            echo json_encode(["status" => "success", "message" => "Setup complet! Contul tău este securizat. Acum te poți loga."]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Eroare la baza de date."]);
        }
    }

    public function logout() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        unset($_SESSION['is_admin'], $_SESSION['admin_id'], $_SESSION['csrf_token']);
        echo json_encode(["status" => "success", "message" => "Admin deconectat."]);
    }
}
?>