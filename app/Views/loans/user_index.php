<?php
// Borrower Personal Loan History List View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$loanModel = new \App\Models\Loan();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Riwayat Peminjaman Saya</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Pantau status persetujuan, batas waktu, dan riwayat pengembalian barang Anda.</p>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>/peminjaman-saya/tambah" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Ajukan Peminjaman Baru</a>
    </div>
</div>

<!-- DATA TABLE CARD -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Pengajuan</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Mulai Pinjam</th>
                        <th>Batas Kembali</th>
                        <th>Item Barang</th>
                        <th>Status</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($loans)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                <i class="fa-solid fa-clipboard-list fa-3x" style="display:block; margin-bottom: 1rem; color:#d1d5db;"></i>
                                Anda belum memiliki riwayat pengajuan peminjaman.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($loans as $loan): 
                            $items = $loanModel->getItems($loan['id']);
                            $itemsJson = json_encode($items);
                        ?>
                            <tr>
                                <td><strong><?php echo AppConfig::escape($loan['loan_code']); ?></strong></td>
                                <td><?php echo date('d M Y', strtotime($loan['request_date'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($loan['loan_date'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($loan['return_date'])); ?></td>
                                <td>
                                    <ul style="list-style:none; padding:0; font-size:0.8rem;">
                                        <?php foreach ($items as $item): ?>
                                            <li>- <?php echo AppConfig::escape($item['item_name']); ?> (<?php echo $item['quantity']; ?> Unit)</li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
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
                                <td style="text-align: right;">
                                    <button class="btn btn-secondary btn-xs" onclick="openDetailModal(<?php echo $loan['id']; ?>, '<?php echo $loan['loan_code']; ?>', '<?php echo AppConfig::escape($loan['purpose']); ?>', '<?php echo $loan['status']; ?>', '<?php echo AppConfig::escape($loan['admin_notes'] ?? ''); ?>', '<?php echo $loan['actual_return_date'] ? date('d M Y', strtotime($loan['actual_return_date'])) : '-'; ?>', <?php echo htmlspecialchars($itemsJson); ?>)">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- DETAIL LOAN MODAL -->
<div class="modal" id="loan-detail-modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3 class="modal-title">Detail Pengajuan: <span id="dt_loan_code">-</span></h3>
            <button class="modal-close" onclick="window.closeModal('loan-detail-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div style="margin-bottom: 1rem;">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block;">STATUS</label>
                <span class="badge" id="dt_status">-</span>
            </div>
            
            <div style="margin-bottom: 1rem;">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block;">TUJUAN PEMINJAMAN</label>
                <p id="dt_purpose" style="font-size:0.875rem; margin-top:0.25rem;">-</p>
            </div>

            <div style="margin-bottom: 1rem;" id="dt_notes_container">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block;">CATATAN ADMINISTRATOR</label>
                <p id="dt_notes" style="font-size:0.875rem; margin-top:0.25rem; color: var(--danger); font-style: italic;">-</p>
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block;">TANGGAL DIKEMBALIKAN</label>
                <p id="dt_return_date" style="font-size:0.875rem; margin-top:0.25rem;">-</p>
            </div>

            <div style="border-top: 1px solid var(--border-color); padding-top:1rem;">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block; margin-bottom:0.5rem;">DAFTAR BARANG</label>
                <ul id="dt_items_list" style="list-style:none; padding:0; font-size:0.875rem; display:flex; flex-direction:column; gap:0.4rem;">
                    <!-- Items appended via JS -->
                </ul>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="window.closeModal('loan-detail-modal')">Tutup</button>
        </div>
    </div>
</div>

<script>
function openDetailModal(id, code, purpose, status, adminNotes, actualReturnDate, items) {
    document.getElementById('dt_loan_code').innerText = code;
    document.getElementById('dt_purpose').innerText = purpose;
    document.getElementById('dt_return_date').innerText = actualReturnDate;
    
    // Status badge style
    const statusEl = document.getElementById('dt_status');
    statusEl.innerText = status;
    statusEl.className = 'badge';
    if (status === 'Dipinjam') statusEl.classList.add('badge-info');
    else if (status === 'Disetujui' || status === 'Selesai') statusEl.classList.add('badge-success');
    else if (status === 'Ditolak') statusEl.classList.add('badge-danger');
    else statusEl.classList.add('badge-warning');

    // Admin notes display
    const notesContainer = document.getElementById('dt_notes_container');
    if (adminNotes && adminNotes.trim() !== '') {
        document.getElementById('dt_notes').innerText = adminNotes;
        notesContainer.style.display = 'block';
    } else {
        notesContainer.style.display = 'none';
    }

    // Populate items list
    const list = document.getElementById('dt_items_list');
    list.innerHTML = '';
    
    items.forEach(item => {
        const li = document.createElement('li');
        li.style.display = 'flex';
        li.style.justifyContent = 'space-between';
        li.style.borderBottom = '1px solid #f3f4f6';
        li.style.paddingBottom = '0.25rem';
        
        li.innerHTML = `
            <span>${item.item_code} - <strong>${item.item_name}</strong></span>
            <span style="font-weight:700;">${item.quantity} Unit</span>
        `;
        list.appendChild(li);
    });

    window.openModal('loan-detail-modal');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
