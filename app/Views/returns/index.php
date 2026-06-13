<?php
// Returns list view
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$returnModel = new \App\Models\ReturnModel();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Riwayat Pengembalian Barang</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Pantau data pengembalian, pengecekan kondisi fisik barang, dan petugas yang memproses.</p>
    </div>
    <div>
        <a href="<?php echo BASE_URL; ?>/pengembalian/proses" class="btn btn-primary"><i class="fa-solid fa-rotate-left"></i> Proses Pengembalian</a>
    </div>
</div>

<!-- DATATABLE CARD -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Pengembalian</th>
                        <th>Kode Pinjam</th>
                        <th>Peminjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Petugas Penerima</th>
                        <th>Item Kondisi</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($returns)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                <i class="fa-solid fa-rotate-left fa-3x" style="display:block; margin-bottom: 1rem; color:#d1d5db;"></i>
                                Belum ada riwayat pengembalian barang dicatat.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($returns as $ret): 
                            $items = $returnModel->getItems($ret['id']);
                            $itemsJson = json_encode($items);
                        ?>
                            <tr>
                                <td><strong><?php echo AppConfig::escape($ret['return_code']); ?></strong></td>
                                <td><code><?php echo AppConfig::escape($ret['loan_code']); ?></code></td>
                                <td><?php echo AppConfig::escape($ret['borrower_name']); ?></td>
                                <td><?php echo date('d M Y, H:i', strtotime($ret['return_date'])); ?></td>
                                <td>
                                    <strong><?php echo AppConfig::escape($ret['officer_name']); ?></strong>
                                </td>
                                <td>
                                    <ul style="list-style:none; padding:0; font-size:0.8rem;">
                                        <?php foreach ($items as $item): 
                                            $condBadge = 'badge-success';
                                            if ($item['condition_status'] === 'Rusak Ringan') $condBadge = 'badge-warning';
                                            elseif ($item['condition_status'] === 'Rusak Berat' || $item['condition_status'] === 'Hilang') $condBadge = 'badge-danger';
                                        ?>
                                            <li style="margin-bottom:0.15rem;">
                                                - <?php echo AppConfig::escape($item['item_name']); ?> 
                                                (<span class="badge <?php echo $condBadge; ?>" style="font-size:0.6rem; padding:0.1rem 0.25rem;"><?php echo $item['condition_status']; ?></span>)
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td style="text-align: right;">
                                    <button class="btn btn-secondary btn-xs" onclick="openReturnDetailModal('<?php echo $ret['return_code']; ?>', '<?php echo $ret['loan_code']; ?>', '<?php echo $ret['borrower_name']; ?>', '<?php echo date('d M Y, H:i', strtotime($ret['return_date'])); ?>', '<?php echo $ret['officer_name']; ?>', <?php echo htmlspecialchars($itemsJson); ?>)">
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

<!-- RETURN DETAIL MODAL -->
<div class="modal" id="return-detail-modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3 class="modal-title">Detail Pengembalian: <span id="rd_return_code">-</span></h3>
            <button class="modal-close" onclick="window.closeModal('return-detail-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <table style="width:100%; font-size:0.85rem; margin-bottom:1rem; border-collapse:collapse;">
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted); width:35%;">Kode Peminjaman:</td>
                    <td style="padding: 0.4rem 0;" id="rd_loan_code">-</td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Peminjam:</td>
                    <td style="padding: 0.4rem 0;" id="rd_borrower">-</td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Tanggal Kembali:</td>
                    <td style="padding: 0.4rem 0;" id="rd_return_date">-</td>
                </tr>
                <tr style="border-bottom: 1px solid #f3f4f6;">
                    <td style="padding: 0.4rem 0; font-weight:600; color:var(--text-muted);">Petugas Penerima:</td>
                    <td style="padding: 0.4rem 0;" id="rd_officer">-</td>
                </tr>
            </table>

            <div style="border-top: 1px solid var(--border-color); padding-top:0.75rem;">
                <label style="font-weight:600; font-size:0.8rem; color:var(--text-muted); display:block; margin-bottom:0.5rem;">KONDISI BARANG SAAT DIKEMBALIKAN</label>
                <ul id="rd_items_list" style="list-style:none; padding:0; font-size:0.85rem; display:flex; flex-direction:column; gap:0.4rem;">
                    <!-- Return items list -->
                </ul>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="window.closeModal('return-detail-modal')">Tutup</button>
        </div>
    </div>
</div>

<script>
function openReturnDetailModal(retCode, loanCode, borrower, date, officer, items) {
    document.getElementById('rd_return_code').innerText = retCode;
    document.getElementById('rd_loan_code').innerText = loanCode;
    document.getElementById('rd_borrower').innerText = borrower;
    document.getElementById('rd_return_date').innerText = date;
    document.getElementById('rd_officer').innerText = officer;

    const list = document.getElementById('rd_items_list');
    list.innerHTML = '';

    items.forEach(item => {
        const li = document.createElement('li');
        li.style.borderBottom = '1px solid #f3f4f6';
        li.style.paddingBottom = '0.5rem';
        
        let badgeClass = 'badge-success';
        if (item.condition_status === 'Rusak Ringan') badgeClass = 'badge-warning';
        else if (item.condition_status === 'Rusak Berat' || item.condition_status === 'Hilang') badgeClass = 'badge-danger';

        li.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <span>${item.item_code} - <strong>${item.item_name}</strong></span>
                <span>
                    <strong style="margin-right:0.5rem;">${item.quantity} Unit</strong>
                    <span class="badge ${badgeClass}">${item.condition_status}</span>
                </span>
            </div>
            ${item.notes ? `<div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.15rem; font-style:italic;">Catatan: ${item.notes}</div>` : ''}
        `;
        list.appendChild(li);
    });

    window.openModal('return-detail-modal');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
