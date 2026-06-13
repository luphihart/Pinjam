<?php
// Notifications List History View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Notifikasi Internal</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Daftar riwayat pemberitahuan sistem mengenai aktivitas peminjaman barang Anda.</p>
    </div>
    <div>
        <button class="btn btn-secondary" onclick="window.markAllNotifsRead()"><i class="fa-solid fa-envelope-open"></i> Tandai Semua Dibaca</button>
    </div>
</div>

<div class="card" style="max-width: 800px;">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-regular fa-bell-slash"></i></div>
                <h3 class="empty-state-title">Tidak Ada Notifikasi</h3>
                <p class="empty-state-text">Kotak notifikasi Anda bersih. Belum ada aktivitas baru dari sistem.</p>
            </div>
        <?php else: ?>
            <div style="display:flex; flex-direction:column;">
                <?php foreach ($notifications as $notif): 
                    $unreadStyle = $notif['is_read'] == 0 ? 'background-color:#f0f7ff; border-left:4px solid var(--primary-color);' : 'border-left:4px solid transparent;';
                    
                    $iconClass = 'fa-circle-info text-info';
                    if ($notif['type'] === 'success') $iconClass = 'fa-circle-check text-success';
                    elseif ($notif['type'] === 'danger') $iconClass = 'fa-circle-exclamation text-danger';
                    elseif ($notif['type'] === 'warning') $iconClass = 'fa-triangle-exclamation text-warning';
                ?>
                    <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); display:flex; gap:1rem; align-items:start; transition:background 0.2s; <?php echo $unreadStyle; ?>" class="notif-row-item">
                        <div style="font-size: 1.25rem; margin-top:0.15rem;">
                            <?php if ($notif['type'] === 'success'): ?>
                                <i class="fa-solid fa-circle-check" style="color: var(--success);"></i>
                            <?php elseif ($notif['type'] === 'danger'): ?>
                                <i class="fa-solid fa-circle-exclamation" style="color: var(--danger);"></i>
                            <?php elseif ($notif['type'] === 'warning'): ?>
                                <i class="fa-solid fa-triangle-exclamation" style="color: var(--warning);"></i>
                            <?php else: ?>
                                <i class="fa-solid fa-circle-info" style="color: var(--info);"></i>
                            <?php endif; ?>
                        </div>
                        <div style="flex-grow: 1;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <h4 style="font-size: 0.95rem; font-weight: 700; color: #111827;"><?php echo AppConfig::escape($notif['title']); ?></h4>
                                <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo date('d M Y, H:i', strtotime($notif['created_at'])); ?></span>
                            </div>
                            <p style="font-size: 0.85rem; color: var(--text-color); margin-top: 0.25rem; line-height: 1.4;"><?php echo AppConfig::escape($notif['message']); ?></p>
                            
                            <?php if ($notif['is_read'] == 0): ?>
                                <div style="margin-top: 0.5rem;" class="mark-read-btn-container">
                                    <button class="btn btn-secondary btn-xs" onclick="markRowRead(<?php echo $notif['id']; ?>, this)">Tandai sudah dibaca</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function markRowRead(id, button) {
    const row = button.closest('.notif-row-item');
    
    const formData = new FormData();
    formData.append('id', id);

    fetch(`${window.baseUrl}/api/notifications-read`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            row.style.backgroundColor = 'transparent';
            row.style.borderLeftColor = 'transparent';
            button.closest('.mark-read-btn-container').remove();
            
            // Update Topbar Badge
            const badge = document.getElementById('notif-badge');
            if (badge) {
                if (data.unread_count > 0) {
                    badge.innerText = data.unread_count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        }
    })
    .catch(err => console.error('Failed to mark read:', err));
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
