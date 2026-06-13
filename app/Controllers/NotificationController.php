<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Models\Notification;

class NotificationController {
    private $notifModel;

    public function __construct() {
        $this->notifModel = new Notification();
    }

    public function index() {
        AppConfig::requireLogin();
        
        $userId = $_SESSION['user_id'];
        $notifications = $this->notifModel->getByUser($userId, 100);
        
        $viewTitle = "Notifikasi";
        require_once dirname(dirname(__DIR__)) . '/app/Views/notifications/index.php';
    }

    // --- AJAX / API ENDPOINTS ---
    public function apiGet() {
        AppConfig::requireLogin();
        $userId = $_SESSION['user_id'];

        $unreadCount = $this->notifModel->getUnreadCount($userId);
        $recentNotifications = $this->notifModel->getByUser($userId, 5);

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'unread_count' => $unreadCount,
            'notifications' => $recentNotifications
        ]);
        exit();
    }

    public function apiMarkRead() {
        AppConfig::requireLogin();
        $userId = $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $notifId = (int) ($_POST['id'] ?? 0);
            
            if ($this->notifModel->markAsRead($notifId, $userId)) {
                $unreadCount = $this->notifModel->getUnreadCount($userId);
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'unread_count' => $unreadCount]);
                exit();
            }
        }

        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Gagal menandai notifikasi dibaca.']);
        exit();
    }

    public function apiMarkAllRead() {
        AppConfig::requireLogin();
        $userId = $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($this->notifModel->markAllAsRead($userId)) {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success', 'unread_count' => 0]);
                exit();
            }
        }

        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Gagal memproses permintaan.']);
        exit();
    }
}
