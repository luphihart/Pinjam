<?php
namespace App\Models;

use App\Config\Database;
use Exception;
use PDO;

class Loan {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll($filters = []) {
        $sql = "SELECT l.*, u.name as borrower_name, u.username as borrower_username, 
                (SELECT COUNT(*) FROM loan_items WHERE loan_id = l.id) as item_count
                FROM loans l 
                JOIN users u ON l.user_id = u.id";
        
        $params = [];
        $whereClauses = [];

        if (!empty($filters['user_id'])) {
            $whereClauses[] = "l.user_id = :user_id";
            $params['user_id'] = $filters['user_id'];
        }

        if (!empty($filters['status'])) {
            $whereClauses[] = "l.status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['start_date'])) {
            $whereClauses[] = "l.loan_date >= :start_date";
            $params['start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $whereClauses[] = "l.loan_date <= :end_date";
            $params['end_date'] = $filters['end_date'];
        }

        if ($whereClauses) {
            $sql .= " WHERE " . implode(" AND ", $whereClauses);
        }

        $sql .= " ORDER BY l.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $sql = "SELECT l.*, u.name as borrower_name, u.username as borrower_username, u.email as borrower_email, u.phone as borrower_phone, r.role_name as borrower_role
                FROM loans l 
                JOIN users u ON l.user_id = u.id
                JOIN roles r ON u.role_id = r.id
                WHERE l.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getItems($loanId) {
        $sql = "SELECT li.*, i.item_code, i.item_name, i.brand, i.model, i.condition_status, i.available_qty, c.category_name, l.location_name
                FROM loan_items li 
                JOIN items i ON li.item_id = i.id
                JOIN categories c ON i.category_id = c.id
                JOIN locations l ON i.location_id = l.id
                WHERE li.loan_id = :loan_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['loan_id' => $loanId]);
        return $stmt->fetchAll();
    }

    public function getCurrentActiveBorrowedCount($userId) {
        // Count total item quantity currently borrowed/pending/approved
        $sql = "SELECT IFNULL(SUM(li.quantity), 0) 
                FROM loan_items li 
                JOIN loans l ON li.loan_id = l.id 
                WHERE l.user_id = :user_id 
                  AND l.status IN ('Menunggu Persetujuan', 'Disetujui', 'Dipinjam')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function generateLoanCode() {
        $prefix = "REQ-" . date('Ymd') . "-";
        
        $sql = "SELECT loan_code FROM loans WHERE loan_code LIKE :prefix ORDER BY loan_code DESC LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['prefix' => $prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        if ($lastCode) {
            $parts = explode('-', $lastCode);
            $sequence = isset($parts[2]) ? (int)$parts[2] : 0;
            $nextSequence = $sequence + 1;
        } else {
            $nextSequence = 1;
        }

        return $prefix . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
    }

