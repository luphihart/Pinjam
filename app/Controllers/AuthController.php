<?php
namespace App\Controllers;

use App\Config\AppConfig;
use App\Models\User;
use App\Models\ActivityLog;

class AuthController {
    private $userModel;
    private $logModel;

    public function __construct() {
        $this->userModel = new User();
        $this->logModel = new ActivityLog();
    }

    public function login() {
        if (AppConfig::isLoggedIn()) {
            AppConfig::redirect('/dashboard');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            if (empty($username) || empty($password)) {
                $error = "Username dan password wajib diisi.";
                require_once dirname(dirname(__DIR__)) . '/app/Views/auth/login.php';
                return;
            }

            $user = $this->userModel->authenticate($username, $password);

            if ($user) {
                // Set sessions
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role_name'];
                $_SESSION['user_name'] = $user['name'];

                // Log Activity
                $this->logModel->log($user['id'], "Login ke sistem.");

                AppConfig::redirect('/dashboard');
            } else {
                // Log failed attempt
                $this->logModel->log(null, "Gagal login menggunakan username: $username");
                $error = "Username atau password salah atau akun tidak aktif.";
                require_once dirname(dirname(__DIR__)) . '/app/Views/auth/login.php';
            }
        } else {
            require_once dirname(dirname(__DIR__)) . '/app/Views/auth/login.php';
        }
    }

    public function logout() {
        if (AppConfig::isLoggedIn()) {
            $userId = $_SESSION['user_id'];
            $this->logModel->log($userId, "Logout dari sistem.");
            
            // Clear sessions
            session_destroy();
            AppConfig::startSession(); // Restarts a clean session for flash messages if needed
        }
        AppConfig::redirect('/login');
    }

    // --- ADMINISTRATOR USER CRUD ---
    public function users() {
        AppConfig::requireRole('Administrator');

        $users = $this->userModel->getAll();
        $roles = $this->userModel->getRoles();
        
        $viewTitle = "Kelola Pengguna";
        require_once dirname(dirname(__DIR__)) . '/app/Views/users/index.php';
    }

    public function createUser() {
        AppConfig::requireRole('Administrator');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/pengguna');
            }

            $data = [
                'role_id' => (int) $_POST['role_id'],
                'username' => trim($_POST['username']),
                'password' => $_POST['password'],
                'name' => trim($_POST['name']),
                'email' => trim($_POST['email']),
                'phone' => trim($_POST['phone']),
                'status' => $_POST['status'] ?? 'active'
            ];

            // Validations
            if (empty($data['username']) || empty($data['password']) || empty($data['name']) || empty($data['email'])) {
                AppConfig::setFlashMessage('danger', 'Semua field wajib diisi.');
                AppConfig::redirect('/pengguna');
            }

            // Check unique username
            if ($this->userModel->getByUsername($data['username'])) {
                AppConfig::setFlashMessage('danger', 'Username sudah terdaftar.');
                AppConfig::redirect('/pengguna');
            }

            // Check unique email
            if ($this->userModel->getByEmail($data['email'])) {
                AppConfig::setFlashMessage('danger', 'Email sudah terdaftar.');
                AppConfig::redirect('/pengguna');
            }

