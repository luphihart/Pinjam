<?php
namespace App\Models;

use App\Config\Database;
use Exception;
use PDO;

class ReturnModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll() {
        $sql = "SELECT r.*, l.loan_code, u.name as borrower_name, p.name as officer_name 
                FROM returns r 
                JOIN loans l ON r.loan_id = l.id 
                JOIN users u ON l.user_id = u.id 
                JOIN users p ON r.processed_by = p.id 
                ORDER BY r.id DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getById($id) {
        $sql = "SELECT r.*, l.loan_code, l.loan_date, l.return_date as expected_return_date, u.name as borrower_name, p.name as officer_name 
                FROM returns r 
                JOIN loans l ON r.loan_id = l.id 
                JOIN users u ON l.user_id = u.id 
                JOIN users p ON r.processed_by = p.id 
                WHERE r.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getItems($returnId) {
        $sql = "SELECT ri.*, i.item_code, i.item_name, c.category_name, l.location_name 
                FROM return_items ri 
                JOIN items i ON ri.item_id = i.id 
                JOIN categories c ON i.category_id = c.id 
                JOIN locations l ON i.location_id = l.id 
                WHERE ri.return_id = :return_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['return_id' => $returnId]);
        return $stmt->fetchAll();
    }

    public function generateReturnCode() {
        $prefix = "RET-" . date('Ymd') . "-";
        
        $sql = "SELECT return_code FROM returns WHERE return_code LIKE :prefix ORDER BY return_code DESC LIMIT 1";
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

    public function processReturn($loanId, $officerId, $itemsCondition) {
        // $itemsCondition format:
        // [
        //    item_id_1 => [
        //        'quantity' => 1,
        //        'condition' => 'Baik', // or 'Rusak Ringan', 'Rusak Berat', 'Hilang'
        //        'notes' => 'notes'
        //    ],
        //    item_id_2 => ...
        // ]

        $this->db->beginTransaction();
        try {
            $returnCode = $this->generateReturnCode();

            // 1. Insert into returns
            $sqlReturn = "INSERT INTO returns (loan_id, return_code, return_date, processed_by) 
                          VALUES (:loan_id, :return_code, CURRENT_TIMESTAMP(), :processed_by)";
            $stmtReturn = $this->db->prepare($sqlReturn);
            $stmtReturn->execute([
                'loan_id' => $loanId,
                'return_code' => $returnCode,
                'processed_by' => $officerId
            ]);

            $returnId = $this->db->lastInsertId();

            // 2. Process each returned item and update stocks & conditions
            $sqlItem = "INSERT INTO return_items (return_id, item_id, quantity, condition_status, notes) 
                        VALUES (:return_id, :item_id, :quantity, :condition_status, :notes)";
            $stmtItem = $this->db->prepare($sqlItem);

            foreach ($itemsCondition as $itemId => $data) {
                // Insert details
                $stmtItem->execute([
                    'return_id' => $returnId,
                    'item_id' => $itemId,
                    'quantity' => $data['quantity'],
                    'condition_status' => $data['condition'],
                    'notes' => $data['notes'] ?? ''
                ]);

                // Update item stock and condition
                // Fetch current item details
                $sqlFetch = "SELECT total_qty, available_qty, condition_status FROM items WHERE id = :id";
                $stmtFetch = $this->db->prepare($sqlFetch);
                $stmtFetch->execute(['id' => $itemId]);
                $item = $stmtFetch->fetch();

                if (!$item) {
                    throw new Exception("Barang dengan ID $itemId tidak ditemukan.");
                }

                $newAvailableQty = $item['available_qty'];
                $newTotalQty = $item['total_qty'];
                $newCondition = $item['condition_status'];

                // Update stock logic based on condition:
                if ($data['condition'] === 'Baik' || $data['condition'] === 'Rusak Ringan') {
                    // Added back to available stock
                    $newAvailableQty += $data['quantity'];
                    
                    // If the condition is Rusak Ringan, we update item general condition status to Rusak Ringan if it was previously Baik
                    if ($data['condition'] === 'Rusak Ringan' && $item['condition_status'] === 'Baik') {
                        $newCondition = 'Rusak Ringan';
                    }
                } elseif ($data['condition'] === 'Rusak Berat') {
                    // Not available for borrowing, remove from active pool
                    // Subtract from total quantity since it's now decommissioned
                    $newTotalQty -= $data['quantity'];
                    if ($newTotalQty < 0) $newTotalQty = 0;
                    $newCondition = 'Rusak Berat';
                } elseif ($data['condition'] === 'Hilang') {
                    // Lost, subtract from total quantity
                    $newTotalQty -= $data['quantity'];
                    if ($newTotalQty < 0) $newTotalQty = 0;
                    $newCondition = 'Hilang';
                }

                // Make sure available does not exceed total
                if ($newAvailableQty > $newTotalQty) {
                    $newAvailableQty = $newTotalQty;
                }

                $sqlUpdate = "UPDATE items 
                              SET total_qty = :total, available_qty = :available, condition_status = :condition 
                              WHERE id = :id";
                $stmtUpdate = $this->db->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    'id' => $itemId,
                    'total' => $newTotalQty,
                    'available' => $newAvailableQty,
                    'condition' => $newCondition
                ]);
            }

            // 3. Update loan record (actual return date & status = Selesai)
            $sqlLoan = "UPDATE loans 
                        SET status = 'Selesai', actual_return_date = CURRENT_DATE() 
                        WHERE id = :loan_id";
            $stmtLoan = $this->db->prepare($sqlLoan);
            $stmtLoan->execute(['loan_id' => $loanId]);

            $this->db->commit();
            return $returnId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
