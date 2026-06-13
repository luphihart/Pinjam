<?php
// Manage Users Account View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Kelola Pengguna Sistem</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Kelola data pengguna sistem, atur hak akses (role), dan status aktif/nonaktif akun.</p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <button class="btn btn-secondary" onclick="window.openModal('import-user-modal')"><i class="fa-solid fa-file-import"></i> Import Pengguna</button>
        <button class="btn btn-primary" onclick="window.openModal('add-user-modal')"><i class="fa-solid fa-user-plus"></i> Tambah Pengguna</button>
    </div>
</div>

<!-- DATATABLE CARD -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Pengguna</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>No. Telp</th>
                        <th>Hak Akses</th>
                        <th>Status Akun</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;"><?php echo AppConfig::escape($user['name']); ?></div>
                                <div style="font-size:0.75rem; color:var(--text-muted);">ID: USR-<?php echo str_pad($user['id'], 3, '0', STR_PAD_LEFT); ?></div>
                            </td>
                            <td><code><?php echo AppConfig::escape($user['username']); ?></code></td>
                            <td><?php echo AppConfig::escape($user['email']); ?></td>
                            <td><?php echo AppConfig::escape($user['phone'] ?: '-'); ?></td>
                            <td>
                                <?php 
                                $roleBadge = 'badge-secondary';
                                if ($user['role_name'] === 'Administrator') $roleBadge = 'badge-danger';
                                elseif ($user['role_name'] === 'Petugas Inventaris') $roleBadge = 'badge-warning';
                                elseif ($user['role_name'] === 'Guru') $roleBadge = 'badge-info';
                                elseif ($user['role_name'] === 'Murid') $roleBadge = 'badge-success';
                                ?>
                                <span class="badge <?php echo $roleBadge; ?>"><?php echo $user['role_name']; ?></span>
                            </td>
                            <td>
                                <span class="badge <?php echo $user['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo $user['status'] === 'active' ? 'Aktif' : 'Nonaktif'; ?>
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.25rem;">
                                    <button class="btn btn-primary btn-xs" onclick="openEditUserModal(<?php echo $user['id']; ?>, '<?php echo AppConfig::escape($user['name']); ?>', '<?php echo AppConfig::escape($user['username']); ?>', '<?php echo AppConfig::escape($user['email']); ?>', '<?php echo AppConfig::escape($user['phone']); ?>', <?php echo $user['role_id']; ?>, '<?php echo $user['status']; ?>')">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <?php if ($user['username'] !== 'admin'): ?>
                                        <button class="btn btn-danger btn-xs" onclick="confirmDeleteUser(<?php echo $user['id']; ?>, '<?php echo AppConfig::escape($user['username']); ?>')">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 1. ADD USER MODAL -->
