<?php
// Settings View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
$csrfToken = AppConfig::generateCsrfToken();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Pengaturan Identitas & Footer Sekolah</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Ubah identitas umum sekolah, kontak, dan teks footer sistem secara dinamis.</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start; margin-bottom: 2rem;">
    <!-- Form Card -->
    <div class="card">
        <div class="card-header">
            <span>Form Pengaturan Sistem</span>
        </div>
        <div class="card-body">
            <form action="<?php echo BASE_URL; ?>/pengaturan/simpan" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                
                <h3 style="font-size: 1rem; font-weight: 700; color: var(--primary-color); margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.25rem;">
                    <i class="fa-solid fa-school" style="margin-right: 0.5rem;"></i> Identitas Sekolah / Aplikasi
                </h3>

                <div class="form-group">
                    <label for="school_name">Nama Sekolah / Nama Aplikasi *</label>
                    <input type="text" id="school_name" name="school_name" class="form-control" value="<?php echo AppConfig::escape($settings['school_name'] ?? ''); ?>" required placeholder="Contoh: SDN 01 Pinjam">
                </div>

                <div class="form-group">
                    <label for="school_address">Alamat Sekolah</label>
                    <textarea id="school_address" name="school_address" class="form-control" rows="2" placeholder="Masukkan alamat lengkap sekolah"><?php echo AppConfig::escape($settings['school_address'] ?? ''); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="school_phone">Nomor Telepon</label>
                        <input type="text" id="school_phone" name="school_phone" class="form-control" value="<?php echo AppConfig::escape($settings['school_phone'] ?? ''); ?>" placeholder="Contoh: 021-5551234">
                    </div>
                    <div class="form-group">
                        <label for="school_email">Email Resmi</label>
                        <input type="email" id="school_email" name="school_email" class="form-control" value="<?php echo AppConfig::escape($settings['school_email'] ?? ''); ?>" placeholder="Contoh: info@sekolah.sch.id">
                    </div>
                </div>

                <h3 style="font-size: 1rem; font-weight: 700; color: var(--primary-color); margin-top: 1.5rem; margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.25rem;">
                    <i class="fa-solid fa-window-maximize" style="margin-right: 0.5rem;"></i> Pengaturan Teks Footer
                </h3>

                <div class="form-group">
                    <label for="footer_text">Teks Footer Sistem *</label>
                    <input type="text" id="footer_text" name="footer_text" class="form-control" value="<?php echo AppConfig::escape($settings['footer_text'] ?? ''); ?>" required placeholder="Contoh: © 2026 SDN 01 Pinjam - Hak Cipta Dilindungi">
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 2rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk" style="margin-right: 0.25rem;"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Info/Guidance Card -->
    <div>
        <div class="card" style="background-color: var(--primary-light); border: 1px solid var(--info-border); margin-bottom: 1.5rem;">
            <div class="card-body" style="padding: 1.25rem;">
                <h4 style="color: var(--primary-color); font-weight: 700; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-circle-info"></i> Informasi
                </h4>
                <p style="font-size: 0.825rem; line-height: 1.5; color: #1e3a8a;">
                    Perubahan pada identitas sekolah akan langsung diterapkan di seluruh sistem secara real-time, termasuk:
                </p>
                <ul style="font-size: 0.825rem; margin-left: 1.25rem; margin-top: 0.5rem; color: #1e3a8a; line-height: 1.6;">
                    <li>Nama aplikasi pada Topbar & Sidebar</li>
                    <li>Judul halaman web (Title Bar)</li>
                    <li>Teks hak cipta di bagian bawah (Footer)</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span>Konfigurasi Default</span>
            </div>
            <div class="card-body" style="font-size: 0.825rem;">
                <p style="color: var(--text-muted); margin-bottom: 0.75rem;">Nilai bawaan sistem jika data terhapus:</p>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 0.25rem 0; font-weight: 600;">App Name:</td>
                        <td style="padding: 0.25rem 0; color: var(--text-muted);">SDN 01 Pinjam</td>
                    </tr>
                    <tr>
                        <td style="padding: 0.25rem 0; font-weight: 600;">DB Name:</td>
                        <td style="padding: 0.25rem 0; color: var(--text-muted);">db_pinjam</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const schoolNameInput = document.getElementById('school_name');
    const footerTextInput = document.getElementById('footer_text');
    
    if (schoolNameInput && footerTextInput) {
        let lastSchoolName = schoolNameInput.value.trim();
        
        schoolNameInput.addEventListener('input', function() {
            const currentSchoolName = schoolNameInput.value.trim();
            const footerText = footerTextInput.value;
            
            // If footer text is empty, set default pattern
            if (footerText.trim() === '') {
                footerTextInput.value = currentSchoolName + ' - Sistem Inventaris & Peminjaman Barang Sekolah';
            } else if (lastSchoolName !== '') {
                // Escape regex characters
                const escLast = lastSchoolName.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
                const regex = new RegExp(escLast, 'gi');
                if (regex.test(footerText)) {
                    footerTextInput.value = footerText.replace(regex, currentSchoolName);
                }
            }
            
            lastSchoolName = currentSchoolName;
        });
    }
});
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
