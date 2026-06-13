<?php
// Borrower loan request form
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();

// Check if item_id was passed via query string (from catalog "Pinjam" click)
$preselectedItemId = (int) ($_GET['item_id'] ?? 0);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Form Pengajuan Peminjaman</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Isi form pengajuan peminjaman barang inventaris sekolah secara detail.</p>
    </div>
</div>

<div class="card" style="max-width: 850px;">
    <div class="card-body">
        <form action="<?php echo BASE_URL; ?>/peminjaman-saya/tambah" method="POST" id="loan-request-form">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Nomor Peminjaman</label>
                    <input type="text" class="form-control" value="REQ-<?php echo date('Ymd'); ?>-XXXX (Otomatis)" style="background:#f3f4f6; cursor:not-allowed;" readonly>
                </div>
                <div class="form-group">
                    <label>Nama Peminjam</label>
                    <input type="text" class="form-control" value="<?php echo AppConfig::escape($_SESSION['user_name']); ?>" style="background:#f3f4f6; cursor:not-allowed;" readonly>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="loan_date">Tanggal Mulai Pinjam *</label>
                    <input type="date" id="loan_date" name="loan_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="return_date">Tanggal Batas Pengembalian *</label>
                    <input type="date" id="return_date" name="return_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="purpose">Tujuan Penggunaan Barang *</label>
                <textarea id="purpose" name="purpose" class="form-control" rows="2" placeholder="Contoh: Praktikum Fisika Kelas XI di Laboratorium IPA" required></textarea>
            </div>

            <!-- DYNAMIC ITEMS TABLE -->
            <div style="margin-top: 1.5rem; margin-bottom: 1rem; border-top: 1px solid var(--border-color); padding-top: 1.5rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
                    <h3 style="font-size: 1rem; font-weight: 600; color: #111827;">Daftar Barang yang Diajukan</h3>
                    <button type="button" class="btn btn-secondary btn-xs" id="add-item-row-btn"><i class="fa-solid fa-plus"></i> Tambah Item Barang</button>
                </div>
                
                <div class="table-responsive">
                    <table class="table" id="items-table" style="min-width: 500px;">
                        <thead>
                            <tr>
                                <th style="width: 55%;">Pilih Barang *</th>
                                <th style="width: 30%;">Jumlah Pinjam *</th>
                                <th style="text-align: right; width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="items-tbody">
                            <!-- Rows added dynamically via JS -->
                        </tbody>
                    </table>
                </div>
                <div style="margin-top: 0.5rem; font-size: 0.8rem; color: var(--text-muted);" id="limit-warning-msg">
                    <i class="fa-solid fa-circle-info"></i> Maksimal meminjam <strong>5 item</strong> secara bersamaan dalam transaksi aktif Anda.
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top: 1.5rem; border-top: 1px solid var(--border-color); padding-top:1rem;">
                <a href="<?php echo BASE_URL; ?>/peminjaman-saya" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('items-tbody');
    const addRowBtn = document.getElementById('add-item-row-btn');
    const form = document.getElementById('loan-request-form');

    // List of active items with positive stock for selection
    const itemsData = [
        <?php foreach ($items as $item): ?>
            <?php if ($item['available_qty'] > 0): ?>
            {
                id: <?php echo $item['id']; ?>,
                code: '<?php echo AppConfig::escape($item['item_code']); ?>',
                name: '<?php echo AppConfig::escape($item['item_name']); ?>',
                avail: <?php echo $item['available_qty']; ?>
            },
            <?php endif; ?>
        <?php endforeach; ?>
    ];

    // Counter for rows
    let rowCounter = 0;

    // Add first row
    addItemRow(<?php echo $preselectedItemId; ?>);

    addRowBtn.addEventListener('click', () => {
        addItemRow(0);
    });

    function addItemRow(preselectedId = 0) {
        rowCounter++;
        const rowId = `row-${rowCounter}`;

        const tr = document.createElement('tr');
        tr.id = rowId;

        // Build dropdown options
        let optionsHtml = '<option value="">-- Pilih Barang --</option>';
        itemsData.forEach(item => {
            const selected = item.id === preselectedId ? 'selected' : '';
            optionsHtml += `<option value="${item.id}" ${selected} data-avail="${item.avail}">${item.code} - ${item.name} (Tersedia: ${item.avail})</option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="item_id[]" class="form-control item-select" required style="font-size:0.85rem;">
                    ${optionsHtml}
                </select>
                <div class="stock-feedback" style="font-size: 0.75rem; margin-top:0.25rem; font-weight:600;"></div>
            </td>
            <td>
                <input type="number" name="quantity[]" class="form-control qty-input" min="1" value="1" required disabled>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <button type="button" class="btn btn-danger btn-xs remove-row-btn"><i class="fa-solid fa-trash"></i></button>
            </td>
        `;

        tbody.appendChild(tr);

        // Setup event listeners for the new row
        const select = tr.querySelector('.item-select');
        const qtyInput = tr.querySelector('.qty-input');
        const removeBtn = tr.querySelector('.remove-row-btn');
        const feedback = tr.querySelector('.stock-feedback');

        if (preselectedId > 0) {
            qtyInput.removeAttribute('disabled');
            const opt = select.querySelector(`option[value="${preselectedId}"]`);
            if (opt) {
                const avail = opt.getAttribute('data-avail');
                feedback.innerText = `Stok aman. Maksimal pinjam ${avail} unit.`;
                feedback.style.color = 'var(--success)';
                qtyInput.max = avail;
            }
        }

        select.addEventListener('change', () => {
            const val = select.value;
            if (val === '') {
                qtyInput.value = 1;
                qtyInput.setAttribute('disabled', 'true');
                qtyInput.removeAttribute('max');
                feedback.innerText = '';
            } else {
                qtyInput.removeAttribute('disabled');
                const selectedOption = select.options[select.selectedIndex];
                const avail = parseInt(selectedOption.getAttribute('data-avail'));
                qtyInput.max = avail;
                qtyInput.value = 1; // reset to 1
                feedback.innerText = `Stok aman. Maksimal pinjam ${avail} unit.`;
                feedback.style.color = 'var(--success)';
            }
            validateTotalItems();
        });

        qtyInput.addEventListener('input', () => {
            const max = parseInt(qtyInput.max);
            const val = parseInt(qtyInput.value);

            if (val > max) {
                feedback.innerText = `Peringatan: Stok tidak mencukupi! Hanya tersedia ${max} unit.`;
                feedback.style.color = 'var(--danger)';
                qtyInput.style.borderColor = 'var(--danger)';
            } else if (val < 1 || isNaN(val)) {
                feedback.innerText = 'Jumlah tidak valid.';
                feedback.style.color = 'var(--danger)';
            } else {
                feedback.innerText = `Stok aman. Maksimal pinjam ${max} unit.`;
                feedback.style.color = 'var(--success)';
                qtyInput.style.borderColor = 'var(--border-color)';
            }
            validateTotalItems();
        });

        removeBtn.addEventListener('click', () => {
            // Check if there is only 1 row left, don't remove it
            if (tbody.querySelectorAll('tr').length > 1) {
                tr.remove();
                validateTotalItems();
            } else {
                window.showToast('Gagal', 'Anda harus menyertakan minimal 1 barang dalam pengajuan.', 'warning');
            }
        });
    }

    // Validation logic for 5 items limit across selections
    function validateTotalItems() {
        let totalQty = 0;
        const qtyInputs = tbody.querySelectorAll('.qty-input');

        qtyInputs.forEach(input => {
            if (!input.disabled && input.value !== '') {
                totalQty += parseInt(input.value) || 0;
            }
        });

        const warningMsg = document.getElementById('limit-warning-msg');
        if (totalQty > 5) {
            warningMsg.innerHTML = `<span style="color:var(--danger); font-weight:700;"><i class="fa-solid fa-triangle-exclamation"></i> Total pengajuan Anda adalah ${totalQty} barang! Melebihi batas maksimal 5 item.</span>`;
            return false;
        } else {
            warningMsg.innerHTML = `<i class="fa-solid fa-circle-info"></i> Maksimal meminjam <strong>5 item</strong> secara bersamaan dalam transaksi aktif Anda. Total saat ini: <strong>${totalQty} item</strong>.`;
            return true;
        }
    }

    form.addEventListener('submit', (e) => {
        // Double check validation on submit
        let totalQty = 0;
        let hasError = false;

        const rows = tbody.querySelectorAll('tr');
        
        rows.forEach(row => {
            const select = row.querySelector('.item-select');
            const qtyInput = row.querySelector('.qty-input');
            
            if (select.value === '') {
                window.showToast('Gagal', 'Harap pilih barang pada baris yang tersedia.', 'danger');
                hasError = true;
                return;
            }

            const val = parseInt(qtyInput.value) || 0;
            const max = parseInt(qtyInput.max) || 0;

            if (val > max) {
                window.showToast('Stok Tidak Cukup', 'Ada barang dengan jumlah pinjam melebihi stok yang tersedia.', 'danger');
                hasError = true;
            }
            if (val < 1) {
                window.showToast('Jumlah Tidak Valid', 'Jumlah barang minimal adalah 1.', 'danger');
                hasError = true;
            }

            totalQty += val;
        });

        if (totalQty > 5) {
            window.showToast('Batas Terlampaui', 'Total barang yang dipinjam tidak boleh melebihi 5 unit.', 'danger');
            hasError = true;
        }

        if (hasError) {
            e.preventDefault();
        }
    });
});
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
