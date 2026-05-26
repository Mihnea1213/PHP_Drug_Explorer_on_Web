<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../Models/Purchase.php';

class StoreRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getDb() { 
        return $this->db; 
    }

    public function createPurchase(Purchase $purchase) {
        $stmtTotal = $this->db->prepare("SELECT COALESCE(SUM(quantity), 0) FROM seizures WHERE drug_id = ?");
        $stmtTotal->execute([$purchase->drug_id]);
        $totalStock = (float)$stmtTotal->fetchColumn();

        if ($totalStock < $purchase->quantity_bought) {
            throw new Exception("Stoc insuficient! ANA nu a confiscat destul din acest produs.");
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO purchases (drug_id, customer_name, delivery_address, quantity_bought) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([
                $purchase->drug_id,
                $purchase->customer_name,
                $purchase->delivery_address,
                $purchase->quantity_bought
            ]);

            // Deduct from seizures starting with most recent year so older data stays intact for historical charts
            $remaining = $purchase->quantity_bought;
            $stmtRows = $this->db->prepare(
                "SELECT id, quantity FROM seizures WHERE drug_id = ? AND quantity > 0 ORDER BY year DESC, id DESC"
            );
            $stmtRows->execute([$purchase->drug_id]);
            $rows = $stmtRows->fetchAll();

            $stmtUpdate = $this->db->prepare("UPDATE seizures SET quantity = quantity - ? WHERE id = ?");
            foreach ($rows as $row) {
                if ($remaining <= 0) break;
                $deduct = min($remaining, (float)$row['quantity']);
                $stmtUpdate->execute([$deduct, $row['id']]);
                $remaining -= $deduct;
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}