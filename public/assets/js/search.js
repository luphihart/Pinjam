// AJAX Live Search and Auto-complete scripts

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('global-search-input');
    const resultsDropdown = document.getElementById('search-results-dropdown');
    
    if (!searchInput || !resultsDropdown) return;

    let debounceTimer;

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const query = searchInput.value.trim();

        if (query.length < 2) {
            resultsDropdown.innerHTML = '';
            resultsDropdown.style.display = 'none';
            return;
        }

        debounceTimer = setTimeout(() => {
            performSearch(query);
        }, 300);
    });

    // Close search dropdown on click outside
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !resultsDropdown.contains(e.target)) {
            resultsDropdown.style.display = 'none';
        }
    });

    // Focus handler
    searchInput.addEventListener('focus', () => {
        if (searchInput.value.trim().length >= 2) {
            resultsDropdown.style.display = 'block';
        }
    });

    function performSearch(query) {
        const formData = new FormData();
        formData.append('query', query);

        fetch(`${window.baseUrl || ''}/api/search`, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) throw new Error('Search failed');
            return response.json();
        })
        .then(items => {
            if (items.length === 0) {
                resultsDropdown.innerHTML = `<div style="padding:0.75rem 1rem; color:#6b7280; font-size:0.875rem;">Tidak ada hasil ditemukan</div>`;
                resultsDropdown.style.display = 'block';
                return;
            }

            let html = '';
            items.forEach(item => {
                html += `
                    <div class="search-result-item" onclick="openItemQuickView(${item.id})">
                        <div class="search-result-title">${escapeHtml(item.item_code)} - ${escapeHtml(item.item_name)}</div>
                        <div class="search-result-meta">${escapeHtml(item.category_name)} | Merk: ${escapeHtml(item.brand || '-')} | Lokasi: ${escapeHtml(item.location_name)}</div>
                    </div>
                `;
            });

            resultsDropdown.innerHTML = html;
            resultsDropdown.style.display = 'block';
        })
        .catch(err => console.error('Search error:', err));
    }
});

// Item Quick View Modal Loader
window.openItemQuickView = function(itemId) {
    // Hide search results dropdown
    const resultsDropdown = document.getElementById('search-results-dropdown');
    if (resultsDropdown) resultsDropdown.style.display = 'none';

    // Clear search input focus
    const searchInput = document.getElementById('global-search-input');
    if (searchInput) searchInput.blur();

    // Fetch detail
    fetch(`${window.baseUrl || ''}/barang/detail?id=${itemId}`)
        .then(response => response.json())
        .then(res => {
            if (res.status === 'success') {
                const item = res.data;
                
                // Set modal values
                document.getElementById('qv-item-name').innerText = item.item_name;
                document.getElementById('qv-item-code').innerText = item.item_code;
                document.getElementById('qv-category').innerText = item.category_name;
                document.getElementById('qv-brand').innerText = item.brand || '-';
                document.getElementById('qv-model').innerText = item.model || '-';
                document.getElementById('qv-serial').innerText = item.serial_number || '-';
                document.getElementById('qv-location').innerText = item.location_name;
                document.getElementById('qv-condition').innerText = item.condition_status;
                
                // Condition style badge
                const condEl = document.getElementById('qv-condition');
                condEl.className = 'badge';
                if (item.condition_status === 'Baik') condEl.classList.add('badge-success');
                else if (item.condition_status === 'Rusak Ringan') condEl.classList.add('badge-warning');
                else condEl.classList.add('badge-danger');

                document.getElementById('qv-stock').innerText = `${item.available_qty} / ${item.total_qty} Unit`;
                document.getElementById('qv-desc').innerText = item.description || 'Tidak ada deskripsi.';
                
                // Set image
                const imgEl = document.getElementById('qv-image');
                if (item.image_path) {
                    imgEl.src = `${window.baseUrl || ''}/${item.image_path}`;
                    imgEl.style.display = 'block';
                } else {
                    imgEl.style.display = 'none';
                }

                // If user is a borrower and item has stock, link to borrowing form
                const orderBtn = document.getElementById('qv-order-btn');
                if (orderBtn) {
                    if (window.userRole !== 'Administrator' && window.userRole !== 'Petugas Inventaris' && item.available_qty > 0) {
                        orderBtn.href = `${window.baseUrl || ''}/peminjaman-saya/tambah?item_id=${item.id}`;
                        orderBtn.style.display = 'inline-flex';
                    } else {
                        orderBtn.style.display = 'none';
                    }
                }

                // Open modal
                window.openModal('quick-view-modal');
            } else {
                window.showToast('Gagal', 'Gagal memuat detail barang.', 'danger');
            }
        })
        .catch(err => {
            console.error('Failed to load item detail:', err);
            window.showToast('Gagal', 'Terjadi kesalahan sistem saat memuat barang.', 'danger');
        });
};

function escapeHtml(str) {
    if (!str) return '';
    return str.toString()
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
