<?php
require_once __DIR__ . '/../Repositories/AdminRepository.php';

class AdminController {
    private $adminRepo;

    public function __construct() {
        $this->adminRepo = new AdminRepository();
    }

    private function checkAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["status" => "error", "message" => "Metoda HTTP nepermisa."]);
            exit;
        }
        if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Acces interzis!"]);
            exit;
        }
        $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if ($providedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $providedToken)) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Token CSRF invalid sau lipsa."]);
            exit;
        }
    }

    //Actiunea pt stergerea unui singur an
    public function deleteSpecificYear() {
        $this->checkAuth();
        
        $data = json_decode(file_get_contents("php://input"), true);
        $year = filter_var($data['year'] ?? null, FILTER_VALIDATE_INT);
        $dataType = $data['data_type'] ?? '';

        if (!$year || !$dataType) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Date incomplete."]);
            return;
        }

        try {
            $deletedCount = $this->adminRepo->deleteDataByYear($dataType, $year);
            if ($deletedCount > 0) {
                echo json_encode(["status" => "success", "message" => "Au fost sterse $deletedCount inregistrari din categoria $dataType pentru anul $year."]);
            } else {
                echo json_encode(["status" => "info", "message" => "Nu s-a gasit nicio inregistrare pentru anul si categoria specificate."]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }

    //Stergem tot
    public function nukeAllData() {
        $this->checkAuth();

        try {
            $this->adminRepo->nukeDatabase();
            echo json_encode(["status" => "success", "message" => "Baza de date a fost curatata cu succes. Conturile au ramas intacte."]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }
}
?>