<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Models\Item;
use App\Models\Loan;
use App\Models\ActivityLog;
use App\Models\Notification;

class DashboardController {
    private $itemModel;
    private $loanModel;
    private $logModel;
    private $notifModel;

    public function __construct() {
        $this->itemModel = new Item();
        $this->loanModel = new Loan();
        $this->logModel = new ActivityLog();
        $this->notifModel = new Notification();
    }

    public function index() {
        AppConfig::requireLogin();
        
        $role = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];
        
        // Metrics Summary
        $stats = $this->itemModel->getStatSummary();
        
        if ($role === 'Administrator' || $role === 'Petugas Inventaris') {
            // Admin and Staff view
            $recentLoans = $this->loanModel->getRecentLoans(5);
            $recentActivities = $this->logModel->getAll(5);
            $topItems = $this->itemModel->getMostBorrowedItems(5);
            
            // Add custom counts for current month loans
            $currentMonth = date('Y-m');
            $db = \App\Config\Database::getConnection();
            $monthLoans = (int) $db->query("SELECT COUNT(*) FROM loans WHERE DATE_FORMAT(loan_date, '%Y-%m') = '$currentMonth'")->fetchColumn();
            $stats['month_loans'] = $monthLoans;
            
            $viewTitle = "Dashboard Admin";
            require_once dirname(dirname(__DIR__)) . '/app/Views/dashboard/admin.php';
        } else {
            // Guru/Murid (Borrower) view
            $personalStats = [
                'active_loans' => $this->loanModel->getCurrentActiveBorrowedCount($userId),
                'total_loans' => (int) \App\Config\Database::getConnection()->query("SELECT COUNT(*) FROM loans WHERE user_id = $userId")->fetchColumn(),
                'pending_loans' => (int) \App\Config\Database::getConnection()->query("SELECT COUNT(*) FROM loans WHERE user_id = $userId AND status = 'Menunggu Persetujuan'")->fetchColumn(),
            ];
            
            $recentLoans = $this->loanModel->getAll([
                'user_id' => $userId,
                'limit' => 5
            ]);
            
            // Limit to 5
            $recentLoans = array_slice($recentLoans, 0, 5);

            $recentNotifications = $this->notifModel->getByUser($userId, 5);
            
            $viewTitle = "Dashboard Saya";
            require_once dirname(dirname(__DIR__)) . '/app/Views/dashboard/user.php';
        }
    }

    public function activityLogs() {
        AppConfig::requireRole('Administrator');
        
        $logs = $this->logModel->getAll(100);
        $viewTitle = "Log Aktivitas Sistem";
        require_once dirname(dirname(__DIR__)) . '/app/Views/reports/activity_log.php';
    }
}