            if ($this->userModel->create($data)) {
                $this->logModel->log($_SESSION['user_id'], "Membuat pengguna baru: " . $data['username']);
                AppConfig::setFlashMessage('success', 'Pengguna berhasil ditambahkan.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menambahkan pengguna.');
            }
            AppConfig::redirect('/pengguna');
        }
    }

    public function editUser() {
        AppConfig::requireRole('Administrator');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/pengguna');
            }

            $id = (int) $_POST['id'];
            $data = [
                'role_id' => (int) $_POST['role_id'],
                'username' => trim($_POST['username']),
                'password' => $_POST['password'] ?? '',
                'name' => trim($_POST['name']),
                'email' => trim($_POST['email']),
                'phone' => trim($_POST['phone']),
                'status' => $_POST['status'] ?? 'active'
            ];

            // Validations
            if (empty($data['username']) || empty($data['name']) || empty($data['email'])) {
                AppConfig::setFlashMessage('danger', 'Semua field wajib diisi.');
                AppConfig::redirect('/pengguna');
            }

            // Check unique username exclude self
            $existUser = $this->userModel->getByUsername($data['username']);
            if ($existUser && (int)$existUser['id'] !== $id) {
                AppConfig::setFlashMessage('danger', 'Username sudah terdaftar.');
                AppConfig::redirect('/pengguna');
            }

            // Check unique email exclude self
            $existEmail = $this->userModel->getByEmail($data['email']);
            if ($existEmail && (int)$existEmail['id'] !== $id) {
                AppConfig::setFlashMessage('danger', 'Email sudah terdaftar.');
                AppConfig::redirect('/pengguna');
            }

            if ($this->userModel->update($id, $data)) {
                $this->logModel->log($_SESSION['user_id'], "Memperbarui pengguna: " . $data['username']);
                AppConfig::setFlashMessage('success', 'Pengguna berhasil diperbarui.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal memperbarui pengguna.');
            }
            AppConfig::redirect('/pengguna');
        }
    }

    public function deleteUser() {
        AppConfig::requireRole('Administrator');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/pengguna');
            }

            $id = (int) $_POST['id'];
            
            $targetUser = $this->userModel->getById($id);
            if (!$targetUser) {
                AppConfig::setFlashMessage('danger', 'Pengguna tidak ditemukan.');
                AppConfig::redirect('/pengguna');
            }

            if ($this->userModel->delete($id)) {
                $this->logModel->log($_SESSION['user_id'], "Menghapus pengguna: " . $targetUser['username']);
                AppConfig::setFlashMessage('success', 'Pengguna berhasil dihapus.');
            } else {
                AppConfig::setFlashMessage('danger', 'Gagal menghapus pengguna (Pengguna sistem tidak dapat dihapus).');
            }
            AppConfig::redirect('/pengguna');
        }
    }

    public function downloadTemplate() {
        AppConfig::requireRole('Administrator');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=template_pengguna.csv');

        $output = fopen('php://output', 'w');
        
        // CSV Headers
        fputcsv($output, ['username', 'password', 'name', 'email', 'phone', 'role_name']);
        
        // Add sample data rows
        fputcsv($output, ['guru_budi', 'budi123', 'Budi Harjo, S.Pd', 'budi.harjo@sekolah.sch.id', '08122334455', 'Guru']);
        fputcsv($output, ['siswa_rian', 'rian123', 'Rian Anggara', 'rian.anggara@sekolah.sch.id', '08122334466', 'Murid']);
        
        fclose($output);
        exit();
    }

    public function importUsers() {
        AppConfig::requireRole('Administrator');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AppConfig::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                AppConfig::setFlashMessage('danger', 'Token keamanan tidak valid.');
                AppConfig::redirect('/pengguna');
            }

            if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                AppConfig::setFlashMessage('danger', 'Gagal mengunggah berkas CSV.');
                AppConfig::redirect('/pengguna');
            }

            $fileTmp = $_FILES['csv_file']['tmp_name'];
            $fileExtension = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));

            if ($fileExtension !== 'csv') {
                AppConfig::setFlashMessage('danger', 'Format berkas tidak didukung. Mohon unggah berkas .csv.');
                AppConfig::redirect('/pengguna');
            }

            // Read roles mapping from DB
            $roles = $this->userModel->getRoles();
            $rolesMap = [];
            foreach ($roles as $r) {
                // E.g. $rolesMap['Guru'] = 3
                $rolesMap[strtolower(trim($r['role_name']))] = (int) $r['id'];
            }

            $successCount = 0;
            $failCount = 0;
            $errors = [];

            if (($handle = fopen($fileTmp, "r")) !== false) {
                // Read header row
                $headers = fgetcsv($handle, 1000, ",");
                
                // Clean headers to remove BOM or spacing
                if ($headers) {
                    $headers[0] = preg_replace('/[\x{FEFF}\x{FFFE}]/u', '', $headers[0]);
                    $headers = array_map('trim', $headers);
                }

                // Verify header format
                $expectedHeaders = ['username', 'password', 'name', 'email', 'phone', 'role_name'];
                if (!$headers || count(array_intersect($expectedHeaders, $headers)) !== count($expectedHeaders)) {
                    AppConfig::setFlashMessage('danger', 'Format header CSV tidak valid. Gunakan template resmi.');
                    fclose($handle);
                    AppConfig::redirect('/pengguna');
                }

                $headerIndex = array_flip($headers);

                // Start row processing
                $rowNum = 1;
                while (($row = fgetcsv($handle, 1000, ",")) !== false) {
                    $rowNum++;
                    
                    // Skip empty rows
                    if (count(array_filter($row)) === 0) continue;

                    $username = trim($row[$headerIndex['username']] ?? '');
                    $password = $row[$headerIndex['password']] ?? '';
                    $name = trim($row[$headerIndex['name']] ?? '');
                    $email = trim($row[$headerIndex['email']] ?? '');
                    $phone = trim($row[$headerIndex['phone']] ?? '');
                    $roleName = trim($row[$headerIndex['role_name']] ?? '');

                    // Basic validations
                    if (empty($username) || empty($password) || empty($name) || empty($email) || empty($roleName)) {
                        $failCount++;
                        $errors[] = "Baris $rowNum: Semua data wajib diisi (kecuali Telepon).";
                        continue;
                    }

                    // Check role existence
                    $roleKey = strtolower($roleName);
                    if (!isset($rolesMap[$roleKey])) {
                        $failCount++;
                        $errors[] = "Baris $rowNum: Peran '$roleName' tidak ditemukan di database.";
                        continue;
                    }
                    $roleId = $rolesMap[$roleKey];

                    // Check unique username
                    if ($this->userModel->getByUsername($username)) {
                        $failCount++;
                        $errors[] = "Baris $rowNum: Username '$username' sudah terdaftar.";
                        continue;
                    }

                    // Check unique email
                    if ($this->userModel->getByEmail($email)) {
                        $failCount++;
                        $errors[] = "Baris $rowNum: Email '$email' sudah terdaftar.";
                        continue;
                    }

                    // Insert user
                    $userData = [
                        'role_id' => $roleId,
                        'username' => $username,
                        'password' => $password,
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'status' => 'active'
                    ];

                    if ($this->userModel->create($userData)) {
                        $successCount++;
                    } else {
                        $failCount++;
                        $errors[] = "Baris $rowNum: Gagal menyimpan data ke database.";
                    }
                }
                fclose($handle);
            }

            // Set final message
            $msg = "Import selesai. $successCount berhasil diimport, $failCount gagal.";
            if (!empty($errors)) {
                $msg .= " Detail kegagalan:<br> - " . implode("<br> - ", array_slice($errors, 0, 5));
                if (count($errors) > 5) {
                    $msg .= "<br> ...dan " . (count($errors) - 5) . " kesalahan lainnya.";
                }
                AppConfig::setFlashMessage('warning', $msg);
            } else {
                AppConfig::setFlashMessage('success', $msg);
            }

            // Log activity
            $this->logModel->log($_SESSION['user_id'], "Melakukan import pengguna dari file CSV ($successCount sukses, $failCount gagal).");
            AppConfig::redirect('/pengguna');
        } else {
            AppConfig::redirect('/pengguna');
        }
    }
}
