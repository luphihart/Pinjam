<?php
// Manage Items View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Data Barang Inventaris</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Kelola seluruh aset barang inventaris sekolah, kondisi, dan lokasi penyimpanannya.</p>
    </div>
    <div>
        <button class="btn btn-primary" onclick="window.openModal('add-item-modal')"><i class="fa-solid fa-plus"></i> Tambah Barang</button>
    </div>
</div>

<!-- FILTER CARD -->
<div class="card">
    <div class="card-body" style="padding: 1rem 1.5rem;">
        <form action="<?php echo BASE_URL; ?>/barang" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1.5; min-width: 200px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-muted);">CARI BARANG</label>
                <input type="text" name="search" class="form-control" placeholder="Cari nama, kode, merk..." value="<?php echo AppConfig::escape($filters['search']); ?>">
            </div>
            
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-muted);">KATEGORI</label>
                <select name="category_id" class="form-control">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $filters['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo AppConfig::escape($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-muted);">LOKASI SIMPAN</label>
                <select name="location_id" class="form-control">
                    <option value="">Semua Lokasi</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['id']; ?>" <?php echo $filters['location_id'] == $loc['id'] ? 'selected' : ''; ?>>
                            <?php echo AppConfig::escape($loc['location_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-muted);">KONDISI</label>
                <select name="condition_status" class="form-control">
                    <option value="">Semua Kondisi</option>
                    <option value="Baik" <?php echo $filters['condition_status'] === 'Baik' ? 'selected' : ''; ?>>Baik</option>
                    <option value="Rusak Ringan" <?php echo $filters['condition_status'] === 'Rusak Ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                    <option value="Rusak Berat" <?php echo $filters['condition_status'] === 'Rusak Berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                    <option value="Hilang" <?php echo $filters['condition_status'] === 'Hilang' ? 'selected' : ''; ?>>Hilang</option>
                </select>
            </div>

            <div style="display:flex; gap:0.5rem;">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="<?php echo BASE_URL; ?>/barang" class="btn btn-secondary"><i class="fa-solid fa-rotate"></i> Reset</a>
            </div>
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
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Kondisi</th>
                        <th>Tersedia / Total</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                <i class="fa-solid fa-box-open fa-3x" style="display:block; margin-bottom: 1rem; color:#d1d5db;"></i>
                                Tidak ada data barang ditemukan
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><span class="badge badge-info"><?php echo AppConfig::escape($item['item_code']); ?></span></td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo AppConfig::escape($item['item_name']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">
                                        Merk: <?php echo AppConfig::escape($item['brand'] ?: '-'); ?> | Model: <?php echo AppConfig::escape($item['model'] ?: '-'); ?>
                                    </div>
                                </td>
                                <td><?php echo AppConfig::escape($item['category_name']); ?></td>
                                <td><?php echo AppConfig::escape($item['location_name']); ?></td>
                                <td>
                                    <?php 
                                    $condClass = 'badge-success';
                                    if ($item['condition_status'] === 'Rusak Ringan') $condClass = 'badge-warning';
                                    elseif ($item['condition_status'] === 'Rusak Berat' || $item['condition_status'] === 'Hilang') $condClass = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $condClass; ?>"><?php echo $item['condition_status']; ?></span>
                                </td>
                                <td>
                                    <strong><?php echo $item['available_qty']; ?></strong> / <?php echo $item['total_qty']; ?> Unit
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.25rem;">
                                        <button class="btn btn-secondary btn-xs" onclick="window.openItemQuickView(<?php echo $item['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i> Detail
                                        </button>
                                        <button class="btn btn-primary btn-xs" onclick="openEditItemModal(<?php echo $item['id']; ?>)">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <button class="btn btn-danger btn-xs" onclick="confirmDelete(<?php echo $item['id']; ?>, '<?php echo AppConfig::escape($item['item_name']); ?>')">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- PAGINATION -->
<?php if ($totalPages > 1): ?>
    <ul class="pagination">
        <!-- Prev -->
        <li class="pagination-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
            <?php if ($page <= 1): ?>
                <span>&laquo;</span>
            <?php else: ?>
                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($filters['search']); ?>&category_id=<?php echo $filters['category_id']; ?>&location_id=<?php echo $filters['location_id']; ?>&condition_status=<?php echo $filters['condition_status']; ?>">&laquo;</a>
            <?php endif; ?>
        </li>
        
        <!-- Numbers -->
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="pagination-item <?php echo $page == $i ? 'active' : ''; ?>">
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($filters['search']); ?>&category_id=<?php echo $filters['category_id']; ?>&location_id=<?php echo $filters['location_id']; ?>&condition_status=<?php echo $filters['condition_status']; ?>"><?php echo $i; ?></a>
            </li>
        <?php endfor; ?>

        <!-- Next -->
        <li class="pagination-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
            <?php if ($page >= $totalPages): ?>
                <span>&raquo;</span>
            <?php else: ?>
                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($filters['search']); ?>&category_id=<?php echo $filters['category_id']; ?>&location_id=<?php echo $filters['location_id']; ?>&condition_status=<?php echo $filters['condition_status']; ?>">&raquo;</a>
            <?php endif; ?>
        </li>
    </ul>
<?php endif; ?>


<!-- 1. ADD ITEM MODAL -->
<div class="modal" id="add-item-modal">
    <div class="modal-content" style="max-width: 650px;">
        <form action="<?php echo BASE_URL; ?>/barang/tambah" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Barang Inventaris</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('add-item-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_item_name">Nama Barang *</label>
                        <input type="text" id="add_item_name" name="item_name" class="form-control" placeholder="Contoh: Canon EOS 1500D" required>
                    </div>
                    <div class="form-group">
                        <label for="add_category_id">Kategori *</label>
                        <select id="add_category_id" name="category_id" class="form-control" required>
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo AppConfig::escape($cat['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_brand">Merk / Manufacturer</label>
                        <input type="text" id="add_brand" name="brand" class="form-control" placeholder="Contoh: Canon">
                    </div>
                    <div class="form-group">
                        <label for="add_model">Tipe / Model</label>
                        <input type="text" id="add_model" name="model" class="form-control" placeholder="Contoh: EOS 1500D Kit">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_serial_number">Nomor Seri</label>
                        <input type="text" id="add_serial_number" name="serial_number" class="form-control" placeholder="Contoh: SN-88910">
                    </div>
                    <div class="form-group">
                        <label for="add_location_id">Lokasi Penyimpanan *</label>
                        <select id="add_location_id" name="location_id" class="form-control" required>
                            <option value="">Pilih Lokasi</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?php echo $loc['id']; ?>"><?php echo AppConfig::escape($loc['location_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_total_qty">Jumlah Total *</label>
                        <input type="number" id="add_total_qty" name="total_qty" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="form-group">
                        <label for="add_condition_status">Kondisi Awal</label>
                        <select id="add_condition_status" name="condition_status" class="form-control">
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                            <option value="Hilang">Hilang</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="add_description">Deskripsi Barang</label>
                    <textarea id="add_description" name="description" class="form-control" rows="3" placeholder="Tuliskan keterangan detail barang, aksesoris bawaan, dll."></textarea>
                </div>

                <div class="form-group">
                    <label for="add_image">Foto Barang (JPG/PNG, Maks. 2MB)</label>
                    <input type="file" id="add_image" name="image" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('add-item-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Barang</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT ITEM MODAL -->
<div class="modal" id="edit-item-modal">
    <div class="modal-content" style="max-width: 650px;">
        <form action="<?php echo BASE_URL; ?>/barang/edit" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="edit_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Edit Barang Inventaris</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('edit-item-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group" style="background: var(--primary-light); padding:0.5rem 1rem; border-radius:6px; display:flex; justify-content:space-between; align-items:center;">
                    <span>Kode Barang: <strong id="edit_code_label">-</strong></span>
                    <span>Tersedia: <strong id="edit_avail_label">-</strong></span>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_item_name">Nama Barang *</label>
                        <input type="text" id="edit_item_name" name="item_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_category_id">Kategori *</label>
                        <select id="edit_category_id" name="category_id" class="form-control" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo AppConfig::escape($cat['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_brand">Merk / Manufacturer</label>
                        <input type="text" id="edit_brand" name="brand" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_model">Tipe / Model</label>
                        <input type="text" id="edit_model" name="model" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_serial_number">Nomor Seri</label>
                        <input type="text" id="edit_serial_number" name="serial_number" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_location_id">Lokasi Penyimpanan *</label>
                        <select id="edit_location_id" name="location_id" class="form-control" required>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?php echo $loc['id']; ?>"><?php echo AppConfig::escape($loc['location_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_total_qty">Jumlah Total *</label>
                        <input type="number" id="edit_total_qty" name="total_qty" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_condition_status">Kondisi</label>
                        <select id="edit_condition_status" name="condition_status" class="form-control">
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                            <option value="Hilang">Hilang</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_description">Deskripsi Barang</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label for="edit_image">Foto Barang baru (Kosongkan jika tidak diubah)</label>
                    <input type="file" id="edit_image" name="image" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('edit-item-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. CONFIRM DELETE MODAL -->
<div class="modal" id="delete-item-modal">
    <div class="modal-content" style="max-width: 400px;">
        <form action="<?php echo BASE_URL; ?>/barang/hapus" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="delete_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Hapus Barang</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('delete-item-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus barang <strong id="delete_item_name_label">-</strong> dari sistem?</p>
                <p style="color:var(--danger); font-size:0.75rem; margin-top:0.5rem;"><i class="fa-solid fa-circle-exclamation"></i> Penghapusan ini tidak akan menghapus data riwayat transaksi lama (soft delete).</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('delete-item-modal')">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit and Delete script handlers -->
<script>
function openEditItemModal(itemId) {
    fetch(`${window.baseUrl}/barang/detail?id=${itemId}`)
        .then(response => response.json())
        .then(res => {
            if (res.status === 'success') {
                const item = res.data;
                document.getElementById('edit_id').value = item.id;
                document.getElementById('edit_code_label').innerText = item.item_code;
                document.getElementById('edit_avail_label').innerText = `${item.available_qty} Unit`;
                document.getElementById('edit_item_name').value = item.item_name;
                document.getElementById('edit_category_id').value = item.category_id;
                document.getElementById('edit_brand').value = item.brand || '';
                document.getElementById('edit_model').value = item.model || '';
                document.getElementById('edit_serial_number').value = item.serial_number || '';
                document.getElementById('edit_location_id').value = item.location_id;
                document.getElementById('edit_total_qty').value = item.total_qty;
                document.getElementById('edit_condition_status').value = item.condition_status;
                document.getElementById('edit_description').value = item.description || '';
                
                window.openModal('edit-item-modal');
            } else {
                window.showToast('Gagal', 'Gagal mengambil data detail barang.', 'danger');
            }
        })
        .catch(err => {
            console.error('Error fetching edit detail:', err);
            window.showToast('Gagal', 'Terjadi kesalahan sistem saat memproses permintaan.', 'danger');
        });
}

function confirmDelete(id, name) {
    document.getElementById('delete_id').value = id;
    document.getElementById('delete_item_name_label').innerText = name;
    window.openModal('delete-item-modal');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
