<?php
header('Content-Type: application/json');
require_once '../config/Database.php';

try {
    $db = Database::getInstance();
    //Preiau filtrele din URL
    $drug_id = $_GET['drug_id'] ?? null;
    $year = $_GET['year'] ?? null;
    $county = $_GET['county'] ?? null;
    //Construiesc interogarea de baza
    $sql = "SELECT s.id, d.name as drug_name, s.quantity, u.name as unit_name, s.county, s.year FROM seizures s JOIN drugs d ON s.drug_id = d.id JOIN units u ON s.unit_id = u.id WHERE 1=1"; //Ca sa adaug AND usor
    $params = [];
    //Filtre dinmice
    if ($drug_id)
    {
        $sql .= " AND s.drug_id = ?";
        $params[] = $drug_id;
    }
    if ($year) {
        $sql .= " AND s.year = ?";
        $params[] = $year;
    }
    if ($county) {
        $sql .= " AND s.county = ?";
        $params[] = $county;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();

    echo json_encode([
        "status" => "success",
        "count" => count($results),
        "data" => $results
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}