<?php
require_once __DIR__ . '/../../config/Database.php';

class StatsRepository {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getDrugsList() {
        $stmt = $this->db->query("SELECT id, name, category FROM drugs ORDER BY name ASC");
        return $stmt->fetchAll();
    }



    //Extragerea datelor TDI
    public function getTdiStats($startYear, $endYear, $drugId = null) {
        $sql = "SELECT year, category_age, treatment_type, SUM(admission_count) as total_admissions FROM treatment_admissions WHERE year BETWEEN ? AND ?";
        $params = [$startYear, $endYear];
        if ($drugId) {
            $sql .= " AND drug_id = ?";
            $params[] = $drugId;
        }
        $sql .= " GROUP BY year, category_age, treatment_type ORDER BY year ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getEmergencyStats($startYear, $endYear, $drugId = null) {
        $sql = "SELECT year, category_age, SUM(case_count) as total_cases FROM medical_emergencies WHERE year BETWEEN ? AND ?";
        $params = [$startYear, $endYear];
        if ($drugId) { $sql .= " AND drug_id = ?"; $params[] = $drugId; }
        $sql .= " GROUP BY year, category_age ORDER BY year ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}