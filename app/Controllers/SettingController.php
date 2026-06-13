<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Models\Setting;
use App\Models\ActivityLog;

class SettingController {
    private $settingModel;
    private $logModel;

    public function __construct() {
        $this->settingModel = new Setting();
        $this->logModel = new ActivityLog();
    }

    public function index() {
        AppConfig::requireRole('Administrator');

        $settings = $this->settingModel->getAll();
        $viewTitle = "Pengaturan Sistem";
        require_once dirname(dirname(__DIR__)) . '/app/Views/settings/index.php';
    }

    public function update() {
        AppConfig::requireRole('Administrator');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/pengaturan');
            }

            $data = [
                'school_name' => trim($_POST['school_name'] ?? ''),
                'school_address' => trim($_POST['school_address'] ?? ''),
                'school_phone' => trim($_POST['school_phone'] ?? ''),
                'school_email' => trim($_POST['school_email'] ?? ''),
                'footer_text' => trim($_POST['footer_text'] ?? '')
            ];

            if (empty($data['school_name']) || empty($data['footer_text'])) {
                AppConfig::setFlashMessage('danger', 'Nama Sekolah/Aplikasi dan Teks Footer wajib diisi.');
                AppConfig::redirect('/pengaturan');
            }

            if ($this->settingModel->updateAll($data)) {
                $this->logModel->log($_SESSION['user_id'], "Memperbarui pengaturan identitas sekolah & footer.");
                AppConfig::setFlashMessage('success', 'Pengaturan sistem berhasil diperbarui.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal memperbarui pengaturan sistem.');
            }
            
            AppConfig::redirect('/pengaturan');
        } else {
            AppConfig::redirect('/pengaturan');
        }
    }
}
