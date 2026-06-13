<?php
// Admin approvals and loan management list view
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();
$loanModel = new \App\Models\Loan();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Persetujuan & Riwayat Peminjaman</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Tinjau, setujui, atau tolak pengajuan peminjaman barang inventaris sekolah.</p>
    </div>
</div>

<!-- TABS FILTER -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-body" style="padding: 1rem 1.5rem;">
        <form action="<?php echo BASE_URL; ?>/peminjaman" method="GET" style="display:flex; gap:0.5rem; align-items:center;">
            <label style="font-size: 0.85rem; font-weight: 600; color:var(--text-muted); margin-right:0.5rem;">Filter Status:</label>
            <select name="status" class="form-control" style="width:200px; display:inline-block;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="Menunggu Persetujuan" <?php echo $filters['status'] === 'Menunggu Persetujuan' ? 'selected' : ''; ?>>Menunggu Persetujuan</option>
                <option value="Dipinjam" <?php echo $filters['status'] === 'Dipinjam' ? 'selected' : ''; ?>>Sedang Dipinjam</option>
                <option value="Selesai" <?php echo $filters['status'] === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                <option value="Ditolak" <?php echo $filters['status'] === 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
            </select>
        </form>
    </div>
</div>

<!-- DATATABLE CARD -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Peminjaman</th>
                        <th>Nama Peminjam</th>
                        <th>Tanggal Pinjam</th>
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
                                <i class="fa-solid fa-clipboard-check fa-3x" style="display:block; margin-bottom: 1rem; color:#d1d5db;"></i>
                                Tidak ada pengajuan peminjaman ditemukan
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($loans as $loan): 
                            $items = $loanModel->getItems($loan['id']);
                            $itemsJson = json_encode($items);
                        ?>
                            <tr>
                                <td><strong><?php echo AppConfig::escape($loan['loan_code']); ?></strong></td>
                                <td>
                                    <div style="font-weight:600;"><?php echo AppConfig::escape($loan['borrower_name']); ?></div>
                                    <div style="font-size:0.75rem; color:var(--text-muted);">(<?php echo AppConfig::escape($loan['borrower_username']); ?>)</div>
                                </td>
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
                                    <?php if ($loan['status'] === 'Menunggu Persetujuan'): ?>
                                        <button class="btn btn-primary btn-xs" onclick="openApprovalModal(<?php echo $loan['id']; ?>, '<?php echo $loan['loan_code']; ?>', '<?php echo AppConfig::escape($loan['borrower_name']); ?>', '<?php echo AppConfig::escape($loan['purpose']); ?>', '<?php echo date('d M Y', strtotime($loan['loan_date'])); ?>', '<?php echo date('d M Y', strtotime($loan['return_date'])); ?>', <?php echo htmlspecialchars($itemsJson); ?>)">
                                            <i class="fa-solid fa-clipboard-question"></i> Proses
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-xs" onclick="openDetailModal(<?php echo $loan['id']; ?>, '<?php echo $loan['loan_code']; ?>', '<?php echo AppConfig::escape($loan['borrower_name']); ?>', '<?php echo AppConfig::escape($loan['purpose']); ?>', '<?php echo $loan['status']; ?>', '<?php echo AppConfig::escape($loan['admin_notes'] ?? ''); ?>', '<?php echo $loan['actual_return_date'] ? date('d M Y', strtotime($loan['actual_return_date'])) : '-'; ?>', <?php echo htmlspecialchars($itemsJson); ?>)">
                                            <i class="fa-solid fa-eye"></i> Detail
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 1. APPROVAL / REJECTION DIALOG MODAL -->
<div class="modal" id="approval-modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3 class="modal-title">Proses Pengajuan: <span id="ap_loan_code">-</span></h3>
            <button class="modal-close" onclick="window.closeModal('approval-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <table style="width:100%; font-size:0.85rem; margin-bottom:1rem; border-collapse:collapse;">
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted); width:35%;">Peminjam:</td>
                    <td style="padding: 0.4rem 0;" id="ap_borrower">-</td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Waktu Pinjam:</td>
                    <td style="padding: 0.4rem 0;"><span id="ap_start_date">-</span> s.d. <span id="ap_end_date">-</span></td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Tujuan:</td>
                    <td style="padding: 0.4rem 0;" id="ap_purpose">-</td>
                </tr>
            </table>

            <div style="margin-bottom:1rem; border-top:1px solid var(--border-color); padding-top:0.75rem;">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block; margin-bottom:0.5rem;">DAFTAR BARANG YANG DIMINTA</label>
                <ul id="ap_items_list" style="list-style:none; padding:0; font-size:0.85rem; display:flex; flex-direction:column; gap:0.4rem;">
                    <!-- Items list -->
                </ul>
            </div>

            <!-- Notes -->
            <div style="border-top:1px solid var(--border-color); padding-top:0.75rem; margin-bottom:0.5rem;">
                <label for="ap_notes" style="font-weight:600; font-size:0.85rem; display:block; margin-bottom:0.25rem;">Catatan / Alasan (Wajib jika menolak) *</label>
                <textarea id="ap_notes" class="form-control" rows="2" placeholder="Tulis catatan persetujuan atau alasan penolakan..."></textarea>
            </div>
        </div>
        
        <!-- Double Form for actions -->
        <div class="modal-footer" style="justify-content: space-between;">
            <button class="btn btn-secondary" onclick="window.closeModal('approval-modal')">Batal</button>
            <div style="display:flex; gap:0.5rem;">
                <!-- Rejection Form trigger -->
                <form id="reject-form" action="<?php echo BASE_URL; ?>/peminjaman/tolak" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="loan_id" id="reject_loan_id">
                    <input type="hidden" name="admin_notes" id="reject_notes">
                    <button type="submit" class="btn btn-danger" onclick="submitReject(event)"><i class="fa-solid fa-circle-xmark"></i> Tolak</button>
                </form>

                <!-- Approval Form trigger -->
                <form id="approve-form" action="<?php echo BASE_URL; ?>/peminjaman/setuju" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="loan_id" id="approve_loan_id">
                    <input type="hidden" name="admin_notes" id="approve_notes">
                    <button type="submit" class="btn btn-success" onclick="submitApprove(event)"><i class="fa-solid fa-circle-check"></i> Setujui</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- 2. DETAIL LOAN MODAL -->
