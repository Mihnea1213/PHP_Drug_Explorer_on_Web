<?php

class Purchase {
    public $id;
    public $drug_id;
    public $customer_name;
    public $delivery_address;
    public $quantity_bought;
    public $purchase_date;

    public function __construct($drug_id, $customer_name, $delivery_address, $quantity_bought) {
        $this->drug_id = $drug_id;
        $this->customer_name = $customer_name;
        $this->delivery_address = $delivery_address;
        $this->quantity_bought = $quantity_bought;
    }
}