<div class="modal" id="add-user-modal">
    <div class="modal-content" style="max-width: 500px;">
        <form action="<?php echo BASE_URL; ?>/pengguna/tambah" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Pengguna Baru</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('add-user-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="add_name">Nama Lengkap *</label>
                    <input type="text" id="add_name" name="name" class="form-control" placeholder="Contoh: Rian Hidayat" required>
                </div>
                <div class="form-group">
                    <label for="add_username">Username Login *</label>
                    <input type="text" id="add_username" name="username" class="form-control" placeholder="Contoh: rian123" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="add_email">Email Utama *</label>
                        <input type="email" id="add_email" name="email" class="form-control" placeholder="rian@sekolah.sch.id" required>
                    </div>
                    <div class="form-group">
                        <label for="add_phone">Nomor Telepon</label>
                        <input type="text" id="add_phone" name="phone" class="form-control" placeholder="0812...">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="add_role_id">Hak Akses (Role) *</label>
                        <select id="add_role_id" name="role_id" class="form-control" required>
                            <option value="">Pilih Hak Akses</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>"><?php echo AppConfig::escape($role['role_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="add_status">Status Akun</label>
                        <select id="add_status" name="status" class="form-control">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="add_password">Password Login *</label>
                    <input type="password" id="add_password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('add-user-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. EDIT USER MODAL -->
<div class="modal" id="edit-user-modal">
    <div class="modal-content" style="max-width: 500px;">
        <form action="<?php echo BASE_URL; ?>/pengguna/edit" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="edit_user_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Edit Pengguna</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('edit-user-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_name">Nama Lengkap *</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_username">Username Login *</label>
                    <input type="text" id="edit_username" name="username" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_email">Email Utama *</label>
                        <input type="email" id="edit_email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Nomor Telepon</label>
                        <input type="text" id="edit_phone" name="phone" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_role_id">Hak Akses (Role) *</label>
                        <select id="edit_role_id" name="role_id" class="form-control" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>"><?php echo AppConfig::escape($role['role_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_status">Status Akun</label>
                        <select id="edit_status" name="status" class="form-control">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_password">Password Login (Kosongkan jika tidak diubah)</label>
                    <input type="password" id="edit_password" name="password" class="form-control" placeholder="Minimal 6 karakter">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('edit-user-modal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. CONFIRM DELETE USER MODAL -->
<div class="modal" id="delete-user-modal">
    <div class="modal-content" style="max-width: 400px;">
        <form action="<?php echo BASE_URL; ?>/pengguna/hapus" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" id="delete_user_id" name="id">
            <div class="modal-header">
                <h3 class="modal-title">Hapus Pengguna</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('delete-user-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus akun pengguna <strong id="delete_username_label">-</strong>?</p>
                <p style="color:var(--danger); font-size:0.75rem; margin-top:0.5rem;"><i class="fa-solid fa-triangle-exclamation"></i> Menghapus akun akan memicu error jika pengguna ini memiliki riwayat peminjaman barang aktif.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('delete-user-modal')">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<!-- 4. IMPORT USER MODAL -->
<div class="modal" id="import-user-modal">
    <div class="modal-content" style="max-width: 450px;">
        <form action="<?php echo BASE_URL; ?>/pengguna/import" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <div class="modal-header">
                <h3 class="modal-title">Import Pengguna Massal</h3>
                <button type="button" class="modal-close" onclick="window.closeModal('import-user-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div style="background-color: var(--primary-light); padding: 1rem; border-radius: 8px; margin-bottom: 1.25rem; border: 1px solid var(--info-border);">
                    <h4 style="font-size: 0.85rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.25rem;">Petunjuk Pengisian CSV:</h4>
                    <p style="font-size: 0.775rem; color: #1e3a8a; line-height: 1.4;">
                        1. Pastikan kolom header persis seperti template.<br>
                        2. Kolom <code>role_name</code> diisi dengan: <code>Administrator</code>, <code>Petugas Inventaris</code>, <code>Guru</code>, atau <code>Murid</code>.<br>
                        3. Username dan email tidak boleh duplikat dengan yang ada di sistem.
                    </p>
                    <a href="<?php echo BASE_URL; ?>/pengguna/template" class="btn btn-secondary btn-xs" style="margin-top: 0.75rem; display: inline-flex;"><i class="fa-solid fa-download"></i> Unduh Template CSV</a>
                </div>

                <div class="form-group">
                    <label for="csv_file">Pilih Berkas CSV *</label>
                    <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv" required style="padding: 0.4rem 0.75rem;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('import-user-modal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-file-import"></i> Upload & Import</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditUserModal(id, name, username, email, phone, roleId, status) {
    document.getElementById('edit_user_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_phone').value = phone || '';
    document.getElementById('edit_role_id').value = roleId;
    document.getElementById('edit_status').value = status;
    document.getElementById('edit_password').value = '';

    window.openModal('edit-user-modal');
}

function confirmDeleteUser(id, username) {
    document.getElementById('delete_user_id').value = id;
    document.getElementById('delete_username_label').innerText = username;
    window.openModal('delete-user-modal');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
