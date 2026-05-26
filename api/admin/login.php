<?php
session_start();
header('Content-Type: application/json');
require_once '../../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Metoda HTTP nepermisa."]);
    exit;
}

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

    $stmt = $db->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        if ($admin['needs_setup'] == 1) {
            $_SESSION['pending_setup_admin_id'] = $admin['id'];
            echo json_encode([
                "status" => "setup_required", 
                "message" => "Pentru siguranța sistemului, trebuie să îți schimbi parola inițială și să setezi întrebarea de securitate!"
            ]);
            exit;
        }
    
        // Rotate session ID on auth boundary to prevent session fixation
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        echo json_encode([
            "status" => "success",
            "message" => "Login efectuat cu succes!",
            "csrf_token" => $_SESSION['csrf_token']
        ]);
    } else {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Date de autentificare incorecte."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Eroare de server."]);
}
?>
