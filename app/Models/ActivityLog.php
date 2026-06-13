<?php
namespace App\Models;

use App\Config\Database;
use App\Config\AppConfig;
use PDO;

class ActivityLog {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function log($userId, $activity) {
        $sql = "INSERT INTO activity_logs (user_id, activity, ip_address) 
                VALUES (:user_id, :activity, :ip_address)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'activity' => $activity,
            'ip_address' => AppConfig::getClientIp()
        ]);
    }

    public function getAll($limit = 100) {
        $sql = "SELECT al.*, u.name as user_name, u.username as user_username, r.role_name 
                FROM activity_logs al 
                LEFT JOIN users u ON al.user_id = u.id 
                LEFT JOIN roles r ON u.role_id = r.id
                ORDER BY al.id DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
