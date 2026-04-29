<?php
require_once '/../config/Database.php';

try {
    $db = Database::getInstance();
    echo "Incepem popularea bazei de date...\n";
    $drugs = ['Canabis', 'Heroină', 'Cocaină', 'MDMA', 'Amfetamine'];
    $stmt = $db->prepare("INSERT OR IGNORE INTO drugs (name, category) VALUES (?, ?)");
    foreach ($drugs as $name) {
        $stmt->execute([$name, 'Risc Ridicat']);
    }
    echo "Droguri inserate.\n";
    $units = ['kg', 'g', 'comprimante', 'doze', 'ml'];
    $stmt = $db->prepare("INSERT OR IGNORE INTO units (name) VALUES (?)");
    foreach ($units as $u) {
        $stmt->execute([$u]);
    }
    echo "Unitati de masura inserate.\n";
    $seizuresData = [
        [1, 50.5, 1, 'Iasi', 2024],
        [1, 120.0, 1, 'Bucuresti', 2024],
        [2, 5.2, 1, 'Constanta', 2023],
        [3, 2.0, 1, 'Cluj', 2024]
    ];
    $stmt = $db->prepare("INSERT INTO seizures (drug_id, quantity, unit_id, county, year) VALUES (?, ?, ?, ?, ?)");
    foreach ($seizuresData as $row) {
        $stmt->execute($row);
    }
    echo "Statistici confiscari inserate.\n";
    $emergencyData = [
        [1, 15, 'Iasi', 2024],
        [2, 8, 'Bucuresti', 2024],
        [3, 3, 'Cluj', 2024]
    ];
    $stmt = $db->prepare("INSERT INTO medical_emergencies (drug_id, case_count, county, year) VALUES (?, ?, ?, ?)");
    foreach ($emergencyData as $row) {
        $stmt->execute($row);
    }
    echo "Baza de date a fost populata cu succes!";
} catch (Exception $e) {
    echo "Eroare la populare: " . $e->getMessage();
}