<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../Models/Purchase.php';

class StoreRepository {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    //Functia de cumparare droguri
    public function createPurchase(Purchase $purchase) {
        //Verific daca am destule droguri de vanzare
        $currentYear = date('Y');

        $stmtCheck = $this->db->prepare("SELECT SUM(quantity) as total_stock FROM seizures WHERE drug_id = ? AND year = ?");
        $stmtCheck->execute([$purchase->drug_id, 2022]);
        $stock = $stmtCheck->fetchColumn();

        if ($stock < $purchase->quantity_bought) {
            throw new Exception("Stoc insuficient! ANA nu a confiscat destul din acest produs.");
        }

        //Daca da, inregistrez comanda
        $stmt = $this->db->prepare("INSERT INTO purchases (drug_id, customer_name, delivery_address, quantity_bought) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $purchase->drug_id, 
            $purchase->customer_name, 
            $purchase->delivery_address, 
            $purchase->quantity_bought
        ]);

        //Scad din stocul de confiscari
        $stmtDeduct = $this->db->prepare("UPDATE seizures SET quantity = quantity - ? WHERE drug_id = ? AND year = ? AND quantity >= ? LIMIT 1");
        $stmtDeduct->execute([$purchase->quantity_bought, $purchase->drug_id, 2022, $purchase->quantity_bought]);

       return true; 
    }
}