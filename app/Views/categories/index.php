<?php
// Manage Categories View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kategori Barang</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Kelola pengelompokan jenis barang inventaris sekolah dan format kode barangnya.</p>
    </div>
    <div>
        <button class="btn btn-primary" onclick="window.openModal('add-category-modal')"><i class="fa-solid fa-plus"></i> Tambah Kategori</button>
    </div>
</div>

<!-- DATATABLE CARD -->
<div class="card" style="max-width: 800px;">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Kategori</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 2rem; color: var(--text-muted);">Belum ada data kategori</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><span class="badge badge-info" style="font-size:0.8rem;"><?php echo AppConfig::escape($cat['category_code']); ?></span></td>
                                <td><strong><?php echo AppConfig::escape($cat['category_name']); ?></strong></td>
                                <td><?php echo AppConfig::escape($cat['description'] ?: '-'); ?></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.25rem;">
                                        <button class="btn btn-primary btn-xs" onclick="openEditCatModal(<?php echo $cat['id']; ?>, '<?php echo AppConfig::escape($cat['category_name']); ?>', '<?php echo AppConfig::escape($cat['category_code']); ?>', '<?php echo AppConfig::escape($cat['description']); ?>')">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <button class="btn btn-danger btn-xs" onclick="confirmDeleteCat(<?php echo $cat['id']; ?>, '<?php echo AppConfig::escape($cat['category_name']); ?>')">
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

<!-- 1. ADD CATEGORY MODAL -->
<div class="modal" id="add-category-modal">
    <div class="modal-content" style="max-width: 450px;">
        <form action="<?php echo BASE_URL; ?>/kategori/tambah" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Kategori</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('add-category-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="add_cat_name">Nama Kategori *</label>
                    <input type="text" id="add_cat_name" name="category_name" class="form-control" placeholder="Contoh: Kamera Mirrorless" required>
                </div>
                <div class="form-group">
                    <label for="add_cat_code">Kode Inisial (Maks. 5 Huruf) *</label>
                    <input type="text" id="add_cat_code" name="category_code" class="form-control" placeholder="Contoh: CAM" maxlength="5" style="text-transform: uppercase;" required>
                    <p style="font-size:0.75rem; color:var(--text-muted); margin-top:0.25rem;">Kode ini digunakan sebagai awalan penomoran otomatis barang (misal: CAM-001).</p>
                </div>
                <div class="form-group">
                    <label for="add_cat_desc">Deskripsi</label>
                    <textarea id="add_cat_desc" name="description" class="form-control" rows="3" placeholder="Deskripsi singkat mengenai jenis barang ini."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('add-category-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT CATEGORY MODAL -->
<div class="modal" id="edit-category-modal">
    <div class="modal-content" style="max-width: 450px;">
        <form action="<?php echo BASE_URL; ?>/kategori/edit" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="edit_cat_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Edit Kategori</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('edit-category-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_cat_name">Nama Kategori *</label>
                    <input type="text" id="edit_cat_name" name="category_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_cat_code">Kode Inisial (Maks. 5 Huruf) *</label>
                    <input type="text" id="edit_cat_code" name="category_code" class="form-control" maxlength="5" style="text-transform: uppercase;" required>
                </div>
                <div class="form-group">
                    <label for="edit_cat_desc">Deskripsi</label>
                    <textarea id="edit_cat_desc" name="description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('edit-category-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. CONFIRM DELETE MODAL -->
<div class="modal" id="delete-category-modal">
    <div class="modal-content" style="max-width: 400px;">
        <form action="<?php echo BASE_URL; ?>/kategori/hapus" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="delete_cat_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Hapus Kategori</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('delete-category-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus kategori <strong id="delete_cat_name_label">-</strong>?</p>
                <p style="color:var(--danger); font-size:0.75rem; margin-top:0.5rem;"><i class="fa-solid fa-triangle-exclamation"></i> Kategori tidak dapat dihapus jika masih ada barang yang terdaftar di dalamnya.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('delete-category-modal')">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCatModal(id, name, code, desc) {
    document.getElementById('edit_cat_id').value = id;
    document.getElementById('edit_cat_name').value = name;
    document.getElementById('edit_cat_code').value = code;
    document.getElementById('edit_cat_desc').value = desc || '';
    window.openModal('edit-category-modal');
}

function confirmDeleteCat(id, name) {
    document.getElementById('delete_cat_id').value = id;
    document.getElementById('delete_cat_name_label').innerText = name;
    window.openModal('delete-category-modal');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
