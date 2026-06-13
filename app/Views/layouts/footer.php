<?php
// Layout Footer Template
?>
            </main> <!-- End content-body -->
            <footer class="main-footer" style="padding: 1rem 1.5rem; background: #ffffff; border-top: 1px solid var(--border-color); font-size: 0.8rem; text-align: center; color: var(--text-muted); margin-top: auto;">
                <?php 
                $settingModel = new \App\Models\Setting();
                echo \App\Config\AppConfig::escape($settingModel->get('footer_text', 'SDN 01 Pinjam - Sistem Peminjaman & Inventaris')); 
                ?>
            </footer>
        </div> <!-- End main-wrapper -->
    </div> <!-- End app-container -->

    <!-- GLOBAL QUICK VIEW MODAL (AJAX SEARCH & DETAILS) -->
    <div class="modal" id="quick-view-modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 class="modal-title">Detail Barang</h3>
                <button class="modal-close" onclick="window.closeModal('quick-view-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div style="display: flex; gap: 1.5rem; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 200px;">
                        <img id="qv-image" src="" alt="Foto Barang" style="width: 100%; height: 200px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-color); display: none; margin-bottom: 1rem;">
                        <div style="text-align: center; background: #f3f4f6; border: 1px dashed var(--border-color); padding: 2.5rem 1rem; border-radius: 8px; color: var(--text-muted); display: block;" id="qv-no-image">
                            <i class="fa-solid fa-image fa-3x" style="margin-bottom: 0.5rem; display: block;"></i>
                            Tidak ada foto barang
                        </div>
                    </div>
                    <div style="flex: 1.2; min-width: 250px;">
                        <h2 id="qv-item-name" style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.25rem; color: #111827;">-</h2>
                        <div style="margin-bottom: 1rem;"><span class="badge badge-info" id="qv-item-code">-</span></div>
                        
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; margin-bottom: 1rem;">
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 0.5rem 0; font-weight: 600; color: var(--text-muted); width: 45%;">Kategori:</td>
                                <td style="padding: 0.5rem 0;" id="qv-category">-</td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 0.5rem 0; font-weight: 600; color: var(--text-muted);">Merk / Model:</td>
                                <td style="padding: 0.5rem 0;"><span id="qv-brand">-</span> / <span id="qv-model">-</span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 0.5rem 0; font-weight: 600; color: var(--text-muted);">Nomor Seri:</td>
                                <td style="padding: 0.5rem 0;" id="qv-serial">-</td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 0.5rem 0; font-weight: 600; color: var(--text-muted);">Lokasi Simpan:</td>
                                <td style="padding: 0.5rem 0;" id="qv-location">-</td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 0.5rem 0; font-weight: 600; color: var(--text-muted);">Kondisi:</td>
                                <td style="padding: 0.5rem 0;"><span class="badge" id="qv-condition">-</span></td>
                            </tr>
                            <tr style="border-bottom: 1px solid #f3f4f6;">
                                <td style="padding: 0.5rem 0; font-weight: 600; color: var(--text-muted);">Ketersediaan Stok:</td>
                                <td style="padding: 0.5rem 0; font-weight: 700; color: var(--primary-color);" id="qv-stock">-</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div style="margin-top: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <h4 style="font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem;">Deskripsi Barang:</h4>
                    <p id="qv-desc" style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.4;">-</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="window.closeModal('quick-view-modal')">Tutup</button>
                <a href="#" class="btn btn-primary" id="qv-order-btn" style="display: none;"><i class="fa-solid fa-cart-flatbed-suitcase"></i> Pinjam Barang</a>
            </div>
        </div>
    </div>

    <!-- Script assets loader -->
    <script src="<?php echo BASE_URL; ?>/assets/js/app.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/search.js"></script>
    
    <script>
        // Adjust no-image display logic on load
        const qvImg = document.getElementById('qv-image');
        const qvNoImg = document.getElementById('qv-no-image');
        if (qvImg && qvNoImg) {
            qvImg.addEventListener('load', () => {
                qvNoImg.style.display = 'none';
            });
            qvImg.addEventListener('error', () => {
                qvImg.style.display = 'none';
                qvNoImg.style.display = 'block';
            });
        }
    </script>
</body>
</html>
