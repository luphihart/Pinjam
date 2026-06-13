<?php
// Manage Locations View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Lokasi Penyimpanan</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Kelola data ruangan atau lokasi penyimpanan fisik barang inventaris sekolah.</p>
    </div>
    <div>
        <button class="btn btn-primary" onclick="window.openModal('add-location-modal')"><i class="fa-solid fa-plus"></i> Tambah Lokasi</button>
    </div>
</div>

<!-- DATATABLE CARD -->
<div class="card" style="max-width: 800px;">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Lokasi</th>
                        <th>Deskripsi</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($locations)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 2rem; color: var(--text-muted);">Belum ada data lokasi penyimpanan</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($locations as $loc): ?>
                            <tr>
                                <td><code>LOC-<?php echo str_pad($loc['id'], 2, '0', STR_PAD_LEFT); ?></code></td>
                                <td><strong><?php echo AppConfig::escape($loc['location_name']); ?></strong></td>
                                <td><?php echo AppConfig::escape($loc['description'] ?: '-'); ?></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 0.25rem;">
                                        <button class="btn btn-primary btn-xs" onclick="openEditLocModal(<?php echo $loc['id']; ?>, '<?php echo AppConfig::escape($loc['location_name']); ?>', '<?php echo AppConfig::escape($loc['description']); ?>')">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <button class="btn btn-danger btn-xs" onclick="confirmDeleteLoc(<?php echo $loc['id']; ?>, '<?php echo AppConfig::escape($loc['location_name']); ?>')">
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

<!-- 1. ADD LOCATION MODAL -->
<div class="modal" id="add-location-modal">
    <div class="modal-content" style="max-width: 450px;">
        <form action="<?php echo BASE_URL; ?>/lokasi/tambah" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Lokasi Penyimpanan</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('add-location-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="add_loc_name">Nama Lokasi *</label>
                    <input type="text" id="add_loc_name" name="location_name" class="form-control" placeholder="Contoh: Gudang Inventaris Utama" required>
                </div>
                <div class="form-group">
                    <label for="add_loc_desc">Deskripsi / Keterangan</label>
                    <textarea id="add_loc_desc" name="description" class="form-control" rows="3" placeholder="Tuliskan letak ruang, lantai, penanggung jawab ruangan, dll."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('add-location-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Lokasi</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT LOCATION MODAL -->
<div class="modal" id="edit-location-modal">
    <div class="modal-content" style="max-width: 450px;">
        <form action="<?php echo BASE_URL; ?>/lokasi/edit" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="edit_loc_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Edit Lokasi</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('edit-location-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_loc_name">Nama Lokasi *</label>
                    <input type="text" id="edit_loc_name" name="location_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_loc_desc">Deskripsi / Keterangan</label>
                    <textarea id="edit_loc_desc" name="description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('edit-location-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. CONFIRM DELETE MODAL -->
<div class="modal" id="delete-location-modal">
    <div class="modal-content" style="max-width: 400px;">
        <form action="<?php echo BASE_URL; ?>/lokasi/hapus" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="delete_loc_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Hapus Lokasi</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('delete-location-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus lokasi penyimpanan <strong id="delete_loc_name_label">-</strong>?</p>
                <p style="color:var(--danger); font-size:0.75rem; margin-top:0.5rem;"><i class="fa-solid fa-triangle-exclamation"></i> Lokasi tidak dapat dihapus jika masih ada barang inventaris yang tersimpan di dalamnya.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('delete-location-modal')">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditLocModal(id, name, desc) {
    document.getElementById('edit_loc_id').value = id;
    document.getElementById('edit_loc_name').value = name;
    document.getElementById('edit_loc_desc').value = desc || '';
    window.openModal('edit-location-modal');
}

function confirmDeleteLoc(id, name) {
    document.getElementById('delete_loc_id').value = id;
    document.getElementById('delete_loc_name_label').innerText = name;
    window.openModal('delete-location-modal');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
