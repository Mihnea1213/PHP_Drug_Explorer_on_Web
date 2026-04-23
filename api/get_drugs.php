<?php
header('Content-Type: application/json'); //Spune browserului ca trimit JSON, nu HTML
require_once '../config/Database.php';

try {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT id, name, category FROM drugs ORDER BY name ASC");
    $stmt->execute();
    $drugs = $stmt->fetchAll();
    echo json_encode([
        "status" => "success",
        "data" => $drugs
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}