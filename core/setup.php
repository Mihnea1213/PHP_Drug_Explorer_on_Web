<?php
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    $sqlPath = __DIR__ . '/../data/schema.sql';
    if (!file_exists($sqlPath)) {
        throw new Exception("Fișierul schema.sql nu a fost găsit la: " . $sqlPath);
    }
    $sql = file_get_contents($sqlPath);
    $db->exec($sql);
    echo "Succes! Tabelele au fost create si baza de date 'dew_database.db' este gata in folderul /data.";
} catch (Exception $e) {
    echo "Eroare la instalare: " . $e->getMessage();
}