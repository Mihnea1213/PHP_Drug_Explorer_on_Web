<?php
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    $username = "admin";
    $password = "parola123";
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
    $stmt->execute([$username, $hashed_password]);
    echo "Contul de administrator a fost creat cu succes! Te poti loga cu user: $username";
}catch (Exception $e) {
    echo "Eroare: " . $e->getMessage();
}
?>