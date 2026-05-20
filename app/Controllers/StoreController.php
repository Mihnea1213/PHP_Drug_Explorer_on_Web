<?php
require_once __DIR__ . '/../Repositories/StoreRepository.php';
require_once __DIR__ . '/../Models/Purchase.php';

class StoreController {
    private $storeRepo;
    
    public function __construct() {
        $this->storeRepo = new StoreRepository();
    }

    public function buyDrug() {
        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['drug_id']) || empty($data['customer_name']) || empty($data['quantity'])) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Date incomplete."]);
            return;
        }

        //Creez modelul
        $purchase = new Purchase(
            $data['drug_id'],
            htmlspecialchars($data['customer_name']), //Previn XSS
            htmlspecialchars($data['delivery_address'] ?? 'Ridicare Personala'),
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