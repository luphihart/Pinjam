<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class Location {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getAll() {
        $sql = "SELECT * FROM locations ORDER BY location_name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getById($id) {
        $sql = "SELECT * FROM locations WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO locations (location_name, description) 
                VALUES (:location_name, :description)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'location_name' => $data['location_name'],
            'description' => $data['description'] ?? null
        ]);
    }

    public function update($id, $data) {
        $sql = "UPDATE locations 
                SET location_name = :location_name, description = :description 
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'location_name' => $data['location_name'],
            'description' => $data['description'] ?? null
        ]);
    }

    public function delete($id) {
        // Check if there are items stored in this location
        $sqlCheck = "SELECT COUNT(*) FROM items WHERE location_id = :id";
        $stmtCheck = $this->db->prepare($sqlCheck);
        $stmtCheck->execute(['id' => $id]);
        if ($stmtCheck->fetchColumn() > 0) {
            return false; // Can't delete location with items
        }

        $sql = "DELETE FROM locations WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
}
