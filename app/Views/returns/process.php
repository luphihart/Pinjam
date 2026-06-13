<?php
// Process Loan Return Form View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Proses Pengembalian Barang</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Pilih transaksi peminjaman aktif dan lakukan pengecekan kondisi fisik barang yang dikembalikan.</p>
    </div>
</div>

<div class="card" style="max-width: 850px; margin-bottom: 1.5rem;">
    <div class="card-body" style="padding: 1.25rem 1.5rem;">
        <!-- Loan Selection Dropdown -->
        <div class="form-group" style="margin-bottom:0; max-width: 400px;">
            <label for="select_loan_id" style="font-weight:600;">PILIH TRANSAKSI PEMINJAMAN AKTIF</label>
            <select id="select_loan_id" class="form-control" onchange="redirectLoanSelect(this.value)">
                <option value="">-- Pilih Kode Transaksi --</option>
                <?php foreach ($activeLoans as $al): ?>
                    <option value="<?php echo $al['id']; ?>" <?php echo $loanId === (int)$al['id'] ? 'selected' : ''; ?>>
                        <?php echo AppConfig::escape($al['loan_code']); ?> - <?php echo AppConfig::escape($al['borrower_name']); ?> (<?php echo $al['item_count']; ?> barang)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<?php if ($selectedLoan): ?>
    <!-- FORM FOR PROCESSING RETURN -->
    <div class="card" style="max-width: 850px;">
        <div class="card-header">
            <span>Transaksi: <?php echo AppConfig::escape($selectedLoan['loan_code']); ?></span>
        </div>
        <div class="card-body">
            <form action="<?php echo BASE_URL; ?>/pengembalian/proses" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="loan_id" value="<?php echo $selectedLoan['id']; ?>">
                
                <!-- Loan details info panel -->
                <div style="background:#f9fafb; border:1px solid var(--border-color); padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:1rem; font-size:0.85rem;">
                    <div>
                        <span style="color:var(--text-muted); display:block;">Peminjam:</span>
                        <strong><?php echo AppConfig::escape($selectedLoan['borrower_name']); ?></strong> (<?php echo AppConfig::escape($selectedLoan['borrower_role']); ?>)
                    </div>
                    <div>
                        <span style="color:var(--text-muted); display:block;">Waktu Peminjaman:</span>
                        <strong><?php echo date('d M Y', strtotime($selectedLoan['loan_date'])); ?> s.d. <?php echo date('d M Y', strtotime($selectedLoan['return_date'])); ?></strong>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <span style="color:var(--text-muted); display:block;">Tujuan:</span>
                        <span><?php echo AppConfig::escape($selectedLoan['purpose']); ?></span>
                    </div>
                </div>

                <!-- Checked items conditions table -->
                <h3 style="font-size:1rem; font-weight:600; margin-bottom:0.75rem; color:#111827;">Pemeriksaan Kondisi Fisik Barang</h3>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:40%;">Barang</th>
                                <th style="width:15%;">Jumlah Pinjam</th>
                                <th style="width:25%;">Kondisi Kembali *</th>
                                <th style="width:20%;">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loanItems as $item): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600;"><?php echo AppConfig::escape($item['item_name']); ?></div>
                                        <div style="font-size:0.75rem; color:var(--text-muted);"><?php echo AppConfig::escape($item['item_code']); ?></div>
                                        
                                        <!-- Hidden inputs to send quantities -->
                                        <input type="hidden" name="quantity[<?php echo $item['item_id']; ?>]" value="<?php echo $item['quantity']; ?>">
                                    </td>
                                    <td>
                                        <strong><?php echo $item['quantity']; ?> Unit</strong>
                                    </td>
                                    <td>
                                        <select name="condition[<?php echo $item['item_id']; ?>]" class="form-control" style="font-size:0.85rem;" required>
                                            <option value="Baik">Baik (Sempurna)</option>
                                            <option value="Rusak Ringan">Rusak Ringan</option>
                                            <option value="Rusak Berat">Rusak Berat</option>
                                            <option value="Hilang">Hilang (Hilang/Tidak Kembali)</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="notes[<?php echo $item['item_id']; ?>]" class="form-control" style="font-size:0.85rem;" placeholder="Catatan kondisi...">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top: 1.5rem; border-top: 1px solid var(--border-color); padding-top:1rem;">
                    <a href="<?php echo BASE_URL; ?>/pengembalian" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-square-check"></i> Selesaikan Pengembalian</button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- EMPTY STATE IF NO TRANSACTION SELECTED -->
    <div class="card" style="max-width: 850px;">
        <div class="card-body">
            <div class="empty-state">
                <div class="empty-state-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                <h3 class="empty-state-title">Pilih Transaksi Terlebih Dahulu</h3>
                <p class="empty-state-text">Silakan pilih kode transaksi peminjaman aktif pada dropdown di atas untuk memulai pengecekan barang.</p>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
function redirectLoanSelect(loanId) {
    if (loanId) {
        window.location.href = `${window.baseUrl}/pengembalian/proses?loan_id=${loanId}`;
    } else {
        window.location.href = `${window.baseUrl}/pengembalian/proses`;
    }
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
