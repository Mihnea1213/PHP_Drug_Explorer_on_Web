<?php
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    $existing = (int)$db->query("SELECT COUNT(*) FROM treatment_admissions")->fetchColumn();
    if ($existing > 0) {
        echo "Sample data already present ($existing TDI rows). Use admin Nuke first if you want to re-seed.\n";
        exit;
    }

    $db->beginTransaction();

    $drugs = [1, 2, 3, 4, 5];
    $years = range(2015, 2022);
    mt_srand(42);

    $tdiStmt = $db->prepare("INSERT INTO treatment_admissions (drug_id, admission_count, year, category_age, gender_id, treatment_type) VALUES (?, ?, ?, ?, ?, ?)");
    $baseTdi = [1 => 220, 2 => 180, 3 => 340, 4 => 90, 5 => 160];
    foreach ($years as $yi => $year) {
        foreach ($drugs as $drugId) {
            $base = $baseTdi[$drugId];
            $trend = (int)round($base * (1 + 0.06 * $yi + (mt_rand(-20, 20) / 100)));
            $tdiStmt->execute([$drugId, $trend, $year, 'Total', null, 'Total']);
            $tdiStmt->execute([$drugId, (int)round($trend * 0.35), $year, '<25', null, 'Total']);
            $tdiStmt->execute([$drugId, (int)round($trend * 0.45), $year, '25-34', null, 'Total']);
            $tdiStmt->execute([$drugId, (int)round($trend * 0.20), $year, '>35', null, 'Total']);
            $tdiStmt->execute([$drugId, (int)round($trend * 0.78), $year, 'Total', 1, 'Total']);
            $tdiStmt->execute([$drugId, (int)round($trend * 0.22), $year, 'Total', 2, 'Total']);
            $tdiStmt->execute([$drugId, (int)round($trend * 0.65), $year, 'Total', null, 'Regim ambulatoriu']);
            $tdiStmt->execute([$drugId, (int)round($trend * 0.35), $year, 'Total', null, 'Regim internare']);
        }
    }

    $emStmt = $db->prepare("INSERT INTO medical_emergencies (drug_id, case_count, year, category_age, gender_id) VALUES (?, ?, ?, ?, ?)");
    $baseEm = [1 => 380, 2 => 240, 3 => 410, 4 => 130, 5 => 290];
    foreach ($years as $yi => $year) {
        foreach ($drugs as $drugId) {
            $base = $baseEm[$drugId];
            $trend = (int)round($base * (1 + 0.04 * $yi + (mt_rand(-15, 25) / 100)));
            $emStmt->execute([$drugId, $trend, $year, 'Total', null]);
            $emStmt->execute([$drugId, (int)round($trend * 0.40), $year, '<25', 3]);
            $emStmt->execute([$drugId, (int)round($trend * 0.42), $year, '25-34', 3]);
            $emStmt->execute([$drugId, (int)round($trend * 0.18), $year, '>35', 3]);
        }
    }

    $sezStmt = $db->prepare("INSERT INTO seizures (drug_id, quantity, unit_id, year) VALUES (?, ?, ?, ?)");
    $baseSez = [1 => 1500, 2 => 80, 3 => 35, 4 => 5000, 5 => 1200];
    $unitMap = [1 => 1, 2 => 1, 3 => 1, 4 => 2, 5 => 1];
    foreach ($years as $yi => $year) {
        foreach ($drugs as $drugId) {
            $qty = $baseSez[$drugId] * (1 + 0.10 * $yi + (mt_rand(-30, 30) / 100));
            $sezStmt->execute([$drugId, round($qty, 2), $unitMap[$drugId], $year]);
        }
    }

    $offStmt = $db->prepare("INSERT INTO offences (category, count_value, year, drug_id, gender_id, is_minor) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($years as $yi => $year) {
        $base = 800 + $yi * 30;
        $offStmt->execute(['Persoane cercetate', $base + mt_rand(-50, 50), $year, null, null, null]);
        $offStmt->execute(['Persoane trimise în judecată', (int)round($base * 0.55) + mt_rand(-30, 30), $year, null, null, null]);
        $offStmt->execute(['Persoane condamnate', (int)round($base * 0.30) + mt_rand(-20, 20), $year, null, null, null]);
    }

    $pcStmt = $db->prepare("INSERT INTO prevention_campaigns (name, type, target_audience, activity_count, participants_count, year) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($years as $yi => $year) {
        $pcStmt->execute(["Campanie nationala antidrog $year", 'Campanie', 'Publicul larg', null, 5000 + $yi * 800 + mt_rand(-500, 1000), $year]);
        $pcStmt->execute(["Proiect MESAJ $year", 'Proiect National', 'Nivel preuniversitar', 4, 1200 + $yi * 150, $year]);
        $pcStmt->execute(["Activitati prevenire scolar $year", 'Activitate', 'Scolar', 25 + $yi * 3, 800 + $yi * 100, $year]);
    }

    $db->commit();

    echo "Sample data seeded.\n";
    echo "TDI rows:        " . $db->query("SELECT COUNT(*) FROM treatment_admissions")->fetchColumn() . "\n";
    echo "Emergency rows:  " . $db->query("SELECT COUNT(*) FROM medical_emergencies")->fetchColumn() . "\n";
    echo "Seizure rows:    " . $db->query("SELECT COUNT(*) FROM seizures")->fetchColumn() . "\n";
    echo "Offence rows:    " . $db->query("SELECT COUNT(*) FROM offences")->fetchColumn() . "\n";
    echo "Campaign rows:   " . $db->query("SELECT COUNT(*) FROM prevention_campaigns")->fetchColumn() . "\n";
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
?>