    public function create($userId, $data) {
        // Data format:
        // [
        //   'loan_date' => 'YYYY-MM-DD',
        //   'return_date' => 'YYYY-MM-DD',
        //   'purpose' => 'For chemistry presentation',
        //   'items' => [
        //       ['item_id' => 1, 'quantity' => 2],
        //       ['item_id' => 3, 'quantity' => 1]
        //   ]
        // ]

        $totalRequestedQty = 0;
        foreach ($data['items'] as $reqItem) {
            $totalRequestedQty += $reqItem['quantity'];
        }

        // Validate Limit of 5 items
        $currentBorrowed = $this->getCurrentActiveBorrowedCount($userId);
        if ($currentBorrowed + $totalRequestedQty > 5) {
            throw new Exception("Batas maksimal peminjaman aktif adalah 5 item. Anda saat ini memiliki $currentBorrowed item aktif dan mencoba meminjam $totalRequestedQty item lagi.");
        }

        // Validate stock for each item before saving
        foreach ($data['items'] as $reqItem) {
            $sqlStock = "SELECT available_qty, item_name FROM items WHERE id = :id AND is_active = 1";
            $stmtStock = $this->db->prepare($sqlStock);
            $stmtStock->execute(['id' => $reqItem['item_id']]);
            $item = $stmtStock->fetch();
            
            if (!$item) {
                throw new Exception("Barang dengan ID " . $reqItem['item_id'] . " tidak ditemukan.");
            }
            if ($item['available_qty'] < $reqItem['quantity']) {
                throw new Exception("Stok untuk barang '" . $item['item_name'] . "' tidak mencukupi. Tersedia: " . $item['available_qty'] . ", Diminta: " . $reqItem['quantity']);
            }
        }

        // Database transaction to write loan and loan_items
        $this->db->beginTransaction();
        try {
            $loanCode = $this->generateLoanCode();
            $sqlLoan = "INSERT INTO loans (user_id, loan_code, request_date, loan_date, return_date, purpose, status) 
                        VALUES (:user_id, :loan_code, CURRENT_DATE(), :loan_date, :return_date, :purpose, 'Menunggu Persetujuan')";
            $stmtLoan = $this->db->prepare($sqlLoan);
            $stmtLoan->execute([
                'user_id' => $userId,
                'loan_code' => $loanCode,
                'loan_date' => $data['loan_date'],
                'return_date' => $data['return_date'],
                'purpose' => $data['purpose']
            ]);

            $loanId = $this->db->lastInsertId();

            $sqlItem = "INSERT INTO loan_items (loan_id, item_id, quantity) VALUES (:loan_id, :item_id, :quantity)";
            $stmtItem = $this->db->prepare($sqlItem);

            foreach ($data['items'] as $reqItem) {
                $stmtItem->execute([
                    'loan_id' => $loanId,
                    'item_id' => $reqItem['item_id'],
                    'quantity' => $reqItem['quantity']
                ]);
            }

            $this->db->commit();
            return $loanId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function processApproval($loanId, $status, $adminNotes) {
        // Status: 'Disetujui' (translates directly to status='Dipinjam'), or 'Ditolak'
        if (!in_array($status, ['Disetujui', 'Ditolak'])) {
            throw new Exception("Status approval tidak valid.");
        }

        $loan = $this->getById($loanId);
        if (!$loan) {
            throw new Exception("Pengajuan peminjaman tidak ditemukan.");
        }
        if ($loan['status'] !== 'Menunggu Persetujuan') {
            throw new Exception("Pengajuan peminjaman ini sudah diproses sebelumnya.");
        }

        $this->db->beginTransaction();
        try {
            if ($status === 'Disetujui') {
                $finalStatus = 'Dipinjam';
                
                // Deduct item stock
                $items = $this->getItems($loanId);
                $sqlUpdateStock = "UPDATE items SET available_qty = available_qty - :quantity WHERE id = :item_id";
                $stmtUpdate = $this->db->prepare($sqlUpdateStock);
                
                foreach ($items as $item) {
                    // Check if stock is still available just in case
                    $sqlCheck = "SELECT available_qty, item_name FROM items WHERE id = :id";
                    $stmtCheck = $this->db->prepare($sqlCheck);
                    $stmtCheck->execute(['id' => $item['item_id']]);
                    $currentQty = $stmtCheck->fetchColumn();

                    if ($currentQty < $item['quantity']) {
                        throw new Exception("Gagal menyetujui. Stok untuk barang '" . $item['item_name'] . "' tidak mencukupi saat proses approval.");
                    }

                    $stmtUpdate->execute([
                        'quantity' => $item['quantity'],
                        'item_id' => $item['item_id']
                    ]);
                }
            } else {
                $finalStatus = 'Ditolak';
            }

            // Update Loan
            $sqlLoan = "UPDATE loans SET status = :status, admin_notes = :admin_notes WHERE id = :id";
            $stmtLoan = $this->db->prepare($sqlLoan);
            $stmtLoan->execute([
                'id' => $loanId,
                'status' => $finalStatus,
                'admin_notes' => $adminNotes
            ]);

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getRecentLoans($limit = 5) {
        $sql = "SELECT l.*, u.name as borrower_name 
                FROM loans l
                JOIN users u ON l.user_id = u.id
                ORDER BY l.id DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
