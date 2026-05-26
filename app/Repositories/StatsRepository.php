<?php
require_once __DIR__ . '/../../config/Database.php';

class StatsRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getDrugsList() {
        $stmt = $this->db->query("SELECT id, name, category FROM drugs ORDER BY name ASC");
        return $stmt->fetchAll();
    }



    //Extragerea datelor TDI
    public function getTdiStats(int $startYear, int $endYear, ?int $drugId = null) {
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

    public function getEmergencyStats(int $startYear, int $endYear, ?int $drugId = null) {
        $sql = "SELECT year, category_age, SUM(case_count) as total_cases FROM medical_emergencies WHERE year BETWEEN ? AND ?";
        $params = [$startYear, $endYear];
        if ($drugId) { $sql .= " AND drug_id = ?"; $params[] = $drugId; }
        $sql .= " GROUP BY year, category_age ORDER BY year ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getSeizuresStats(int $startYear, int $endYear, ?int $drugId = null) {
        $sql = "SELECT s.year, u.name as unit, SUM(s.quantity) as total FROM seizures s JOIN units u ON s.unit_id = u.id WHERE s.year BETWEEN ? AND ?";
        $params = [$startYear, $endYear];
        if ($drugId) { $sql .= " AND s.drug_id = ?"; $params[] = $drugId; }
        $sql .= " GROUP BY s.year, u.name ORDER BY s.year ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getOffencesStats(int $startYear, int $endYear) {
        $sql = "SELECT year, category, SUM(count_value) as total FROM offences WHERE year BETWEEN ? AND ? GROUP BY year, category ORDER BY year ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$startYear, $endYear]);
        return $stmt->fetchAll();
    }

    public function getPreventionStats(int $startYear, int $endYear) {
        $sql = "SELECT year, type, SUM(participants_count) as total_participants, SUM(activity_count) as total_activities FROM prevention_campaigns WHERE year BETWEEN ? AND ? GROUP BY year, type ORDER BY year ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$startYear, $endYear]);
        return $stmt->fetchAll();
    }
}
?>