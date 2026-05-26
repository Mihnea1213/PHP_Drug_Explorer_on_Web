<?php

class Purchase {
    public ?int $id = null;
    public int $drug_id;
    public string $customer_name;
    public string $delivery_address;
    public float $quantity_bought;
    public ?string $purchase_date = null;

    public function __construct(int $drug_id, string $customer_name, string $delivery_address, float $quantity_bought) {
        $this->drug_id = $drug_id;
        $this->customer_name = $customer_name;
        $this->delivery_address = $delivery_address;
        $this->quantity_bought = $quantity_bought;
    }
}