<div class="modal" id="loan-detail-modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3 class="modal-title">Detail Pengajuan: <span id="dt_loan_code">-</span></h3>
            <button class="modal-close" onclick="window.closeModal('loan-detail-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <table style="width:100%; font-size:0.85rem; margin-bottom:1rem; border-collapse:collapse;">
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted); width:35%;">Peminjam:</td>
                    <td style="padding: 0.4rem 0;" id="dt_borrower">-</td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Status:</td>
                    <td style="padding: 0.4rem 0;"><span class="badge" id="dt_status">-</span></td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Tujuan:</td>
                    <td style="padding: 0.4rem 0;" id="dt_purpose">-</td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Tanggal Kembali:</td>
                    <td style="padding: 0.4rem 0;" id="dt_actual_return">-</td>
                </tr>
            </table>

            <div style="margin-bottom:1.5rem;" id="dt_notes_container">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block;">CATATAN ADMINISTRATOR</label>
                <p id="dt_notes" style="font-size:0.875rem; margin-top:0.25rem; color: var(--danger); font-style: italic; background:#fef2f2; padding:0.5rem 0.75rem; border-radius:6px; border:1px solid #fca5a5;">-</p>
            </div>

            <div style="border-top: 1px solid var(--border-color); padding-top:0.75rem;">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block; margin-bottom:0.5rem;">DAFTAR BARANG</label>
                <ul id="dt_items_list" style="list-style:none; padding:0; font-size:0.85rem; display:flex; flex-direction:column; gap:0.4rem;">
                    <!-- Items list -->
                </ul>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="window.closeModal('loan-detail-modal')">Tutup</button>
        </div>
    </div>
</div>

<script>
function openApprovalModal(id, code, borrower, purpose, startDate, endDate, items) {
    document.getElementById('ap_loan_code').innerText = code;
    document.getElementById('ap_borrower').innerText = borrower;
    document.getElementById('ap_purpose').innerText = purpose;
    document.getElementById('ap_start_date').innerText = startDate;
    document.getElementById('ap_end_date').innerText = endDate;
    document.getElementById('ap_notes').value = '';

    // Set hidden inputs
    document.getElementById('reject_loan_id').value = id;
    document.getElementById('approve_loan_id').value = id;

    // Populate items list
    const list = document.getElementById('ap_items_list');
    list.innerHTML = '';
    
    items.forEach(item => {
        const li = document.createElement('li');
        li.style.display = 'flex';
        li.style.justifyContent = 'space-between';
        li.style.alignItems = 'center';
        li.style.borderBottom = '1px solid #f3f4f6';
        li.style.paddingBottom = '0.3rem';
        
        li.innerHTML = `
            <span>${item.item_code} - <strong>${item.item_name}</strong></span>
            <span>
                <strong style="color:var(--primary-color);">${item.quantity} Unit</strong> 
                <span style="font-size:0.7rem; color:var(--text-muted);"> (Ketersediaan: ${item.available_qty} unit)</span>
            </span>
        `;
        list.appendChild(li);
    });

    window.openModal('approval-modal');
}

function submitApprove(event) {
    const notes = document.getElementById('ap_notes').value;
    document.getElementById('approve_notes').value = notes;
    // Let the form submit
}

function submitReject(event) {
    const notes = document.getElementById('ap_notes').value;
    if (notes.trim() === '') {
        event.preventDefault();
        window.showToast('Gagal', 'Catatan alasan penolakan wajib diisi.', 'danger');
        return;
    }
    document.getElementById('reject_notes').value = notes;
    // Let the form submit
}

function openDetailModal(id, code, borrower, purpose, status, adminNotes, actualReturnDate, items) {
    document.getElementById('dt_loan_code').innerText = code;
    document.getElementById('dt_borrower').innerText = borrower;
    document.getElementById('dt_purpose').innerText = purpose;
    document.getElementById('dt_actual_return').innerText = actualReturnDate;
    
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
