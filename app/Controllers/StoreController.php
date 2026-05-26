<?php
require_once __DIR__ . '/../Repositories/StoreRepository.php';
require_once __DIR__ . '/../Models/Purchase.php';

class StoreController {
    private $storeRepo;
    
    public function __construct() {
        $this->storeRepo = new StoreRepository();
    }

    private function checkClientAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(["status" => "error", "message" => "Metoda HTTP nepermisa."]);
            exit;
        }
        if (!isset($_SESSION['is_client']) || $_SESSION['is_client'] !== true) {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Acces interzis! Trebuie să fii logat pentru a plasa o comandă."]);
            exit;
        }
        
        $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['client_csrf_token'] ?? '';
        
        if ($providedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $providedToken)) {
            http_response_code(403);
            echo json_encode(["status" => "error", "message" => "Token CSRF invalid sau lipsă."]);
            exit;
        }
    }

    public function buyDrug() {
        $this->checkClientAuth();

        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['drug_id']) || empty($data['customer_name']) || empty($data['quantity'])) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Date incomplete."]);
            return;
        }

        $purchase = new Purchase(
            (int)$data['drug_id'],
            trim(htmlspecialchars($data['customer_name'])),
            trim(htmlspecialchars($data['delivery_address'] ?? 'Ridicare Personala')),
            (float)$data['quantity']
        );

        try {
            $this->storeRepo->createPurchase($purchase);
            echo json_encode(["status" => "success", "message" => "Comanda plasata! Stocul a fost actualizat in baza de date."]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }
}