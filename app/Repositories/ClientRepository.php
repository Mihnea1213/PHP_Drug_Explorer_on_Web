<?php
require_once __DIR__ . '/../../config/Database.php';

class ClientRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    //Inregistrez un client nou
    public function register(string $username, string $passwordHash, int $questionId, string $answerHash) {
        $stmt = $this->db->prepare("INSERT INTO clients (username, password_hash, security_question_id, security_answer_hash) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$username, $passwordHash, $questionId, $answerHash]);
    }

    //Caut un client dupa username (folosit si la login si la register)
    public function getClientByUsername(string $username) {
        $stmt = $this->db->prepare("SELECT * FROM clients WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    //Actualizarea parolei
    public function updatePassword(int $clientId, string $newPasswordHash) {
        $stmt = $this->db->prepare("UPDATE clients SET password_hash = ? WHERE id = ?");
        return $stmt->execute([$newPasswordHash, $clientId]);
    }
}
?>