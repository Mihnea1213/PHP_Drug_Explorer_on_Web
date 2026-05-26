<?php
require_once __DIR__ . '/../../config/Database.php';

class AdminRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    //Stergere dupa an si categorie
    public function deleteDataByYear(string $dataType, int $year) {
        $tableMap = [
            'tdi' => 'treatment_admissions',
            'urgente' => 'medical_emergencies',
            'capturi' => 'seizures',
            'infractiuni' => 'offences',
            'prevenire' => 'prevention_campaigns'
        ];

        if (!array_key_exists($dataType, $tableMap)) {
            throw new Exception("Tip de date invalid.");
        }

        $tableName = $tableMap[$dataType];

        //Sterg datele din tabelul respectiv pentru anul cerut
        $stmt = $this->db->prepare("DELETE FROM $tableName WHERE year = ?");
        $stmt->execute([$year]);

        //Returnez cate randuri au fost sterse
        return $stmt->rowCount();
    } 

    //Stergere totala a datelor statistice
    public function nukeDatabase() {
        //Definesc doar tabelele care contin date importate, protejand userii si setarile
        $tablesToWipe = [
            'treatment_admissions', 
            'medical_emergencies', 
            'seizures', 
            'offences', 
            'prevention_campaigns',
            'purchases'
        ];

        $this->db->beginTransaction();

        try {
            foreach ($tablesToWipe as $table) {
                //Sterg tot continutul
                $this->db->exec("DELETE FROM $table");
                //Resetez contoarele de ID la 0
                $this->db->exec("DELETE FROM sqlite_sequence WHERE name='$table'");
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new Exception("Eroare la stergerea bazei de date: " . $e->getMessage());
        }
    }

    public function updateAdminSetup(int $adminId, string $passwordHash, int $questionId, string $answerHash) {
        $stmt = $this->db->prepare("UPDATE admins SET password_hash = ?, security_question_id = ?, security_answer_hash = ?, needs_setup = 0 WHERE id = ?");
        return $stmt->execute([$passwordHash, $questionId, $answerHash, $adminId]);
    }
}