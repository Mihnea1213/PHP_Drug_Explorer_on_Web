<?php
require_once '../config/Database.php';

try {
    $db = Database::getInstance();
    $sql = file_get_contents('data/schema.sql');
    $db->exec($sql);
    echo "Succes! Tabelele au fost create si baza de date 'dew_database.db' este gata in folderul /data.";
} catch (Exception $e) {
    echo "Eroare la instalare: " . $e->getMessage();
}