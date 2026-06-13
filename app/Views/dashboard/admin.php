<?php
// Admin Dashboard View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Ringkasan Sistem</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Pantau ketersediaan barang dan status transaksi sekolah hari ini.</p>
    </div>
</div>

<!-- ALERT ALERTS FOR ACTIONS REQUIRED -->
<?php if ($stats['pending_approval'] > 0 && $_SESSION['user_role'] === 'Administrator'): ?>
    <div class="alert alert-warning" style="display:flex; align-items:center; gap:0.5rem;">
        <i class="fa-solid fa-bell-exclamation fa-lg"></i>
        <span>Ada <strong><?php echo $stats['pending_approval']; ?> pengajuan peminjaman baru</strong> yang memerlukan persetujuan Anda. <a href="<?php echo BASE_URL; ?>/peminjaman" style="color: inherit; font-weight:700; text-decoration:underline;">Buka Persetujuan</a></span>
    </div>
<?php endif; ?>

<!-- METRIC CARDS -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-details">
            <h3>Total Barang</h3>
            <div class="metric-number"><?php echo number_format($stats['total_items']); ?></div>
        </div>
        <div class="metric-icon primary">
            <i class="fa-solid fa-boxes-stacked"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-details">
            <h3>Barang Tersedia</h3>
            <div class="metric-number"><?php echo number_format($stats['available_items']); ?></div>
        </div>
        <div class="metric-icon success">
            <i class="fa-solid fa-box"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-details">
            <h3>Sedang Dipinjam</h3>
            <div class="metric-number"><?php echo number_format($stats['borrowed_items']); ?></div>
        </div>
        <div class="metric-icon primary" style="background-color: #eff6ff; color: #3b82f6;">
            <i class="fa-solid fa-hand-holding-hand"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-details">
            <h3>Barang Rusak</h3>
            <div class="metric-number"><?php echo number_format($stats['damaged_items']); ?></div>
        </div>
        <div class="metric-icon warning">
            <i class="fa-solid fa-screwdriver-wrench"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-details">
            <h3>Barang Hilang</h3>
            <div class="metric-number"><?php echo number_format($stats['lost_items']); ?></div>
        </div>
        <div class="metric-icon danger">
            <i class="fa-solid fa-circle-question"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-details">
            <h3>Pinjam Bulan Ini</h3>
            <div class="metric-number"><?php echo number_format($stats['month_loans']); ?></div>
        </div>
        <div class="metric-icon primary" style="background-color: #f5f3ff; color: #8b5cf6;">
            <i class="fa-solid fa-calendar-days"></i>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 2rem;">
    <!-- LEFT COLUMN: RECENT LOANS -->
    <div>
        <div class="card">
            <div class="card-header">
                <span>Pengajuan & Transaksi Terbaru</span>
                <a href="<?php echo BASE_URL; ?><?php echo $_SESSION['user_role'] === 'Administrator' ? '/peminjaman' : '/pengembalian'; ?>" class="btn btn-secondary btn-xs">Lihat Semua</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode Pinjam</th>
                                <th>Peminjam</th>
                                <th>Tanggal Pinjam</th>
                                <th>Batas Kembali</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLoans)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--text-muted);">Belum ada riwayat transaksi</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentLoans as $loan): ?>
                                    <tr>
                                        <td><strong><?php echo AppConfig::escape($loan['loan_code']); ?></strong></td>
                                        <td><?php echo AppConfig::escape($loan['borrower_name']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($loan['loan_date'])); ?></td>
                                        <td><?php echo date('d M Y', strtotime($loan['return_date'])); ?></td>
                                        <td>
                                            <?php 
                                            $badgeClass = 'badge-secondary';
                                            if ($loan['status'] === 'Dipinjam') $badgeClass = 'badge-info';
                                            elseif ($loan['status'] === 'Disetujui') $badgeClass = 'badge-success';
                                            elseif ($loan['status'] === 'Selesai') $badgeClass = 'badge-success';
                                            elseif ($loan['status'] === 'Ditolak') $badgeClass = 'badge-danger';
                                            elseif ($loan['status'] === 'Menunggu Persetujuan') $badgeClass = 'badge-warning';
                                            ?>
                                            <span class="badge <?php echo $badgeClass; ?>"><?php echo $loan['status']; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN: TOP ITEMS & LOGS -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <!-- Top Items -->
        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <span>Barang Sering Dipinjam</span>
            </div>
            <div class="card-body">
                <?php if (empty($topItems)): ?>
                    <p style="font-size: 0.85rem; color: var(--text-muted); text-align: center;">Belum ada statistik peminjaman barang.</p>
                <?php else: ?>
                    <ul style="list-style: none;">
                        <?php foreach ($topItems as $item): ?>
                            <li style="display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid var(--border-color);">
                                <div style="max-width: 75%;">
                                    <span style="font-weight: 600; font-size: 0.85rem; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo AppConfig::escape($item['item_name']); ?>
                                    </span>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo AppConfig::escape($item['item_code']); ?> | <?php echo AppConfig::escape($item['category_name']); ?></span>
                                </div>
                                <span class="badge badge-success"><?php echo $item['borrow_count']; ?>x dipinjam</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- SYSTEM LOGS SECTION (ADMIN ONLY) -->
<?php if ($_SESSION['user_role'] === 'Administrator'): ?>
    <div class="card">
        <div class="card-header">
            <span>Aktivitas Sistem Terbaru</span>
            <a href="<?php echo BASE_URL; ?>/activity-log" class="btn btn-secondary btn-xs">Lihat Log Audit</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table class="table" style="font-size: 0.8rem;">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentActivities)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--text-muted);">Belum ada log aktivitas</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentActivities as $log): ?>
                                <tr>
                                    <td><?php echo date('d M Y, H:i', strtotime($log['created_at'])); ?></td>
                                    <td>
                                        <strong><?php echo AppConfig::escape($log['user_name'] ?? 'Sistem'); ?></strong> 
                                        <span style="color: var(--text-muted); font-size: 0.7rem;">(<?php echo AppConfig::escape($log['role_name'] ?? 'Anonim'); ?>)</span>
                                    </td>
                                    <td><?php echo AppConfig::escape($log['activity']); ?></td>
                                    <td><code><?php echo AppConfig::escape($log['ip_address']); ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
