<?php
// public/index.php - Front Controller and Router

// Include configurations and Autoloader
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/app/Config/Autoload.php';

use App\Config\AppConfig;

AppConfig::startSession();

// Resolve request path relative to public/ folder
$requestUri = $_SERVER['REQUEST_URI'];
$requestPath = parse_url($requestUri, PHP_URL_PATH);

// Extract the base folder containing index.php
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
// Normalize scriptName (sometimes is '/' or has trailing slashes)
$scriptNameNormalized = rtrim(str_replace('\\', '/', $scriptName), '/');

if (!empty($scriptNameNormalized) && stripos($requestPath, $scriptNameNormalized) === 0) {
    $requestPath = substr($requestPath, strlen($scriptNameNormalized));
}

// Clean up slash padding
$path = '/' . trim($requestPath, '/');
if ($path === '//') {
    $path = '/';
}
$path = strtolower($path);

// Map path to controllers
try {
    switch ($path) {
        case '/':
            if (AppConfig::isLoggedIn()) {
                AppConfig::redirect('/dashboard');
            } else {
                AppConfig::redirect('/login');
            }
            break;

        case '/login':
            $controller = new \App\Controllers\AuthController();
            $controller->login();
            break;

        case '/logout':
            $controller = new \App\Controllers\AuthController();
            $controller->logout();
            break;

        case '/dashboard':
            $controller = new \App\Controllers\DashboardController();
            $controller->index();
            break;

        // --- BARANG ---
        case '/barang':
            $controller = new \App\Controllers\ItemController();
            $controller->index();
            break;

        case '/barang/tambah':
            $controller = new \App\Controllers\ItemController();
            $controller->create();
            break;

        case '/barang/edit':
            $controller = new \App\Controllers\ItemController();
            $controller->edit();
            break;

        case '/barang/hapus':
            $controller = new \App\Controllers\ItemController();
            $controller->delete();
            break;

        case '/barang/detail':
            $controller = new \App\Controllers\ItemController();
            $controller->detail();
            break;

        case '/katalog-barang':
            $controller = new \App\Controllers\ItemController();
            $controller->catalog();
            break;

        // --- KATEGORI & LOKASI ---
        case '/kategori':
            $controller = new \App\Controllers\ItemController();
            $controller->categories();
            break;

        case '/kategori/tambah':
            $controller = new \App\Controllers\ItemController();
            $controller->createCategory();
            break;

        case '/kategori/edit':
            $controller = new \App\Controllers\ItemController();
            $controller->editCategory();
            break;

        case '/kategori/hapus':
            $controller = new \App\Controllers\ItemController();
            $controller->deleteCategory();
            break;

        case '/lokasi':
            $controller = new \App\Controllers\ItemController();
            $controller->locations();
            break;

        case '/lokasi/tambah':
            $controller = new \App\Controllers\ItemController();
            $controller->createLocation();
            break;

        case '/lokasi/edit':
            $controller = new \App\Controllers\ItemController();
            $controller->editLocation();
            break;

        case '/lokasi/hapus':
            $controller = new \App\Controllers\ItemController();
            $controller->deleteLocation();
            break;

        // --- PEMINJAMAN ---
        case '/peminjaman':
            $controller = new \App\Controllers\LoanController();
            $controller->index();
            break;

        case '/peminjaman-saya':
            $controller = new \App\Controllers\LoanController();
            $controller->userLoans();
            break;

        case '/peminjaman-saya/tambah':
            $controller = new \App\Controllers\LoanController();
            $controller->createLoan();
            break;

        case '/peminjaman/setuju':
            $controller = new \App\Controllers\LoanController();
            $controller->approve();
            break;

        case '/peminjaman/tolak':
            $controller = new \App\Controllers\LoanController();
            $controller->reject();
            break;

        // --- PENGEMBALIAN ---
        case '/pengembalian':
            $controller = new \App\Controllers\ReturnController();
            $controller->index();
            break;

        case '/pengembalian/proses':
            $controller = new \App\Controllers\ReturnController();
            $controller->process();
            break;

        // --- PENGGUNA ---
        case '/pengguna':
            $controller = new \App\Controllers\AuthController();
            $controller->users();
            break;

        case '/pengguna/tambah':
            $controller = new \App\Controllers\AuthController();
            $controller->createUser();
            break;

        case '/pengguna/edit':
            $controller = new \App\Controllers\AuthController();
            $controller->editUser();
            break;

        case '/pengguna/hapus':
            $controller = new \App\Controllers\AuthController();
            $controller->deleteUser();
            break;

        case '/pengguna/template':
            $controller = new \App\Controllers\AuthController();
            $controller->downloadTemplate();
            break;

        case '/pengguna/import':
            $controller = new \App\Controllers\AuthController();
            $controller->importUsers();
            break;

        // --- PENGATURAN ---
        case '/pengaturan':
            $controller = new \App\Controllers\SettingController();
            $controller->index();
            break;

        case '/pengaturan/simpan':
            $controller = new \App\Controllers\SettingController();
            $controller->update();
            break;

        // --- LAPORAN ---
        case '/laporan':
            $controller = new \App\Controllers\ReportController();
            $controller->index();
            break;

        case '/laporan/ekspor':
            $controller = new \App\Controllers\ReportController();
            $controller->export();
            break;

        // --- LOG SISTEM & NOTIFIKASI ---
        case '/activity-log':
            $controller = new \App\Controllers\DashboardController();
            $controller->activityLogs();
            break;

        case '/notifikasi':
            $controller = new \App\Controllers\NotificationController();
            $controller->index();
            break;

        // --- AJAX / API ENDPOINTS ---
        case '/api/search':
            $controller = new \App\Controllers\ItemController();
            $controller->apiSearch();
            break;

        case '/api/notifications':
            $controller = new \App\Controllers\NotificationController();
            $controller->apiGet();
            break;

        case '/api/notifications-read':
            $controller = new \App\Controllers\NotificationController();
            $controller->apiMarkRead();
            break;

        case '/api/notifications-read-all':
            $controller = new \App\Controllers\NotificationController();
            $controller->apiMarkAllRead();
            break;

        case '/api/check-stock':
            $controller = new \App\Controllers\LoanController();
            $controller->apiCheckStock();
            break;

        default:
            http_response_code(404);
            // Render 404 view
            $viewTitle = "Halaman Tidak Ditemukan - 404";
            require_once dirname(__DIR__) . '/app/Views/errors/404.php';
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    $errorMsg = $e->getMessage();
    require_once dirname(__DIR__) . '/app/Views/errors/500.php';
}
