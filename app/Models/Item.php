<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class Item {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll($filters = [], $limit = null, $offset = null) {
        $sql = "SELECT i.*, c.category_name, c.category_code, l.location_name 
                FROM items i 
                JOIN categories c ON i.category_id = c.id 
                JOIN locations l ON i.location_id = l.id 
                WHERE i.is_active = 1";
        
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND (i.item_code LIKE :s1 OR i.item_name LIKE :s2 OR i.brand LIKE :s3 OR i.model LIKE :s4)";
            $searchVal = '%' . $filters['search'] . '%';
            $params['s1'] = $searchVal;
            $params['s2'] = $searchVal;
            $params['s3'] = $searchVal;
            $params['s4'] = $searchVal;
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND i.category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['location_id'])) {
            $sql .= " AND i.location_id = :location_id";
            $params['location_id'] = $filters['location_id'];
        }

        if (!empty($filters['condition_status'])) {
            $sql .= " AND i.condition_status = :condition_status";
            $params['condition_status'] = $filters['condition_status'];
        }

        $sql .= " ORDER BY i.id DESC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        if ($limit !== null && $offset !== null) {
            $stmt = $this->db->prepare($sql);
            // Bind value with PDO::PARAM_INT for pagination
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            $stmt->bindValue('limit', (int)$limit, PDO::PARAM_INT);
            $stmt->bindValue('offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        }
    }

    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) 
                FROM items i 
                WHERE i.is_active = 1";
        
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND (i.item_code LIKE :s1 OR i.item_name LIKE :s2 OR i.brand LIKE :s3 OR i.model LIKE :s4)";
            $searchVal = '%' . $filters['search'] . '%';
            $params['s1'] = $searchVal;
            $params['s2'] = $searchVal;
            $params['s3'] = $searchVal;
            $params['s4'] = $searchVal;
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND i.category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['location_id'])) {
            $sql .= " AND i.location_id = :location_id";
            $params['location_id'] = $filters['location_id'];
        }

        if (!empty($filters['condition_status'])) {
            $sql .= " AND i.condition_status = :condition_status";
            $params['condition_status'] = $filters['condition_status'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public function getById($id) {
        $sql = "SELECT i.*, c.category_name, c.category_code, l.location_name 
                FROM items i 
                JOIN categories c ON i.category_id = c.id 
                JOIN locations l ON i.location_id = l.id 
                WHERE i.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getByCode($code) {
        $sql = "SELECT i.*, c.category_name, l.location_name 
                FROM items i 
                JOIN categories c ON i.category_id = c.id 
                JOIN locations l ON i.location_id = l.id 
                WHERE i.item_code = :code AND i.is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => $code]);
        return $stmt->fetch();
    }

    public function generateItemCode($categoryId) {
        // Get Category Code
        $sqlCat = "SELECT category_code FROM categories WHERE id = :id";
        $stmtCat = $this->db->prepare($sqlCat);
        $stmtCat->execute(['id' => $categoryId]);
        $catCode = $stmtCat->fetchColumn();

        if (!$catCode) {
            $catCode = "BAR"; // Default fallback
        }

        // Get max serial number for this category code
        $sqlMax = "SELECT item_code FROM items WHERE item_code LIKE :prefix ORDER BY item_code DESC LIMIT 1";
        $stmtMax = $this->db->prepare($sqlMax);
        $stmtMax->execute(['prefix' => $catCode . '-%']);
        $maxCode = $stmtMax->fetchColumn();

        if ($maxCode) {
            // Extract the numeric part (e.g. CAM-001 -> 001)
            $parts = explode('-', $maxCode);
            $number = isset($parts[1]) ? (int)$parts[1] : 0;
            $nextNumber = $number + 1;
        } else {
            $nextNumber = 1;
        }

        // Format to PREFIX-000
        return $catCode . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function create($data) {
        $sql = "INSERT INTO items (item_code, item_name, category_id, brand, model, serial_number, location_id, condition_status, total_qty, available_qty, description, image_path, is_active) 
                VALUES (:item_code, :item_name, :category_id, :brand, :model, :serial_number, :location_id, :condition_status, :total_qty, :available_qty, :description, :image_path, :is_active)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'item_code' => $data['item_code'],
            'item_name' => $data['item_name'],
            'category_id' => $data['category_id'],
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'location_id' => $data['location_id'],
            'condition_status' => $data['condition_status'] ?? 'Baik',
            'total_qty' => $data['total_qty'],
            'available_qty' => $data['total_qty'], // initially, available = total
            'description' => $data['description'] ?? null,
            'image_path' => $data['image_path'] ?? null,
            'is_active' => $data['is_active'] ?? 1
        ]);
    }

    public function update($id, $data) {
        // We need to carefully update total_qty and available_qty.
        // If total_qty is updated, we adjust available_qty based on the difference.
        $currentItem = $this->getById($id);
        if (!$currentItem) return false;

        $totalDiff = $data['total_qty'] - $currentItem['total_qty'];
        $newAvailable = $currentItem['available_qty'] + $totalDiff;
        if ($newAvailable < 0) {
            $newAvailable = 0; // Prevent negative stock if currently borrowed items exceed new total
        }

        $sql = "UPDATE items 
                SET item_name = :item_name, category_id = :category_id, brand = :brand, model = :model, 
                    serial_number = :serial_number, location_id = :location_id, condition_status = :condition_status, 
                    total_qty = :total_qty, available_qty = :available_qty, description = :description, 
                    image_path = :image_path, is_active = :is_active 
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'item_name' => $data['item_name'],
            'category_id' => $data['category_id'],
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'location_id' => $data['location_id'],
            'condition_status' => $data['condition_status'],
            'total_qty' => $data['total_qty'],
            'available_qty' => $newAvailable,
            'description' => $data['description'] ?? null,
            'image_path' => $data['image_path'] ?? $currentItem['image_path'],
            'is_active' => $data['is_active'] ?? 1
        ]);
    }

    public function delete($id) {
        // Check if there are active loans containing this item
        $sqlCheck = "SELECT COUNT(*) FROM loan_items li 
                     JOIN loans l ON li.loan_id = l.id 
                     WHERE li.item_id = :id AND l.status IN ('Dipinjam', 'Disetujui')";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute(['id' => $id]);
        if ($stmtCheck->fetchColumn() > 0) {
            return false; // Cannot delete item currently in use
        }

        // Soft delete for safety
        $sql = "UPDATE items SET is_active = 0 WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    public function search($query) {
        $sql = "SELECT i.*, c.category_name, l.location_name 
                FROM items i 
                JOIN categories c ON i.category_id = c.id 
                JOIN locations l ON i.location_id = l.id 
                WHERE i.is_active = 1 
                  AND (i.item_code LIKE :q1 
                       OR i.item_name LIKE :q2 
                       OR c.category_name LIKE :q3 
                       OR i.brand LIKE :q4)
                LIMIT 10";
        $stmt = $this->db->prepare($sql);
        $param = '%' . $query . '%';
        $stmt->execute([
            'q1' => $param,
            'q2' => $param,
            'q3' => $param,
            'q4' => $param
        ]);
        return $stmt->fetchAll();
    }

    public function updateQty($id, $qtyDiff) {
        $sql = "UPDATE items SET available_qty = available_qty + :qty_diff WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id, 'qty_diff' => $qtyDiff]);
    }

    public function getStatSummary() {
        $stats = [];
        
        // Total Items
        $stats['total_items'] = (int) $this->db->query("SELECT SUM(total_qty) FROM items WHERE is_active = 1")->fetchColumn();
        
        // Available
        $stats['available_items'] = (int) $this->db->query("SELECT SUM(available_qty) FROM items WHERE is_active = 1 AND condition_status = 'Baik'")->fetchColumn();
        
        // Borrowed
        $stats['borrowed_items'] = (int) $this->db->query("SELECT IFNULL(SUM(li.quantity), 0) FROM loan_items li JOIN loans l ON li.loan_id = l.id WHERE l.status = 'Dipinjam'")->fetchColumn();
        
        // Rusak
        $stats['damaged_items'] = (int) $this->db->query("SELECT COUNT(*) FROM items WHERE is_active = 1 AND condition_status IN ('Rusak Ringan', 'Rusak Berat')")->fetchColumn();
        
        // Hilang
        $stats['lost_items'] = (int) $this->db->query("SELECT COUNT(*) FROM items WHERE is_active = 1 AND condition_status = 'Hilang'")->fetchColumn();

        // Pending Approval
        $stats['pending_approval'] = (int) $this->db->query("SELECT COUNT(*) FROM loans WHERE status = 'Menunggu Persetujuan'")->fetchColumn();

        return $stats;
    }

    public function getMostBorrowedItems($limit = 5) {
        $sql = "SELECT i.item_code, i.item_name, c.category_name, COUNT(li.id) as borrow_count 
                FROM loan_items li
                JOIN items i ON li.item_id = i.id
                JOIN categories c ON i.category_id = c.id
                GROUP BY i.id
                ORDER BY borrow_count DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
