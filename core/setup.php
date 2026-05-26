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
    echo "Succes! Tabelele au fost create.";

    //Populez Genurile
    $db->exec("INSERT OR IGNORE INTO genders (id, name) VALUES (0, 'Necunoscut/Altele'), (1, 'Masculin'), (2, 'Feminin')");

    //Populez unitatile de masura
    $db->exec("INSERT OR IGNORE INTO units (name) VALUES ('Grame'), ('Comprimate'), ('Doze/Buc'), ('Mililitri'), ('Kilograme')");

    //Populez catev adroguri standera
    $db->exec("INSERT OR IGNORE INTO drugs (name, category) VALUES ('Canabis', 'Risc'), ('Cocaină', 'Risc Mare'), ('Heroină', 'Risc Mare'), ('MDMA', 'Risc Mare'), ('NSP', 'Risc')");

    //Creare admin implicit
    $defaultAdminPass = password_hash('changeme', PASSWORD_DEFAULT);
    $db->exec("INSERT OR IGNORE INTO admins (username, password_hash, needs_setup) VALUES ('admin', '$defaultAdminPass', 1)");

    echo "Nomenclatoarele (Genuri, Unitati, Droguri) si Adminul au fost injectate!\n";

    chmod(__DIR__ . '/../data', 0777);
    chmod(__DIR__ . '/../data/dew_database.db', 0777);
    
    echo "\n=> Baza de date 'dew_database.db' este gata!\n";
} catch (Exception $e) {
    echo "Eroare la instalare: " . $e->getMessage();
}