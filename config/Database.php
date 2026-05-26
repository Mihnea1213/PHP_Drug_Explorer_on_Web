<?php

class Database {
    private static ?Database $instance = null;
    private PDO $conn;

    private function __construct() {
        try {
            $dbPath = __DIR__ . '/../data/dew_database.db';
            //Creez conexiunea folosind PDO (PHP Data Objects)
            $this->conn = new PDO("sqlite:" . $dbPath);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Eroare la conectare: " . $e->getMessage());
        }
    }

    //Metoda statica prin care obtinem conexiunea
    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new Database();
        }
        return self::$instance->conn;
    }
}