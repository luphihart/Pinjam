<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class Setting {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Get all settings as a flat associative array
     */
    public function getAll() {
        $sql = "SELECT key_name, value_text FROM settings";
        $results = $this->db->query($sql)->fetchAll();
        
        $settings = [];
        foreach ($results as $row) {
            $settings[$row['key_name']] = $row['value_text'];
        }
        return $settings;
    }

    /**
     * Get a single setting value by key
     */
    public function get($keyName, $default = '') {
        $sql = "SELECT value_text FROM settings WHERE key_name = :key_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['key_name' => $keyName]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    }

    /**
     * Update multiple settings in one transaction
     */
    public function updateAll($data) {
        $this->db->beginTransaction();
        try {
            $sql = "INSERT INTO settings (key_name, value_text) 
                    VALUES (:key_name, :value_text) 
                    ON DUPLICATE KEY UPDATE value_text = :value_text_update";
            $stmt = $this->db->prepare($sql);
            
            foreach ($data as $key => $value) {
                $stmt->execute([
                    'key_name' => $key,
                    'value_text' => $value,
                    'value_text_update' => $value
                ]);
            }
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}
