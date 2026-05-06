<?php
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    echo "Pregatim nomenclatoarele...\n";
    $genders = ['Masculin', 'Feminin', 'Necunoscut'];
    foreach ($genders as $g) {
        $db->prepare("INSERT OR IGNORE INTO genders (name) VALUES (?)")->execute([$g]);
    }
    $units = ['Grame', 'Comprimate', 'Doze/Buc', 'Mililitri'];
    foreach ($units as $u) {
        $db->prepare("INSERT OR IGNORE INTO units (name) VALUES (?)")->execute([$u]);
    }
    function getDrugId($db, $name)
    {
        $name = trim($name);
        if (empty($name) || $name == "Total") return null;
        $stmt = $db->prepare("INSERT OR IGNORE INTO drugs (name) VALUES (?)");
        $stmt->execute([$name]);
        $stmt = $db->prepare("SELECT id FROM drugs WHERE name = ?");
        $stmt->execute([$name]);
        return $stmt->fetchColumn();
    }
    echo "Nomenclatoare pregatite.\n";

    //IMPORT CAPTURI
    $capturiFiles = [
        2021 => __DIR__ . '/../data_sources/capturi-droguri.csv',
        2022 => __DIR__ . '/../data_sources/capturi-droguri-2022.csv'
    ];

    foreach ($capturiFiles as $year => $filePath) {
        if (!file_exists($filePath)) {
            echo "Eroare: Fisierul de capturi pentru $year nu a fost gasit la $filePath\n";
            continue;
        } else {
            echo "Procesam Capturi $year...\n";;
            $handle = fopen($filePath, "r");
            $row = 0;
            $count = 0;
            while (($data = fgetcsv($handle, 1000, ",")) != FALSE) {
                $row++;
                if ($row <= 3 || empty(trim($data[0] ?? ''))) continue;
                $drugName = trim($data[0]);
                $drugId = getDrugId($db, $drugName);
                if (!$drugId) continue;
                for ($col = 1; $col <= 4; $col++) {
                    if (isset($data[$col]) && is_numeric(trim($data[$col])) && (float)$data[$col] > 0) {
                        $stmt = $db->prepare("INSERT INTO seizures (drug_id, quantity, unit_id, year) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$drugId, (float)$data[$col], $col, $year]);
                        $count++;
                    }
                }
            }
            fclose($handle);
            echo "Capturi $year: Am importat $count inregistrari!\n";
        }
    }

    //IMPORT URGENTE
    $urgenteFiles = [
        2015 => __DIR__ . '/../data_sources/urgente-medicale-2016.csv',
        2016 => __DIR__ . '/../data_sources/urgente-medicale-rn2017.csv',
        2017 => __DIR__ . '/../data_sources/dategovrourgente-medicale-rn2018.csv',
        2018 => __DIR__ . '/../data_sources/urgente-medicale-rn2019datagov.csv',
        2019 => __DIR__ . '/../data_sources/urgente-medicale-rn2020-datagov.csv',
        2020 => __DIR__ . '/../data_sources/urgente-medicale-rn2021-datagov.csv',
        2021 => __DIR__ . '/../data_sources/urgente_medicale_2021.csv',
        2022 => __DIR__ . '/../data_sources/urgente_medicale_2022.csv'
    ];

    foreach ($urgenteFiles as $year => $filePath) {
        if (!file_exists($filePath)) {
            echo "Eroare: Fisierul urgente_medicale pentru $year nu a fost gasit.\n";
            continue;
        } else {
            echo "Procesam Urgente $year...\n";
            $handle = fopen($filePath, "r");
            $countU = 0;
            $drugMap = [1 => 'Canabis', 2 => 'Stimulanți', 3 => 'Opiacee', 4 => 'NSP'];
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (empty($data) || !isset($data[0])) continue;
                $firstCol = trim($data[0], " \t\n\r\0\x0B\"");
                if ($firstCol === 'Masculin' || $firstCol === 'Feminin') {
                    $genderId = ($firstCol === 'Masculin') ? 1 : 2;
                    foreach ($drugMap as $colIndex => $drugName) {
                        if (isset($data[$colIndex]) && is_numeric($data[$colIndex])) {
                            $drugId = getDrugId($db, $drugName);
                            $db->prepare("INSERT INTO medical_emergencies (drug_id, case_count, year, category_age, gender_id) VALUES (?, ?, ?, ?, ?)")
                                ->execute([$drugId, (int)$data[$colIndex], $year, 'Total', $genderId]);
                            $countU++;
                        }
                    }
                }
                if (in_array($firstCol, ['<25', '25-34', '>35'])) {
                    foreach ($drugMap as $colIndex => $drugName) {
                        if (isset($data[$colIndex]) && is_numeric($data[$colIndex])) {
                            $drugId = getDrugId($db, $drugName);
                            $db->prepare("INSERT INTO medical_emergencies (drug_id, case_count, year, category_age, gender_id) VALUES (?, ?, ?, ?, ?)")
                                ->execute([$drugId, (int)$data[$colIndex], $year, $firstCol, 3]);
                            $countU++;
                        }
                    }
                }
            }
            fclose($handle);
            echo "Urgente $year: Am importat $countU statistici!\n";
        }
    }

    $offenceFiles = [
        2021 => __DIR__ . '/../data_sources/infractionalitate.csv',
        2022 => __DIR__ . '/../data_sources/infractionalitate-2022.csv'
    ];

    foreach ($offenceFiles as $year => $filePath) {
        if (!file_exists($filePath)) {
            echo "Atenție: Fisierul pentru $year nu exista.\n";
            continue;
        }

        $handle = fopen($filePath, "r");
        echo "Procesam criminalitate $year...\n";

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (empty($data) || !isset($data[0])) continue;
            $label = trim($data[0], " \t\n\r\0\x0B\"");
            if (in_array($label, ['Persoane cercetate', 'Persoane trimise în judecată', 'Persoane condamnate'])) {
                $db->prepare("INSERT INTO offences (category, count_value, year) VALUES (?, ?, ?)")
                    ->execute([$label, (int)$data[1], $year]);
            }
            if (strpos($label, 'Art.') !== false || strpos($label, 'Legea nr. 194') !== false) {
                $db->prepare("INSERT INTO offences (category, count_value, year) VALUES (?, ?, ?)")
                    ->execute([$label, (int)$data[1], $year]);
            }
            if ($label === 'Bărbați' || $label === 'Femei') {
                $genderId = ($label === 'Bărbați') ? 1 : 2;
                $db->prepare("INSERT INTO offences (category, count_value, year, gender_id, is_minor) VALUES (?, ?, ?, ?, ?)")
                    ->execute(['Condamnati pe sex', (int)$data[1], $year, $genderId, 0]);
                if (isset($data[2]) && $data[2] !== '') {
                    $db->prepare("INSERT INTO offences (category, count_value, year, gender_id, is_minor) VALUES (?, ?, ?, ?, ?)")
                        ->execute(['Condamnati pe sex', (int)$data[2], $year, $genderId, 1]);
                }
            }
        }
        fclose($handle);
    }

    $prevenireFiles = [
        2021 => __DIR__ . '/../data_sources/prevenire.csv',
        2022 => __DIR__ . '/../data_sources/proiecte-si-campanii-2022.csv'
    ];

    foreach ($prevenireFiles as $year => $filePath) {
        if (!file_exists($filePath)) continue;
        echo "Procesam prevenire $year...\n";
        $handle = fopen($filePath, "r");
        $currentType = 'Proiect National';
        $countP = 0;
        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            if (empty($data) || !isset($data[0]) || trim($data[0]) === '') continue;
            $label = preg_replace('/^[\xef\xbb\xbf]+/', '', trim($data[0], " \t\n\r\0\x0B\""));
            $labelUpper = mb_strtoupper($label, 'UTF-8');
            if (strpos($labelUpper, 'CAMPANII NAȚIONALE') === 0 || strpos($labelUpper, 'CAMPANII NATIONALE') === 0) {
                $currentType = 'Campanie';
                continue;
            }
            if (strpos($labelUpper, 'ACTIVITĂȚI DE PREVENIRE') === 0 || strpos($labelUpper, 'ACTIVITATI DE PREVENIRE') === 0) {
                $currentType = 'Activitate';
                continue;
            }
            if (strpos($labelUpper, 'PROIECTE NAȚIONALE') === 0 || strpos($labelUpper, 'PROIECTE NATIONALE') === 0) {
                $currentType = 'Proiect National';
                continue;
            }
            if (strpos($labelUpper, 'BENEFICIARI') !== false || strpos($labelUpper, 'CADRE DIDACTICE') !== false) continue;
            $cleanName = $label;
            $targetAudience = 'General';
            $activities = null;
            $participants = 0;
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
                } else {
                    $targetAudience = 'General / Nedefinit';
                }
                if (preg_match('/(\d+)\s*activit[^\/]*\/proiect/iu', $cleanName, $m)) {
                    $activities = (int)$m[1];
                } elseif (preg_match('/(\d+)\s*ore\/proiect/iu', $cleanName, $m)) {
                    $activities = (int)$m[1];
                }
                $cleanName = preg_replace('/-?\s*\d+\s*activit[^\/]*\/proiect/iu', '', $cleanName);
                $cleanName = preg_replace('/-?\s*minimum\s*\d+\s*ore\/proiect/iu', '', $cleanName);
                $cleanName = trim($cleanName);
                $participants = (int)preg_replace('/[^0-9]/', '', $data[1] ?? '0');
            }
            if ($participants > 0 || $activities > 0) {
                $stmt = $db->prepare("INSERT INTO prevention_campaigns (name, type, target_audience, activity_count, participants_count, year) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$cleanName, $currentType, $targetAudience, $activities, $participants, $year]);
                $countP++;
            }
        }
        fclose($handle);
        echo "Prevenire $year: Am importat $countP randuri curate.\n";
    }

    //IMPORT TDI (CONSUM / TRATAMENT)
    $tdiFiles = [
        2014 => __DIR__ . '/../data_sources/admiterea-la-tratament.csv',
        2015 => __DIR__ . '/../data_sources/admiterea-la-tratament-2016.csv',
        2016 => __DIR__ . '/../data_sources/tdi-date-guvern-2016.csv',
        2017 => __DIR__ . '/../data_sources/tdi-date-guvern-2017.csv',
        2018 => __DIR__ . '/../data_sources/tdi-date-guvern-2018.csv',
        2019 => __DIR__ . '/../data_sources/tdi-date-guvern-2019.csv',
        2020 => __DIR__ . '/../data_sources/tdi-date-guvern-2020.csv',
        2021 => __DIR__ . '/../data_sources/tdi-date-guvern-2021.csv',
        2022 => __DIR__ . '/../data_sources/tdi-date-guvern-2022.csv'
    ];

    foreach ($tdiFiles as $year => $filePath) {
        if (!file_exists($filePath)) {
            echo "Atenție: Fisierul TDI pentru $year nu a fost gasit.\n";
            continue;
        } else {
            echo "Procesam datele de consum (TDI) pe $year...\n";
            $handle = fopen($filePath, "r");
            $currentSection = null;
            $headers = [];
            $countT = 0;
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (empty($data) || !isset($data[0]) || trim($data[0]) === '') continue;
                $firstCol = preg_replace('/^[\xef\xbb\xbf]+/', '', trim($data[0], " \t\n\r\0\x0B\""));
                if (strpos($firstCol, 'funcție de drogul principal de consum și regimul') !== false) {
                    $currentSection = 'regimen';
                    $headers = fgetcsv($handle, 1000, ",");
                    continue;
                }
                if (strpos($firstCol, 'funcție de drogul principal de consum și sex') !== false) {
                    $currentSection = 'sex';
                    $headers = fgetcsv($handle, 1000, ",");
                    continue;
                }
                if (strpos($firstCol, 'funcție de drogul principal de consum și categoria de vârstă') !== false) {
                    $currentSection = 'age';
                    $headers = fgetcsv($handle, 1000, ",");
                    continue;
                }
                if (strpos($firstCol, 'Admiterile la tratament, în funcție de') !== false) {
                    $currentSection = 'other';
                    continue;
                }
                if (in_array($currentSection, ['regimen', 'sex', 'age']) && !empty($firstCol)) {
                    $drugName = preg_replace('/^\d+(\.\d+)?\.?\s*/', '', $firstCol);
                    $drugName = trim(str_ireplace(['(Total)', '(1)', '(fără prescripție)'], '', $drugName));
                    if (empty($drugName) || stripos($drugName, 'Total general') !== false) continue;
                    $drugId = getDrugId($db, $drugName);
                    if (!$drugId) continue;
                    foreach ($headers as $index => $headerName) {
                        $headerName = preg_replace('/^[\xef\xbb\xbf]+/', '', trim($headerName));
                        if ($index == 0 || empty($headerName) || stripos($headerName, 'total') !== false) continue;
                        $val = (int)preg_replace('/[^0-9]/', '', $data[$index] ?? '0');
                        if ($val === 0) continue;
                        $age = 'Total';
                        $gender = null;
                        $regimen = 'Total';
                        if ($currentSection == 'regimen') {
                            $regimen = $headerName;
                        } elseif ($currentSection == 'sex') {
                            $gender = ($headerName == 'Masculin') ? 1 : (($headerName == 'Feminin') ? 2 : 3);
                        } elseif ($currentSection == 'age') {
                            $age = $headerName;
                        }
                        $db->prepare("INSERT INTO treatment_admissions (drug_id, admission_count, year, category_age, gender_id, treatment_type) VALUES (?, ?, ?, ?, ?, ?)")
                            ->execute([$drugId, $val, $year, $age, $gender, $regimen]);
                        $countT++;
                    }
                }
            }
            fclose($handle);
            echo "Consum/Tratament $year: Am importat $countT statistici TDI.\n";
        }
    }

    echo "\nBaza de date este acum populata cu date oficiale ANA.\n";
} catch (Exception $e) {
    echo "EROARE: " . $e->getMessage();
}
