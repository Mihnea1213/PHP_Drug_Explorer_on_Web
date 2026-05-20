<?php
    require_once __DIR__ . '/../Repositories/StatsRepository.php';

    class StatsController {
        private $statsRepo;

        public function __construct() {
        $this->statsRepo = new StatsRepository();
        }

        public function getFilters() {
        $drugs = $this->statsRepo->getDrugsList();
        echo json_encode(["status" => "success", "data" => ["drugs" => $drugs]]);
        }

        //Metoda apelata cand user-ul cere date
        public function getStats() {
            //Filtre
            $drug_id = $_GET['drug_id'] ?? null;
            $start_year = $_GET['start_year'] ?? 2015;
            $end_year = $_GET['end_year'] ?? 2022;

            //Cerere de la Repository
            $tdiData = $this->statsRepo->getTdiStats($start_year, $end_year, $drug_id);

            //Trimit JSON-ul inapoi
            echo json_encode([
                "status" => "success",
                "data" => [
                    //Cerere de la Repository
                    $tdiData => $this->statsRepo->getTdiStats($start_year, $end_year, $drug_id),
                    "medical_emergencies" => $this->statsRepo->getEmergencyStats($start_year, $end_year, $drug_id)
                ]
            ]);
        }
    }