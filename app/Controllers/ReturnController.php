<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Models\ReturnModel;
use App\Models\Loan;
use App\Models\Notification;
use App\Models\ActivityLog;
use Exception;

class ReturnController {
    private $returnModel;
    private $loanModel;
    private $notifModel;
    private $logModel;

    public function __construct() {
        $this->returnModel = new ReturnModel();
        $this->loanModel = new Loan();
        $this->notifModel = new Notification();
        $this->logModel = new ActivityLog();
    }

    public function index() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);
        
        $returns = $this->returnModel->getAll();
        
        $viewTitle = "Kelola Pengembalian Barang";
        require_once dirname(dirname(__DIR__)) . '/app/Views/returns/index.php';
    }

    public function process() {
        AppConfig::requireRole(['Administrator', 'Petugas Inventaris']);
        $officerId = $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/pengembalian');
            }

            $loanId = (int) $_POST['loan_id'];
            
            // Collect return details
            // Form sends items condition as inputs:
            // condition[item_id] => 'Baik' / 'Rusak Ringan' / etc.
            // quantity[item_id] => returned quantity
            // notes[item_id] => notes
            $conditions = $_POST['condition'] ?? [];
            $quantities = $_POST['quantity'] ?? [];
            $notes = $_POST['notes'] ?? [];

            $loan = $this->loanModel->getById($loanId);
            if (!$loan) {
                AppConfig::setFlashMessage('danger', 'Data peminjaman tidak ditemukan.');
                AppConfig::redirect('/pengembalian/proses');
            }

            if ($loan['status'] !== 'Dipinjam') {
                AppConfig::setFlashMessage('danger', 'Peminjaman ini tidak dalam status Dipinjam.');
                AppConfig::redirect('/pengembalian');
            }

            $itemsCondition = [];
            foreach ($conditions as $itemId => $condition) {
                $itemsCondition[(int)$itemId] = [
                    'quantity' => (int) ($quantities[$itemId] ?? 1),
                    'condition' => $condition,
                    'notes' => trim($notes[$itemId] ?? '')
                ];
            }

            if (empty($itemsCondition)) {
                AppConfig::setFlashMessage('danger', 'Detail barang yang dikembalikan tidak valid.');
                AppConfig::redirect('/pengembalian/proses?loan_id=' . $loanId);
            }

            try {
                $returnId = $this->returnModel->processReturn($loanId, $officerId, $itemsCondition);
                $return = $this->returnModel->getById($returnId);

                // Log activity
                $this->logModel->log($officerId, "Memproses pengembalian: " . $return['return_code'] . " untuk pinjaman: " . $loan['loan_code']);

                // Notify Borrower
                $this->notifModel->send(
                    $loan['user_id'],
                    'Barang Dikembalikan',
                    'Barang pinjaman Anda (' . $loan['loan_code'] . ') telah dicatat sebagai kembali oleh petugas.',
                    'success'
                );

                // If there are damaged or lost items, notify Admin and log it
                $hasDamagedOrLost = false;
                $damagedOrLostDetails = [];
                foreach ($itemsCondition as $itemId => $data) {
                    if (in_array($data['condition'], ['Rusak Ringan', 'Rusak Berat', 'Hilang'])) {
                        $hasDamagedOrLost = true;
                        $itemDetails = $this->loanModel->getItems($loanId);
                        // Find item name
                        $itemName = '';
                        foreach ($itemDetails as $detail) {
                            if ((int)$detail['item_id'] === $itemId) {
                                $itemName = $detail['item_name'];
                                break;
                            }
                        }
                        $damagedOrLostDetails[] = "$itemName ({$data['condition']})";
                    }
                }

                if ($hasDamagedOrLost) {
                    $alertMsg = "Pengembalian " . $return['return_code'] . " mengandung barang bermasalah: " . implode(', ', $damagedOrLostDetails);
                    $this->notifModel->sendToRole('Administrator', 'Peringatan Kondisi Barang', $alertMsg, 'danger');
                    $this->logModel->log($officerId, "Mencatat barang rusak/hilang pada pengembalian " . $return['return_code']);
                }

                AppConfig::setFlashMessage('success', 'Proses pengembalian berhasil diselesaikan.');
                AppConfig::redirect('/pengembalian');

            } catch (Exception $e) {
                AppConfig::setFlashMessage('danger', $e->getMessage());
                AppConfig::redirect('/pengembalian/proses?loan_id=' . $loanId);
            }
        } else {
            // GET request: show form
            // If loan_id is passed, load details. Else show list of loans currently in 'Dipinjam' status to choose from.
            $loanId = (int) ($_GET['loan_id'] ?? 0);
            $selectedLoan = null;
            $loanItems = [];

            if ($loanId > 0) {
                $selectedLoan = $this->loanModel->getById($loanId);
                if ($selectedLoan && $selectedLoan['status'] === 'Dipinjam') {
                    $loanItems = $this->loanModel->getItems($loanId);
                } else {
                    $selectedLoan = null; // invalid
                }
            }

            // Fetch all currently borrowed loans for selection dropdown
            $activeLoans = $this->loanModel->getAll(['status' => 'Dipinjam']);

            $viewTitle = "Proses Pengembalian";
            require_once dirname(dirname(__DIR__)) . '/app/Views/returns/process.php';
        }
    }
}
