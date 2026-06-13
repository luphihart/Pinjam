<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Models\Loan;
use App\Models\Item;
use App\Models\Notification;
use App\Models\ActivityLog;
use Exception;

class LoanController {
    private $loanModel;
    private $itemModel;
    private $notifModel;
    private $logModel;

    public function __construct() {
        $this->loanModel = new Loan();
        $this->itemModel = new Item();
        $this->notifModel = new Notification();
        $this->logModel = new ActivityLog();
    }

    public function index() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);
        
        $filters = [
            'status' => $_GET['status'] ?? ''
        ];

        $loans = $this->loanModel->getAll($filters);
        
        $viewTitle = "Daftar Persetujuan Peminjaman";
        require_once dirname(dirname(__DIR__)) . '/app/Views/loans/admin_index.php';
    }

    public function userLoans() {
        AppConfig::requireRole(['Guru', 'Murid']);
        
        $userId = $_SESSION['user_id'];
        $loans = $this->loanModel->getAll([
            'user_id' => $userId
        ]);

        $viewTitle = "Peminjaman Saya";
        require_once dirname(dirname(__DIR__)) . '/app/Views/loans/user_index.php';
    }

    public function createLoan() {
        AppConfig::requireRole(['Guru', 'Murid']);
        $userId = $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/peminjaman-saya');
            }

            // Assemble items from form
            // Form structure items is an array: item_id[] and quantity[]
            $itemIds = $_POST['item_id'] ?? [];
            $quantities = $_POST['quantity'] ?? [];

            if (empty($itemIds) || empty($quantities)) {
                AppConfig::setFlashMessage('danger', 'Anda harus memilih minimal satu barang untuk dipinjam.');
                AppConfig::redirect('/peminjaman-saya/tambah');
            }

            $requestedItems = [];
            for ($i = 0; $i < count($itemIds); $i++) {
                if (empty($itemIds[$i])) continue;
                
                $requestedItems[] = [
                    'item_id' => (int) $itemIds[$i],
                    'quantity' => (int) $quantities[$i]
                ];
            }

            if (empty($requestedItems)) {
                AppConfig::setFlashMessage('danger', 'Detail barang tidak valid.');
                AppConfig::redirect('/peminjaman-saya/tambah');
            }

            $data = [
                'loan_date' => $_POST['loan_date'],
                'return_date' => $_POST['return_date'],
                'purpose' => trim($_POST['purpose']),
                'items' => $requestedItems
            ];

            if (empty($data['loan_date']) || empty($data['return_date']) || empty($data['purpose'])) {
                AppConfig::setFlashMessage('danger', 'Tanggal pinjam, tanggal kembali, dan tujuan peminjaman wajib diisi.');
                AppConfig::redirect('/peminjaman-saya/tambah');
            }

            // Check date order
            if (strtotime($data['loan_date']) > strtotime($data['return_date'])) {
                AppConfig::setFlashMessage('danger', 'Tanggal kembali tidak boleh sebelum tanggal pinjam.');
                AppConfig::redirect('/peminjaman-saya/tambah');
            }

            try {
                $loanId = $this->loanModel->create($userId, $data);
                
                // Fetch newly created loan for details
                $loan = $this->loanModel->getById($loanId);
                
                // Log activity
                $this->logModel->log($userId, "Mengajukan peminjaman baru: " . $loan['loan_code']);
                
                // Send Notification to Admin & Petugas
                $this->notifModel->sendToRole(
                    'Administrator', 
                    'Pengajuan Baru', 
                    $_SESSION['user_name'] . ' mengajukan peminjaman baru (' . $loan['loan_code'] . ')',
                    'warning'
                );
                $this->notifModel->sendToRole(
                    'Petugas Inventaris', 
                    'Pengajuan Baru', 
                    $_SESSION['user_name'] . ' mengajukan peminjaman baru (' . $loan['loan_code'] . ')',
                    'warning'
                );

                AppConfig::setFlashMessage('success', 'Pengajuan peminjaman berhasil dibuat dan menunggu persetujuan.');
                AppConfig::redirect('/peminjaman-saya');

            } catch (Exception $e) {
                AppConfig::setFlashMessage('danger', $e->getMessage());
                AppConfig::redirect('/peminjaman-saya/tambah');
            }
        } else {
            // Display form
            $items = $this->itemModel->getAll();
            $viewTitle = "Ajukan Peminjaman";
            require_once dirname(dirname(__DIR__)) . '/app/Views/loans/create.php';
        }
    }

    public function approve() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/peminjaman');
            }

            $loanId = (int) $_POST['loan_id'];
            $adminNotes = trim($_POST['admin_notes'] ?? '');

            try {
                $loan = $this->loanModel->getById($loanId);
                if (!$loan) {
                    AppConfig::setFlashMessage('danger', 'Pengajuan peminjaman tidak ditemukan.');
                    AppConfig::redirect('/peminjaman');
                }

                if ($this->loanModel->processApproval($loanId, 'Disetujui', $adminNotes)) {
                    $this->logModel->log($_SESSION['user_id'], "Menyetujui peminjaman: " . $loan['loan_code']);
                    
                    // Notify Borrower
                    $this->notifModel->send(
                        $loan['user_id'], 
                        'Pengajuan Disetujui', 
                        'Pengajuan peminjaman Anda (' . $loan['loan_code'] . ') telah disetujui.',
                        'success'
                    );

                    AppConfig::setFlashMessage('success', 'Peminjaman berhasil disetujui.');
                }
            } catch (Exception $e) {
                AppConfig::setFlashMessage('danger', $e->getMessage());
            }
            AppConfig::redirect('/peminjaman');
        }
    }

    public function reject() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/peminjaman');
            }

            $loanId = (int) $_POST['loan_id'];
            $adminNotes = trim($_POST['admin_notes'] ?? '');

            if (empty($adminNotes)) {
                AppConfig::setFlashMessage('danger', 'Catatan alasan penolakan wajib diisi.');
                AppConfig::redirect('/peminjaman');
            }

            try {
                $loan = $this->loanModel->getById($loanId);
                if (!$loan) {
                    AppConfig::setFlashMessage('danger', 'Pengajuan peminjaman tidak ditemukan.');
                    AppConfig::redirect('/peminjaman');
                }

                if ($this->loanModel->processApproval($loanId, 'Ditolak', $adminNotes)) {
                    $this->logModel->log($_SESSION['user_id'], "Menolak peminjaman: " . $loan['loan_code']);
                    
                    // Notify Borrower
                    $this->notifModel->send(
                        $loan['user_id'], 
                        'Pengajuan Ditolak', 
                        'Pengajuan peminjaman Anda (' . $loan['loan_code'] . ') ditolak. Catatan: ' . $adminNotes,
                        'danger'
                    );

                    AppConfig::setFlashMessage('success', 'Peminjaman berhasil ditolak.');
                }
            } catch (Exception $e) {
                AppConfig::setFlashMessage('danger', $e->getMessage());
            }
            AppConfig::redirect('/peminjaman');
        }
    }

    // --- AJAX: CHECK STOCK ---
    public function apiCheckStock() {
        AppConfig::requireLogin();
        
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $qty = (int) ($_POST['quantity'] ?? 0);

        $item = $this->itemModel->getById($itemId);
        
        header('Content-Type: application/json');
        if ($item) {
            if ($item['available_qty'] >= $qty) {
                echo json_encode(['status' => 'success', 'available' => $item['available_qty']]);
            } else {
                echo json_encode(['status' => 'error', 'message' => "Stok tidak cukup. Hanya tersedia {$item['available_qty']} unit."]);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Barang tidak ditemukan.']);
        }
        exit();
    }
}
