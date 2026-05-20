<?php
session_start();
header('Content-Type: application/json');
require_once '../../config/Database.php';

$data = json_decode(file_get_contents("php://input"), true);
$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');

if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Te rog introdu username si parola."]);
    exit;
}

try {
    $db = Database::getInstance();

    $stmt = $db->prepare("SELECT id, password_hash FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['is_admin'] = true;
        $_SESSION['admin_id'] = $admin['id'];

        echo json_encode(["status" => "success", "message" => "Login efectuat cu succes!"]);
    }
    else {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Date de autentificare incorecte."]);
    }
}catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Eroare de server."]);
}
?>