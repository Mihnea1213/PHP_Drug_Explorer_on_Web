<?php
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    echo "Pregatim nomenclatoarele...\n";
    $genders = ['Masculin', 'Feminin', 'Necunoscut'];
    foreach($genders as $g){
        $db->prepare("INSERT OR IGNORE INTO genders (name) VALUES (?)")->execute([$g]);
    }
    $units = ['Grame', 'Comprimate', 'Doze/Buc', 'Mililitri'];
    foreach ($units as $u) {
        $db->prepare("INSERT OR IGNORE INTO units (name) VALUES (?)")->execute([$u]);
    }
    function getDrugId($db, $name) {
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
    $fileCapturi = __DIR__ . '/../data_sources/capturi-droguri.csv';
    if(!file_exists($fileCapturi)) {
        echo "EROARE: Fisierul capturi-droguri.csv nu a fost gasit la $fileCapturi\n";
    } else {
        echo "Procesam Capturi...\n";
        $handle = fopen($fileCapturi, "r");
        $row = 0; $count = 0;
        while (($data = fgetcsv($handle, 1000, ",")) != FALSE) {
            $row++;
            if ($row <= 3 || empty($data[0])) continue;
            $drugName = trim($data[0]);
            $drugId = getDrugId($db, $drugName);
            if (!$drugId) continue;
            for ($col = 1; $col <= 4; $col++) {
                if (isset($data[$col]) && is_numeric($data[$col]) && (float)$data[$col] > 0) {
                    $stmt = $db->prepare("INSERT INTO seizures (drug_id, quantity, unit_id, year) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$drugId, (float)$data[$col], $col, 2021]);
                    $count++;
                }
            }
        }
        fclose($handle);
        echo "Capturi 2021: Am importat $count valori reale!\n";
    }

    //IMPORT URGENTE
    $fileUrgente = __DIR__ . '/../data_sources/urgente_medicale_2021.csv';
    if(!file_exists($fileUrgente)) {
        echo "EROARE: Fisierul urgente_medicale_2021.csv nu a fost gasit la $fileUrgente\n";
    } else {
        echo "Procesam Urgente 2021...\n";
        $handle = fopen($fileUrgente, "r");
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
                           ->execute([$drugId, (int)$data[$colIndex], 2021, 'Total', $genderId]);
                        $countU++;
                    }
                }
            }
            if (in_array($firstCol, ['<25', '25-34', '>35'])) {
                foreach ($drugMap as $colIndex => $drugName) {
                    if (isset($data[$colIndex]) && is_numeric($data[$colIndex])) {
                        $drugId = getDrugId($db, $drugName);
                        $db->prepare("INSERT INTO medical_emergencies (drug_id, case_count, year, category_age, gender_id) VALUES (?, ?, ?, ?, ?)")
                           ->execute([$drugId, (int)$data[$colIndex], 2021, $firstCol, 3]);
                        $countU++;
                    }
                }
            }
        }
        fclose($handle);
        echo "Urgente 2021: Am importat $countU statistici!\n";
    }

    // Adaugă asta în core/import_real_data.php pentru secțiunea OFFENCES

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

    echo "\nBaza de date este acum populata cu date oficiale ANA.\n";
} catch (Exception $e) {
    echo "EROARE: " . $e->getMessage();
}