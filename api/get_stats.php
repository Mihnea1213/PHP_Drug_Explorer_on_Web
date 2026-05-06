<?php
header('Content-Type: application/json');
require_once '../config/Database.php';

try {
    $db = Database::getInstance();

    $drug_id = $_GET['drug_id'] ?? null;
    $start_year = $_GET['start_year'] ?? 2015;
    $end_year = $_GET['end_year'] ?? 2022;
    $response_data = [
        "filters_applied" => [
            "drug_id" => $drug_id,
            "start_year" => $start_year,
            "end_year" => $end_year
        ],
        "consumption_tdi" => [],
        "medical_emergencies" => [],
        "seizures" => [],
        "offences" => [],
        "prevention_campaigns" => []
    ];

    $where_clause = " WHERE year BETWEEN ? AND ?";
    $params = [$start_year, $end_year];

    if ($drug_id) {
        $where_clause .= " AND drug_id = ?";
        $params[] = $drug_id;
    }

    //Extrag datele de Consum (TDI)
    $sql_tdi = "SELECT year, category_age, treatment_type, SUM(admission_count) as total_admissions 
                FROM treatment_admissions " 
                . $where_clause . 
                " GROUP BY year, category_age, treatment_type 
                  ORDER BY year ASC";
    $stmt = $db->prepare($sql_tdi);
    $stmt->execute($params);
    $response_data['consumption_tdi'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    //Extrag Urgentele Medicale
    $sql_urgencies = "SELECT year, category_age, SUM(case_count) as total_cases 
                      FROM medical_emergencies " 
                      . $where_clause . 
                      " GROUP BY year, category_age 
                        ORDER BY year ASC";
    $stmt = $db->prepare($sql_urgencies);
    $stmt->execute($params);
    $response_data['medical_emergencies'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    //Extrag Confiscarile
    $sql_seizures = "SELECT s.year, u.name as unit, SUM(s.quantity) as total_quantity 
                     FROM seizures s
                     JOIN units u ON s.unit_id = u.id " 
                     . $where_clause . 
                     " GROUP BY s.year, u.name 
                       ORDER BY s.year ASC";
    $stmt = $db->prepare($sql_seizures);
    $stmt->execute($params);
    $response_data['seizures'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    //Extrag Infractiunile
    $sql_offences = "SELECT year, category, SUM(count_value) as total_count 
                     FROM offences 
                     WHERE year BETWEEN ? AND ? 
                     GROUP BY year, category 
                     ORDER BY year ASC";
    $stmt = $db->prepare($sql_offences);
    $stmt->execute([$start_year, $end_year]);
    $response_data['offences'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    //Extrag Campaniile de Prevenire
    $sql_prevention = "SELECT year, type, SUM(participants_count) as total_participants, SUM(activity_count) as total_activities 
                       FROM prevention_campaigns 
                       WHERE year BETWEEN ? AND ? 
                       GROUP BY year, type 
                       ORDER BY year ASC";
    $stmt = $db->prepare($sql_prevention);
    $stmt->execute([$start_year, $end_year]);
    $response_data['prevention_campaigns'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "data" => $response_data
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>