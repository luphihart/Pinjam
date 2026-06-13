<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class Notification {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function send($userId, $title, $message, $type = 'info') {
        $sql = "INSERT INTO notifications (user_id, title, message, type) 
                VALUES (:user_id, :title, :message, :type)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type
        ]);
    }

    public function sendToRole($roleName, $title, $message, $type = 'info') {
        // Fetch users in the specific role
        $sqlUsers = "SELECT u.id FROM users u JOIN roles r ON u.role_id = r.id WHERE r.role_name = :role_name AND u.status = 'active'";
        $stmtUsers = $this->db->prepare($sqlUsers);
        $stmtUsers->execute(['role_name' => $roleName]);
        $users = $stmtUsers->fetchAll(PDO::FETCH_COLUMN);

        foreach ($users as $userId) {
            $this->send($userId, $title, $message, $type);
        }
    }

    public function getByUser($userId, $limit = 20) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :user_id 
                ORDER BY id DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getUnreadCount($userId) {
        $sql = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function markAsRead($notificationId, $userId) {
        $sql = "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id' => $notificationId,
            'user_id' => $userId
        ]);
    }

    public function markAllAsRead($userId) {
        $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $userId]);
    }
}
