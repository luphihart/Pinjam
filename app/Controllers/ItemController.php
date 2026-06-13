<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Models\Item;
use App\Models\Category;
use App\Models\Location;
use App\Models\ActivityLog;

class ItemController {
    private $itemModel;
    private $categoryModel;
    private $locationModel;
    private $logModel;

    public function __construct() {
        $this->itemModel = new Item();
        $this->categoryModel = new Category();
        $this->locationModel = new Location();
        $this->logModel = new ActivityLog();
    }

    public function index() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        // Filtering
        $filters = [
            'search' => $_GET['search'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
            'location_id' => $_GET['location_id'] ?? '',
            'condition_status' => $_GET['condition_status'] ?? ''
        ];

        // Pagination
        $limit = 10;
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) $page = 1;
        $offset = ($page - 1) * $limit;

        $items = $this->itemModel->getAll($filters, $limit, $offset);
        $totalItems = $this->itemModel->getCount($filters);
        $totalPages = ceil($totalItems / $limit);

        $categories = $this->categoryModel->getAll();
        $locations = $this->locationModel->getAll();

        $viewTitle = "Kelola Barang Inventaris";
        require_once dirname(dirname(__DIR__)) . '/app/Views/items/index.php';
    }

    public function create() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/barang');
            }

            $categoryId = (int) $_POST['category_id'];
            $locationId = (int) $_POST['location_id'];

            // Auto-generate code based on category
            $itemCode = $this->itemModel->generateItemCode($categoryId);

            $data = [
                'item_code' => $itemCode,
                'item_name' => trim($_POST['item_name']),
                'category_id' => $categoryId,
                'brand' => trim($_POST['brand']),
                'model' => trim($_POST['model']),
                'serial_number' => trim($_POST['serial_number']),
                'location_id' => $locationId,
                'condition_status' => $_POST['condition_status'] ?? 'Baik',
                'total_qty' => (int) $_POST['total_qty'],
                'description' => trim($_POST['description']),
                'is_active' => isset($_POST['is_active']) ? 1 : 1
            ];

            // Image Upload
            $imagePath = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imagePath = $this->uploadImage($_FILES['image']);
            }
            $data['image_path'] = $imagePath;

            // Validation
            if (empty($data['item_name']) || $data['total_qty'] < 1) {
                AppConfig::setFlashMessage('danger', 'Nama barang dan jumlah total wajib diisi.');
                AppConfig::redirect('/barang');
            }

            if ($this->itemModel->create($data)) {
                $this->logModel->log($_SESSION['user_id'], "Menambahkan barang baru: " . $data['item_name'] . " (" . $itemCode . ")");
                AppConfig::setFlashMessage('success', "Barang berhasil ditambahkan dengan kode: $itemCode");
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menambahkan barang.');
            }
            AppConfig::redirect('/barang');
        }
    }

    public function edit() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/barang');
            }

            $id = (int) $_POST['id'];
            $data = [
                'item_name' => trim($_POST['item_name']),
                'category_id' => (int) $_POST['category_id'],
                'brand' => trim($_POST['brand']),
                'model' => trim($_POST['model']),
                'serial_number' => trim($_POST['serial_number']),
                'location_id' => (int) $_POST['location_id'],
                'condition_status' => $_POST['condition_status'],
                'total_qty' => (int) $_POST['total_qty'],
                'description' => trim($_POST['description']),
                'is_active' => isset($_POST['is_active']) ? 1 : 1
            ];

            // Image Upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imagePath = $this->uploadImage($_FILES['image']);
                $data['image_path'] = $imagePath;
            }

            // Validation
            if (empty($data['item_name']) || $data['total_qty'] < 1) {
                AppConfig::setFlashMessage('danger', 'Nama barang dan jumlah total wajib diisi.');
                AppConfig::redirect('/barang');
            }

            if ($this->itemModel->update($id, $data)) {
                $this->logModel->log($_SESSION['user_id'], "Memperbarui data barang: " . $data['item_name']);
                AppConfig::setFlashMessage('success', 'Barang berhasil diperbarui.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal memperbarui barang.');
            }
            AppConfig::redirect('/barang');
        }
    }

    public function delete() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/barang');
            }

            $id = (int) $_POST['id'];
            $item = $this->itemModel->getById($id);

            if ($item && $this->itemModel->delete($id)) {
                $this->logModel->log($_SESSION['user_id'], "Menghapus barang (soft delete): " . $item['item_name'] . " (" . $item['item_code'] . ")");
                AppConfig::setFlashMessage('success', 'Barang berhasil dihapus.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menghapus barang (Barang sedang dalam peminjaman aktif).');
            }
            AppConfig::redirect('/barang');
        }
    }

    public function detail() {
        AppConfig::requireLogin();
        $id = (int) ($_GET['id'] ?? 0);
        $item = $this->itemModel->getById($id);

        header('Content-Type: application/json');
        if ($item) {
            echo json_encode(['status' => 'success', 'data' => $item]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Barang tidak ditemukan.']);
        }
        exit();
    }

    public function catalog() {
        AppConfig::requireRole(['Guru', 'Murid']);
        
        $categories = $this->categoryModel->getAll();
        $locations = $this->locationModel->getAll();
        
        $viewTitle = "Katalog Barang";
        require_once dirname(dirname(__DIR__)) . '/app/Views/items/catalog.php';
    }

    // --- CATEGORIES MANAGEMENT ---
    public function categories() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);
        
        $categories = $this->categoryModel->getAll();
        $viewTitle = "Kelola Kategori Barang";
        require_once dirname(dirname(__DIR__)) . '/app/Views/categories/index.php';
    }

    public function createCategory() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/kategori');
            }

            $data = [
                'category_name' => trim($_POST['category_name']),
                'category_code' => trim($_POST['category_code']),
                'description' => trim($_POST['description'])
            ];

            if (empty($data['category_name']) || empty($data['category_code'])) {
                AppConfig::setFlashMessage('danger', 'Nama kategori dan kode wajib diisi.');
                AppConfig::redirect('/kategori');
            }

            if ($this->categoryModel->getByCode($data['category_code'])) {
                AppConfig::setFlashMessage('danger', 'Kode kategori sudah terpakai.');
                AppConfig::redirect('/kategori');
            }

            if ($this->categoryModel->create($data)) {
                $this->logModel->log($_SESSION['user_id'], "Membuat kategori baru: " . $data['category_name']);
                AppConfig::setFlashMessage('success', 'Kategori berhasil ditambahkan.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menambahkan kategori.');
            }
            AppConfig::redirect('/kategori');
        }
    }

    public function editCategory() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/kategori');
            }

            $id = (int) $_POST['id'];
            $data = [
                'category_name' => trim($_POST['category_name']),
                'category_code' => trim($_POST['category_code']),
                'description' => trim($_POST['description'])
            ];

            if (empty($data['category_name']) || empty($data['category_code'])) {
                AppConfig::setFlashMessage('danger', 'Nama kategori dan kode wajib diisi.');
                AppConfig::redirect('/kategori');
            }

            $existCode = $this->categoryModel->getByCode($data['category_code']);
            if ($existCode && (int)$existCode['id'] !== $id) {
                AppConfig::setFlashMessage('danger', 'Kode kategori sudah digunakan oleh kategori lain.');
                AppConfig::redirect('/kategori');
            }

            if ($this->categoryModel->update($id, $data)) {
                $this->logModel->log($_SESSION['user_id'], "Memperbarui kategori: " . $data['category_name']);
                AppConfig::setFlashMessage('success', 'Kategori berhasil diperbarui.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal memperbarui kategori.');
            }
            AppConfig::redirect('/kategori');
        }
    }

    public function deleteCategory() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/kategori');
            }

            $id = (int) $_POST['id'];
            $category = $this->categoryModel->getById($id);

            if ($category && $this->categoryModel->delete($id)) {
                $this->logModel->log($_SESSION['user_id'], "Menghapus kategori: " . $category['category_name']);
                AppConfig::setFlashMessage('success', 'Kategori berhasil dihapus.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menghapus kategori (Kategori masih terkait dengan barang inventaris).');
            }
            AppConfig::redirect('/kategori');
        }
    }

    // --- LOCATIONS MANAGEMENT ---
    public function locations() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);
        
        $locations = $this->locationModel->getAll();
        $viewTitle = "Kelola Lokasi Penyimpanan";
        require_once dirname(dirname(__DIR__)) . '/app/Views/locations/index.php';
    }

    public function createLocation() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/lokasi');
            }

            $data = [
                'location_name' => trim($_POST['location_name']),
                'description' => trim($_POST['description'])
            ];

            if (empty($data['location_name'])) {
                AppConfig::setFlashMessage('danger', 'Nama lokasi wajib diisi.');
                AppConfig::redirect('/lokasi');
            }

            if ($this->locationModel->create($data)) {
                $this->logModel->log($_SESSION['user_id'], "Membuat lokasi baru: " . $data['location_name']);
                AppConfig::setFlashMessage('success', 'Lokasi berhasil ditambahkan.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menambahkan lokasi.');
            }
            AppConfig::redirect('/lokasi');
        }
    }

    public function editLocation() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/lokasi');
            }

            $id = (int) $_POST['id'];
            $data = [
                'location_name' => trim($_POST['location_name']),
                'description' => trim($_POST['description'])
            ];

            if (empty($data['location_name'])) {
                AppConfig::setFlashMessage('danger', 'Nama lokasi wajib diisi.');
                AppConfig::redirect('/lokasi');
            }

            if ($this->locationModel->update($id, $data)) {
                $this->logModel->log($_SESSION['user_id'], "Memperbarui lokasi: " . $data['location_name']);
                AppConfig::setFlashMessage('success', 'Lokasi berhasil diperbarui.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal memperbarui lokasi.');
            }
            AppConfig::redirect('/lokasi');
        }
    }

    public function deleteLocation() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/lokasi');
            }

            $id = (int) $_POST['id'];
            $location = $this->locationModel->getById($id);

            if ($location && $this->locationModel->delete($id)) {
                $this->logModel->log($_SESSION['user_id'], "Menghapus lokasi: " . $location['location_name']);
                AppConfig::setFlashMessage('success', 'Lokasi berhasil dihapus.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menghapus lokasi (Lokasi masih digunakan untuk menyimpan barang).');
            }
            AppConfig::redirect('/lokasi');
        }
    }

    // --- AJAX / API SEARCH ---
    public function apiSearch() {
        AppConfig::requireLogin();
        $query = trim($_POST['query'] ?? '');
        
        if (strlen($query) >= 2) {
            $items = $this->itemModel->search($query);
        } else {
            // Return all active items on empty/short search
            $items = $this->itemModel->getAll();
        }

        header('Content-Type: application/json');
        echo json_encode($items);
        exit();
    }

    // --- HELPER: IMAGE UPLOAD ---
    private function uploadImage($file) {
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        $fileName = $file['name'];
        $fileSize = $file['size'];
        $fileTmp = $file['tmp_name'];

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExtensions)) {
            AppConfig::setFlashMessage('danger', 'Format gambar tidak didukung. Gunakan JPG, JPEG, atau PNG.');
            AppConfig::redirect('/barang');
        }

        if ($fileSize > $maxSize) {
            AppConfig::setFlashMessage('danger', 'Ukuran gambar maksimal adalah 2MB.');
            AppConfig::redirect('/barang');
        }

        // Generate unique name
        $newFileName = uniqid('IMG_', true) . '.' . $ext;
        $uploadDir = dirname(dirname(__DIR__)) . '/public/uploads/';

        // Ensure directory exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $destPath = $uploadDir . $newFileName;
        if (move_uploaded_file($fileTmp, $destPath)) {
            return 'uploads/' . $newFileName;
        }

        return null;
    }
}
