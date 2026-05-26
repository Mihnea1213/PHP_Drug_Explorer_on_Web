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

    case 'register_client':
        require_once '../app/Controllers/ClientController.php';
        $controller = new ClientController();
        $controller->registerClient();
        break;

    case 'reset_password':
        require_once '../app/Controllers/ClientController.php';
        $controller = new ClientController();
        $controller->resetPassword();
        break;

    case 'login_client':
        require_once '../app/Controllers/ClientController.php';
        $controller = new ClientController();
        $controller->loginClient();
        break;

    case 'export_stats':
        require_once '../app/Controllers/StatsController.php';
        $controller = new StatsController();
        $controller->exportReport();
        break;

    case 'setup_admin':
        require_once '../app/Controllers/AdminController.php';
        $controller = new AdminController();
        $controller->firstTimeSetup();
        break;

    case 'admin_logout':
        require_once '../app/Controllers/AdminController.php';
        $controller = new AdminController();
        $controller->logout();
        break;

    case 'client_logout':
        require_once '../app/Controllers/ClientController.php';
        $controller = new ClientController();
        $controller->logout();
        break;

    default:
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Endpoint invalid. Alege o actiune (?action=...)"]);
        break;
}