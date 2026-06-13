<?php
// User (Borrower: Guru / Murid) Dashboard View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Selamat Datang, <?php echo AppConfig::escape($_SESSION['user_name']); ?>!</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Akses katalog barang inventaris sekolah dan ajukan peminjaman dengan mudah.</p>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>/peminjaman-saya/tambah" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Ajukan Peminjaman</a>
        <a href="<?php echo BASE_URL; ?>/katalog-barang" class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Katalog Barang</a>
    </div>
</div>

<!-- METRIC CARDS -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-details">
            <h3>Peminjaman Aktif</h3>
            <div class="metric-number"><?php echo $personalStats['active_loans']; ?> / 5</div>
        </div>
        <div class="metric-icon primary">
            <i class="fa-solid fa-hand-holding-hand"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-details">
            <h3>Menunggu Persetujuan</h3>
            <div class="metric-number"><?php echo $personalStats['pending_loans']; ?></div>
        </div>
        <div class="metric-icon warning">
            <i class="fa-solid fa-hourglass-half"></i>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-details">
            <h3>Total Pengajuan</h3>
            <div class="metric-number"><?php echo $personalStats['total_loans']; ?></div>
        </div>
        <div class="metric-icon success">
            <i class="fa-solid fa-clipboard-list"></i>
        </div>
    </div>
</div>

<!-- INFO ALERT FOR BORROWERS -->
<?php if ($personalStats['active_loans'] > 0): ?>
    <div class="alert alert-warning" style="display:flex; align-items:center; gap:0.5rem;">
        <i class="fa-solid fa-clock-rotate-left fa-lg"></i>
        <span>Anda memiliki <strong><?php echo $personalStats['active_loans']; ?> barang</strong> yang sedang aktif dipinjam. Harap kembalikan tepat waktu sebelum batas tanggal pengembalian habis. <a href="<?php echo BASE_URL; ?>/peminjaman-saya" style="color: inherit; font-weight:700; text-decoration:underline;">Lihat Detail Pinjaman</a></span>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 2rem;">
    <!-- LEFT: RECENT PERSONAL LOANS -->
    <div>
        <div class="card">
            <div class="card-header">
                <span>Peminjaman Terbaru Saya</span>
                <a href="<?php echo BASE_URL; ?>/peminjaman-saya" class="btn btn-secondary btn-xs">Semua Riwayat</a>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode Pinjam</th>
                                <th>Tanggal Pinjam</th>
                                <th>Batas Kembali</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLoans)): ?>
                                <tr>
                                    <td colspan="4" style="text-align: center; color: var(--text-muted);">Anda belum pernah melakukan pengajuan peminjaman.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentLoans as $loan): ?>
                                    <tr>
                                        <td><strong><?php echo AppConfig::escape($loan['loan_code']); ?></strong></td>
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

    <!-- RIGHT: NOTIFICATIONS PANEL -->
    <div>
        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <span>Notifikasi Baru</span>
                <a href="<?php echo BASE_URL; ?>/notifikasi" class="btn btn-secondary btn-xs">Semua Notif</a>
            </div>
            <div class="card-body" style="padding: 0.5rem 0;">
                <?php if (empty($recentNotifications)): ?>
                    <p style="font-size: 0.85rem; color: var(--text-muted); text-align: center; padding: 1.5rem;">Tidak ada notifikasi baru.</p>
                <?php else: ?>
                    <ul style="list-style: none;">
                        <?php foreach ($recentNotifications as $notif): ?>
                            <li style="padding: 0.75rem 1rem; border-bottom: 1px solid var(--border-color); <?php echo $notif['is_read'] == 0 ? 'background-color: #f0f7ff;' : ''; ?>">
                                <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom: 0.15rem;">
                                    <span style="font-weight: 600; font-size: 0.85rem; color: #111827;"><?php echo AppConfig::escape($notif['title']); ?></span>
                                    <span style="font-size: 0.7rem; color: var(--text-muted);"><?php echo date('d M, H:i', strtotime($notif['created_at'])); ?></span>
                                </div>
                                <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.3;"><?php echo AppConfig::escape($notif['message']); ?></p>
                                <?php if ($notif['is_read'] == 0): ?>
                                    <button class="btn btn-secondary btn-xs" style="margin-top:0.4rem; padding: 0.1rem 0.3rem; font-size: 0.65rem;" onclick="window.markNotifRead(<?php echo $notif['id']; ?>, this.parentElement)">Tandai Dibaca</button>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
