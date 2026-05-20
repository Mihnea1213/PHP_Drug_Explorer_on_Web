<?php
require_once __DIR__ . '/../../config/Database.php';

class ClientRepository {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    //Inregistrez un client nou
    public function register($username, $passwordHash, $questionId, $answerHash) {
        $stmt = $this->db->prepare("INSERT INTO clients (username, password_hash, security_question_id, security_answer_hash) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$username, $passwordHash, $questionId, $answerHash]);
    }

    //Caut un client dupa username (folosit si la login si la register)
    public function getClientByUsername($username) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    //Actualizarea parolei
    public function updatePassword($clientId, $newPasswordHash) {
        $stmt = $this->db->prepare("UPDATE clients SET password_hash = ? WHERE id = ?");
        return $stmt->execute([$newPasswordHash, $clientId]);
    }
}
?>