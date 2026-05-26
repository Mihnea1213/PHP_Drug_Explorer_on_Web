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
        unset($_SESSION['is_admin']);
        unset($_SESSION['admin_id']);
        unset($_SESSION['csrf_token']);
        
        session_destroy();
        echo json_encode(["status" => "success", "message" => "Admin deconectat."]);
    }
}
?>