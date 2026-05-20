<?php
header('Content-Type: application/json');

//Rutez request-urile catre controllere
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_stats':
        require_once '../app/Controllers/StatsController.php';
        $controller = new StatsController();
        $controller->getStats();
        break;
        
    case 'get_filters':
        require_once '../app/Controllers/StatsController.php';
        $controller = new StatsController();
        $controller->getFilters();
        break;

    case 'buy_drug':
        require_once '../app/Controllers/StoreController.php';
        $controller = new StoreController();
        $controller->buyDrug();
        break;

    case 'delete_year':
        require_once '../app/Controllers/AdminController.php';
        $controller = new AdminController();
        $controller->deleteSpecificYear();
        break;

    case 'nuke_db':
        require_once '../app/Controllers/AdminController.php';
        $controller = new AdminController();
        $controller->nukeAllData();
        break;

    default:
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Endpoint invalid. Alege o actiune (?action=...)"]);
        break;
}