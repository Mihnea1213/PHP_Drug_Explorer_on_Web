<?php
require_once __DIR__ . '/../Repositories/StatsRepository.php';

class StatsController
{
    private StatsRepository $statsRepo;

    public function __construct()
    {
        $this->statsRepo = new StatsRepository();
    }

    public function getFilters()
    {
        $drugs = $this->statsRepo->getDrugsList();
        echo json_encode(["status" => "success", "data" => ["drugs" => $drugs]]);
    }

    private function fetchAllData(int $start_year, int $end_year, ?int $drug_id)
    {
        return [
            "consumption_tdi" => $this->statsRepo->getTdiStats($start_year, $end_year, $drug_id),
            "medical_emergencies" => $this->statsRepo->getEmergencyStats($start_year, $end_year, $drug_id),
            "seizures" => $this->statsRepo->getSeizuresStats($start_year, $end_year, $drug_id),
            "offences" => $this->statsRepo->getOffencesStats($start_year, $end_year),
            "prevention" => $this->statsRepo->getPreventionStats($start_year, $end_year)
        ];
    }

    public function getStats()
    {
        $drug_id = $_GET['drug_id'] ?? null;
        $start_year = $_GET['start_year'] ?? 2015;
        $end_year = $_GET['end_year'] ?? 2022;

        //Trimit JSON-ul inapoi
        echo json_encode([
            "status" => "success",
            "filters_applied" => ["start_year" => $start_year, "end_year" => $end_year, "drug_id" => $drug_id],
            "data" => $this->fetchAllData($start_year, $end_year, $drug_id)
        ]);
    }


    public function exportReport()
    {
        $format = $_GET['format'] ?? 'csv';
        $drug_id = $_GET['drug_id'] ?? null;
        $start_year = $_GET['start_year'] ?? 2015;
        $end_year = $_GET['end_year'] ?? 2022;

        $data = $this->fetchAllData($start_year, $end_year, $drug_id);
        $filename = "raport_droguri_" . date('Ymd_His');

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

            $output = fopen('php://output', 'w');

            fputcsv($output, ['Categorie Cautare', 'An', 'Detalii', 'Valoare Totala']);

            foreach ($data['consumption_tdi'] as $row) {
                fputcsv($output, ['Admitere Tratament', $row['year'], $row['category_age'] . ' | ' . $row['treatment_type'], $row['total']]);
            }

            foreach ($data['medical_emergencies'] as $row) {
                fputcsv($output, ['Urgente Medicale', $row['year'], $row['category_age'], $row['total']]);
            }

            foreach ($data['seizures'] as $row) {
                fputcsv($output, ['Confiscari', $row['year'], $row['unit'], $row['total']]);
            }

            fclose($output);
            exit;
        } else if ($format === 'html') {
            header('Content-Type: text/html; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.html"');
        
            echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Raport Statistic</title>";
            echo "<style>table { border-collapse: collapse; width: 100%; margin-bottom: 20px; } th, td { border: 1px solid #000; padding: 8px; text-align: left; } th { background-color: #f2f2f2; }</style>";
            echo "</head><body>";
            echo "<h1>Raport Statistic Multi-Criterial ($start_year - $end_year)</h1>";

            echo "<h2>Urgente Medicale</h2><table><tr><th>An</th><th>Categorie Vârstă</th><th>Total Cazuri</th></tr>";
            foreach ($data['medical_emergencies'] as $row) {
                echo "<tr><td>{$row['year']}</td><td>{$row['category_age']}</td><td>{$row['total']}</td></tr>";
            }
            echo "</table>";

            echo "<h2>Confiscări</h2><table><tr><th>An</th><th>Unitate de Măsură</th><th>Total Cantitate</th></tr>";
            foreach ($data['seizures'] as $row) {
                echo "<tr><td>{$row['year']}</td><td>{$row['unit']}</td><td>{$row['total']}</td></tr>";
            }
            echo "</table>";

            echo "</body></html>";
            exit;
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Format de export nepermis."]);
        }
    }
}
?>
