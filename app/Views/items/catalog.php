<?php
// Catalog view for Guru/Murid
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Katalog Barang Inventaris</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Cari barang sekolah yang tersedia dan ajukan peminjaman langsung.</p>
    </div>
</div>

<!-- REAL-TIME FILTER CARD -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-body" style="padding: 1.25rem 1.5rem;">
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <div style="flex: 2; min-width: 250px; position: relative;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-muted);">PENCARIAN CEPAT</label>
                <div class="search-input-group" style="background: #ffffff; border: 1px solid var(--border-color); padding: 0.2rem 0.75rem;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="catalog-search-input" placeholder="Ketik kode barang, nama, merk..." style="padding: 0.5rem;">
                </div>
            </div>
            
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-muted);">KATEGORI</label>
                <select id="catalog-category-filter" class="form-control">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo AppConfig::escape($cat['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--text-muted);">LOKASI SIMPAN</label>
                <select id="catalog-location-filter" class="form-control">
                    <option value="">Semua Lokasi</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['id']; ?>"><?php echo AppConfig::escape($loc['location_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- CATALOG GRID -->
<div id="catalog-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
    <!-- Rendered dynamically by Javascript -->
</div>

<!-- EMPTY STATE CONTAINER -->
<div id="catalog-empty-state" class="card" style="display: none;">
    <div class="card-body">
        <div class="empty-state">
            <div class="empty-state-icon"><i class="fa-solid fa-folder-open"></i></div>
            <h3 class="empty-state-title">Barang Tidak Ditemukan</h3>
            <p class="empty-state-text">Coba kata kunci pencarian lain atau ganti filter kategori/lokasi.</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('catalog-search-input');
    const categorySelect = document.getElementById('catalog-category-filter');
    const locationSelect = document.getElementById('catalog-location-filter');
    const catalogGrid = document.getElementById('catalog-grid');
    const emptyState = document.getElementById('catalog-empty-state');

    // Initial load
    fetchCatalog();

    // Event listeners
    let debounceTimer;
    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(fetchCatalog, 300);
    });

    categorySelect.addEventListener('change', fetchCatalog);
    locationSelect.addEventListener('change', fetchCatalog);

    function fetchCatalog() {
        const query = searchInput.value.trim();
        const categoryId = categorySelect.value;
        const locationId = locationSelect.value;

        // Build URL parameters
        let url = `${window.baseUrl}/api/search`;
        const formData = new FormData();
        formData.append('query', query || ' '); // space sends empty request which lists active items
        
        fetch(url, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(items => {
            // Client side filter by Category and Location if set
            let filteredItems = items;
            
            if (categoryId) {
                filteredItems = filteredItems.filter(item => item.category_id == categoryId);
            }
            if (locationId) {
                filteredItems = filteredItems.filter(item => item.location_id == locationId);
            }

            if (filteredItems.length === 0) {
                catalogGrid.style.display = 'none';
                emptyState.style.display = 'block';
                return;
            }

            emptyState.style.display = 'none';
            catalogGrid.style.display = 'grid';

            let html = '';
            filteredItems.forEach(item => {
                const hasStock = item.available_qty > 0;
                
                let condClass = 'badge-success';
                if (item.condition_status === 'Rusak Ringan') condClass = 'badge-warning';
                else if (item.condition_status === 'Rusak Berat' || item.condition_status === 'Hilang') condClass = 'badge-danger';

                const imageHtml = item.image_path 
                    ? `<img src="${window.baseUrl}/${item.image_path}" alt="Foto Barang" style="width: 100%; height: 180px; object-fit: cover; border-radius: 8px 8px 0 0; border-bottom: 1px solid var(--border-color);">`
                    : `<div style="width: 100%; height: 180px; background: #f3f4f6; display: flex; flex-direction: column; align-items: center; justify-content: center; border-radius: 8px 8px 0 0; color: var(--text-muted); border-bottom: 1px solid var(--border-color);">
                         <i class="fa-solid fa-image fa-2x" style="margin-bottom: 0.5rem;"></i>
                         <span>Tidak ada foto</span>
                       </div>`;

                const actionButton = hasStock
                    ? `<a href="${window.baseUrl}/peminjaman-saya/tambah?item_id=${item.id}" class="btn btn-primary" style="flex:1; justify-content:center;"><i class="fa-solid fa-cart-flatbed-suitcase"></i> Pinjam</a>`
                    : `<button class="btn btn-secondary" style="flex:1; justify-content:center; cursor:not-allowed;" disabled><i class="fa-solid fa-ban"></i> Stok Habis</button>`;

                html += `
                    <div class="card" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; height: 100%;">
                        <div>
                            <div style="position:relative;">
                                ${imageHtml}
                                <span class="badge ${condClass}" style="position:absolute; top: 10px; right: 10px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">${item.condition_status}</span>
                            </div>
                            <div style="padding: 1.25rem;">
                                <span class="badge badge-info" style="margin-bottom: 0.5rem; font-size: 0.65rem;">${escapeHtml(item.item_code)}</span>
                                <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.25rem; color:#111827; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${escapeHtml(item.item_name)}">${escapeHtml(item.item_name)}</h3>
                                <p style="font-size: 0.75rem; color:var(--text-muted); margin-bottom: 0.5rem;">Merk: ${escapeHtml(item.brand || '-')} | Model: ${escapeHtml(item.model || '-')}</p>
                                
                                <div style="display:flex; justify-content:space-between; align-items:center; font-size: 0.8rem; margin-top: 0.75rem; border-top:1px solid #f3f4f6; padding-top:0.5rem;">
                                    <span style="color:var(--text-muted);"><i class="fa-solid fa-location-dot"></i> ${escapeHtml(item.location_name)}</span>
                                    <span style="font-weight:700; color:${hasStock ? 'var(--primary-color)' : 'var(--danger)'};">Stok: ${item.available_qty} Unit</span>
                                </div>
                            </div>
                        </div>
                        <div style="padding: 0 1.25rem 1.25rem; display:flex; gap:0.5rem;">
                            <button class="btn btn-secondary" style="flex:1; justify-content:center;" onclick="window.openItemQuickView(${item.id})"><i class="fa-solid fa-eye"></i> Detail</button>
                            ${actionButton}
                        </div>
                    </div>
                `;
            });
            catalogGrid.innerHTML = html;
        })
        .catch(err => console.error('Failed to search catalog:', err));
    }
});

function escapeHtml(str) {
    if (!str) return '';
    return str.toString()
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
