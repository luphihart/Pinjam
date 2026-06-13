<?php
namespace App\Config;

class AppConfig {
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function isLoggedIn() {
        self::startSession();
        return isset($_SESSION['user_id']);
    }

    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            self::redirect('/login');
        }
    }

    public static function requireRole($allowedRoles) {
        self::requireLogin();
        $userRole = $_SESSION['user_role'] ?? '';
        if (is_array($allowedRoles)) {
            if (!in_array($userRole, $allowedRoles)) {
                self::redirect('/dashboard?error=unauthorized');
            }
        } else {
            if ($userRole !== $allowedRoles) {
                self::redirect('/dashboard?error=unauthorized');
            }
        }
    }

    public static function redirect($path) {
        if (!defined('BASE_URL')) {
            require_once dirname(dirname(__DIR__)) . '/config.php';
        }
        $url = BASE_URL . $path;
        header("Location: $url");
        exit();
    }

    public static function escape($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }

    public static function generateCsrfToken() {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrfToken($token) {
        self::startSession();
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        return true;
    }

    public static function setFlashMessage($type, $message) {
        self::startSession();
        $_SESSION['flash'] = [
            'type' => $type, // success, danger, warning, info
            'message' => $message
        ];
    }

    public static function getFlashMessage() {
        self::startSession();
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    public static function getClientIp() {
        $ip = '127.0.0.1';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        // Handle comma-separated proxy IPs (take the first/client IP)
        if (strpos($ip, ',') !== false) {
            $parts = explode(',', $ip);
            $ip = trim($parts[0]);
        }
        
        // Normalize IPv6 loopback to IPv4 loopback for cleaner presentation
        if ($ip === '::1') {
            $ip = '127.0.0.1';
        }
        
        return $ip;
    }
}
