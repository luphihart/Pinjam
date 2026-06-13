<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class Category {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll() {
        $sql = "SELECT * FROM categories ORDER BY category_name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getById($id) {
        $sql = "SELECT * FROM categories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getByCode($code) {
        $sql = "SELECT * FROM categories WHERE category_code = :code";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => $code]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO categories (category_name, category_code, description) 
                VALUES (:category_name, :category_code, :description)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'category_name' => $data['category_name'],
            'category_code' => strtoupper($data['category_code']),
            'description' => $data['description'] ?? null
        ]);
    }

    public function update($id, $data) {
        $sql = "UPDATE categories 
                SET category_name = :category_name, category_code = :category_code, description = :description 
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'category_name' => $data['category_name'],
            'category_code' => strtoupper($data['category_code']),
            'description' => $data['description'] ?? null
        ]);
    }

    public function delete($id) {
        // Check if there are items associated with this category
        $sqlCheck = "SELECT COUNT(*) FROM items WHERE category_id = :id";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute(['id' => $id]);
        if ($stmtCheck->fetchColumn() > 0) {
            return false; // Can't delete category with items
        }

        $sql = "DELETE FROM categories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
}
