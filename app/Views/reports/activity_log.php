<?php
// System Audit Trail Activity Log View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Log Aktivitas Sistem</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Audit trail log aktivitas seluruh pengguna sistem, login/logout, pengajuan, persetujuan, dan mutasi barang.</p>
    </div>
</div>

<!-- DATA TABLE CARD -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 20%;">Waktu Aktivitas</th>
                        <th style="width: 25%;">Nama Pengguna</th>
                        <th style="width: 15%;">Hak Akses</th>
                        <th>Aktivitas Pencatatan</th>
                        <th style="width: 15%;">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">Belum ada riwayat aktivitas dicatat</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo date('d M Y, H:i:s', strtotime($log['created_at'])); ?></td>
                                <td>
                                    <strong><?php echo AppConfig::escape($log['user_name'] ?? 'Sistem / Tamu'); ?></strong>
                                    <?php if (isset($log['user_username'])): ?>
                                        <span style="font-size:0.75rem; color:var(--text-muted); block;">(<?php echo AppConfig::escape($log['user_username']); ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (isset($log['role_name'])): ?>
                                        <?php 
                                        $logRole = 'badge-secondary';
                                        if ($log['role_name'] === 'Administrator') $logRole = 'badge-danger';
                                        elseif ($log['role_name'] === 'Petugas Inventaris') $logRole = 'badge-warning';
                                        elseif ($log['role_name'] === 'Guru') $logRole = 'badge-info';
                                        elseif ($log['role_name'] === 'Murid') $logRole = 'badge-success';
                                        ?>
                                        <span class="badge <?php echo $logRole; ?>"><?php echo $log['role_name']; ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Sistem</span>
                                    <?php endif; ?>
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

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
