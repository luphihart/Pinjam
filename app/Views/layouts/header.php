<?php
// Layout Header Template
use App\Config\AppConfig;
$userRole = $_SESSION['user_role'] ?? '';
$userName = $_SESSION['user_name'] ?? '';
$userInitial = !empty($userName) ? strtoupper(substr($userName, 0, 1)) : 'U';

// Load school settings dynamically
$settingModel = new \App\Models\Setting();
$schoolSettings = $settingModel->getAll();
$schoolName = !empty($schoolSettings['school_name']) ? $schoolSettings['school_name'] : (defined('APP_NAME') ? APP_NAME : 'SDN 01 Pinjam');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($viewTitle) ? $viewTitle . ' - ' . AppConfig::escape($schoolName) : AppConfig::escape($schoolName); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/favicon.svg">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons (CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Main Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/main.css">
    
    <script>
        // Expose BASE_URL to client scripts
        window.baseUrl = '<?php echo BASE_URL; ?>';
        window.userRole = '<?php echo $userRole; ?>';
    </script>
</head>
<body>
    <div class="app-container">
        
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <i class="fa-solid fa-boxes-stacked fa-xl" style="color: #3b82f6; margin-right: 0.75rem;"></i>
                <span class="sidebar-brand-text"><?php echo AppConfig::escape($schoolName); ?></span>
            </div>
            
            <ul class="sidebar-menu">
                <!-- Dashboard (All Roles) -->
                <li class="sidebar-menu-item <?php echo $path === '/dashboard' ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>/dashboard" class="sidebar-menu-link">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <?php if ($userRole === 'Administrator' || $userRole === 'Petugas Inventaris'): ?>
                    <!-- Master Data Category (Admin / Petugas) -->
                    <li class="sidebar-menu-item <?php echo $path === '/barang' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/barang" class="sidebar-menu-link">
                            <i class="fa-solid fa-box-open"></i>
                            <span>Data Barang</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item <?php echo $path === '/kategori' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/kategori" class="sidebar-menu-link">
                            <i class="fa-solid fa-tags"></i>
                            <span>Kategori</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item <?php echo $path === '/lokasi' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/lokasi" class="sidebar-menu-link">
                            <i class="fa-solid fa-location-dot"></i>
                            <span>Lokasi Gudang</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($userRole === 'Guru' || $userRole === 'Murid'): ?>
                    <!-- Katalog Barang (Borrower) -->
                    <li class="sidebar-menu-item <?php echo $path === '/katalog-barang' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/katalog-barang" class="sidebar-menu-link">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <span>Katalog Barang</span>
                        </a>
                    </li>
                    <!-- Peminjaman Saya (Borrower) -->
                    <li class="sidebar-menu-item <?php echo $path === '/peminjaman-saya' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/peminjaman-saya" class="sidebar-menu-link">
                            <i class="fa-solid fa-clipboard-list"></i>
                            <span>Peminjaman Saya</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($userRole === 'Administrator' || $userRole === 'Petugas Inventaris'): ?>
                    <!-- Persetujuan Peminjaman (Admin / Petugas) -->
                    <li class="sidebar-menu-item <?php echo $path === '/peminjaman' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/peminjaman" class="sidebar-menu-link">
                            <i class="fa-solid fa-clipboard-check"></i>
                            <span>Persetujuan Pinjam</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($userRole === 'Administrator' || $userRole === 'Petugas Inventaris'): ?>
                    <!-- Pengembalian (Admin / Petugas) -->
                    <li class="sidebar-menu-item <?php echo $path === '/pengembalian' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/pengembalian" class="sidebar-menu-link">
                            <i class="fa-solid fa-rotate-left"></i>
                            <span>Pengembalian</span>
                        </a>
                    </li>
                    <!-- Laporan (Admin / Petugas) -->
                    <li class="sidebar-menu-item <?php echo $path === '/laporan' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/laporan" class="sidebar-menu-link">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                            <span>Laporan Sistem</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($userRole === 'Administrator'): ?>
                    <!-- Kelola Pengguna (Admin Only) -->
                    <li class="sidebar-menu-item <?php echo $path === '/pengguna' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/pengguna" class="sidebar-menu-link">
                            <i class="fa-solid fa-users-gear"></i>
                            <span>Kelola Pengguna</span>
                        </a>
                    </li>
                    <!-- Log Aktivitas (Admin Only) -->
                    <li class="sidebar-menu-item <?php echo $path === '/activity-log' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/activity-log" class="sidebar-menu-link">
                            <i class="fa-solid fa-list-check"></i>
                            <span>Log Aktivitas</span>
                        </a>
                    </li>
                    <!-- Pengaturan Sistem (Admin Only) -->
                    <li class="sidebar-menu-item <?php echo $path === '/pengaturan' ? 'active' : ''; ?>">
                        <a href="<?php echo BASE_URL; ?>/pengaturan" class="sidebar-menu-link">
                            <i class="fa-solid fa-gears"></i>
                            <span>Pengaturan</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <!-- Notifikasi (All Roles) -->
                <li class="sidebar-menu-item <?php echo $path === '/notifikasi' ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>/notifikasi" class="sidebar-menu-link">
                        <i class="fa-solid fa-bell"></i>
                        <span>Notifikasi</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                &copy; <?php echo date('Y'); ?> <?php echo AppConfig::escape($schoolName); ?>
            </div>
        </aside>

        <!-- MAIN CONTENT WRAPPER -->
        <div class="main-wrapper">
            
            <!-- TOP NAVBAR -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="sidebar-toggle" id="sidebar-toggle-btn">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    
                    <!-- Global Search Input with AJAX Auto-complete -->
                    <div class="search-wrapper">
                        <div class="search-input-group">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" placeholder="Pencarian cepat barang..." id="global-search-input" autocomplete="off">
                        </div>
                        <div class="search-results-dropdown" id="search-results-dropdown"></div>
                    </div>
                </div>
                
                <div class="topbar-right">
                    <!-- Notification Bell Dropdown -->
                    <div class="notif-bell-container">
                        <button class="notif-bell-btn" id="notif-bell-btn">
                            <i class="fa-regular fa-bell"></i>
                            <span class="notif-badge" id="notif-badge" style="display: none;">0</span>
                        </button>
                        <div class="notif-dropdown" id="notif-dropdown">
                            <div class="notif-dropdown-header">
                                <span>Notifikasi Terbaru</span>
                                <button onclick="window.markAllNotifsRead()">Tandai Semua Dibaca</button>
                            </div>
                            <div class="notif-list-dropdown" id="notif-list-dropdown">
                                <!-- AJAX notifications render here -->
                            </div>
                            <div class="notif-dropdown-footer">
                                <a href="<?php echo BASE_URL; ?>/notifikasi">Lihat Semua Notifikasi</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Profile Dropdown -->
                    <div class="user-profile-menu">
                        <button class="profile-btn" id="profile-btn">
                            <div class="profile-avatar"><?php echo $userInitial; ?></div>
                            <span><?php echo AppConfig::escape($userName); ?></span>
                            <i class="fa-solid fa-chevron-down fa-xs"></i>
                        </button>
                        <div class="profile-dropdown" id="profile-dropdown">
                            <div style="padding: 0.75rem 1rem; border-bottom:1px solid var(--border-color); font-size: 0.75rem; color:var(--text-muted);">
                                Role: <strong><?php echo $userRole; ?></strong>
                            </div>
                            <a href="<?php echo BASE_URL; ?>/logout" class="profile-dropdown-link">
                                <i class="fa-solid fa-right-from-bracket"></i> Keluar
                            </a>
                        </div>
                    </div>
                </div>
            </header>
            
            <main class="content-body">
                
                <!-- BREADCRUMBS -->
                <ul class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard">Home</a></li>
                    <?php if (isset($viewTitle)): ?>
                        <li class="breadcrumb-item"><?php echo AppConfig::escape($viewTitle); ?></li>
                    <?php endif; ?>
                </ul>
                
                <!-- FLASH MESSAGE NOTIFICATIONS -->
                <?php 
                $flash = AppConfig::getFlashMessage();
                if ($flash): 
                ?>
                    <div class="alert alert-<?php echo $flash['type']; ?>">
                        <?php echo $flash['message']; ?>
                    </div>
                <?php endif; ?>
