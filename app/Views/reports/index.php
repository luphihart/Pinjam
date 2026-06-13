<?php
// Report Filter & Preview View
require_once dirname(__DIR__) . '/layouts/header.php';
use App\Config\AppConfig;

$type = $_GET['type'] ?? 'inventaris';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';
$categoryId = $_GET['category_id'] ?? '';
$locationId = $_GET['location_id'] ?? '';

// Build export query string
$exportQuery = "type=$type&start_date=$startDate&end_date=$endDate&category_id=$categoryId&location_id=$locationId";
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Laporan & Statistik Sistem</h1>
        <p style="font-size: 0.875rem; color: var(--text-muted);">Hasilkan laporan inventaris, transaksi peminjaman, pengembalian, serta analisis barang rusak/hilang.</p>
    </div>
</div>

<!-- FILTER CARD -->
<div class="card">
    <div class="card-header">
        <span>Kriteria Laporan</span>
    </div>
    <div class="card-body">
        <form action="<?php echo BASE_URL; ?>/laporan" method="GET" id="report-filter-form">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: flex-end;">
                
                <div class="form-group" style="margin-bottom:0;">
                    <label for="type">Jenis Laporan *</label>
                    <select id="type" name="type" class="form-control" onchange="toggleFilterFields(this.value)">
                        <option value="inventaris" <?php echo $type === 'inventaris' ? 'selected' : ''; ?>>Laporan Inventaris Barang</option>
                        <option value="peminjaman" <?php echo $type === 'peminjaman' ? 'selected' : ''; ?>>Laporan Peminjaman</option>
                        <option value="pengembalian" <?php echo $type === 'pengembalian' ? 'selected' : ''; ?>>Laporan Pengembalian</option>
                        <option value="rusak" <?php echo $type === 'rusak' ? 'selected' : ''; ?>>Laporan Barang Rusak</option>
                        <option value="hilang" <?php echo $type === 'hilang' ? 'selected' : ''; ?>>Laporan Barang Hilang</option>
                    </select>
                </div>

                <!-- DATE FILTERS (For loans/returns) -->
                <div class="form-group date-fields" style="margin-bottom:0; display: <?php echo in_array($type, ['peminjaman', 'pengembalian']) ? 'block' : 'none'; ?>;">
                    <label for="start_date">Tanggal Awal</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo $startDate; ?>">
                </div>

                <div class="form-group date-fields" style="margin-bottom:0; display: <?php echo in_array($type, ['peminjaman', 'pengembalian']) ? 'block' : 'none'; ?>;">
                    <label for="end_date">Tanggal Akhir</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo $endDate; ?>">
                </div>

                <!-- CATEGORY & LOCATION FILTERS (For inventory/damaged/lost) -->
                <div class="form-group item-fields" style="margin-bottom:0; display: <?php echo in_array($type, ['inventaris', 'rusak', 'hilang']) ? 'block' : 'none'; ?>;">
                    <label for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo AppConfig::escape($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group item-fields" style="margin-bottom:0; display: <?php echo in_array($type, ['inventaris', 'rusak', 'hilang']) ? 'block' : 'none'; ?>;">
                    <label for="location_id">Lokasi Penyimpanan</label>
                    <select id="location_id" name="location_id" class="form-control">
                        <option value="">Semua Lokasi</option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?php echo $loc['id']; ?>" <?php echo $locationId == $loc['id'] ? 'selected' : ''; ?>>
                                <?php echo AppConfig::escape($loc['location_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display:flex; gap:0.5rem; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Tampilkan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- REPORT PREVIEW CARD -->
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
        <span>Pratinjau Laporan</span>
        <?php if (!empty($reportData)): ?>
            <div style="display:inline-flex; gap:0.5rem;">
                <a href="<?php echo BASE_URL; ?>/laporan/ekspor?format=print&<?php echo $exportQuery; ?>" target="_blank" class="btn btn-secondary btn-xs">
                    <i class="fa-solid fa-file-pdf"></i> Ekspor PDF (Print)
                </a>
                <a href="<?php echo BASE_URL; ?>/laporan/ekspor?format=excel&<?php echo $exportQuery; ?>" class="btn btn-success btn-xs">
                    <i class="fa-solid fa-file-excel"></i> Ekspor Excel
                </a>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <!-- 1. INVENTARIS / RUSAK / HILANG REPORT PREVIEW -->
            <?php if (in_array($type, ['inventaris', 'rusak', 'hilang'])): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Kondisi</th>
                            <th>Jumlah Stok (Tersedia / Total)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reportData)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:2rem; color:var(--text-muted);">Tidak ada data laporan yang sesuai filter.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td><span class="badge badge-info"><?php echo AppConfig::escape($row['item_code']); ?></span></td>
                                    <td>
                                        <strong><?php echo AppConfig::escape($row['item_name']); ?></strong>
                                        <div style="font-size:0.75rem; color:var(--text-muted);">Merk: <?php echo AppConfig::escape($row['brand']?:'-'); ?> | Model: <?php echo AppConfig::escape($row['model']?:'-'); ?></div>
                                    </td>
                                    <td><?php echo AppConfig::escape($row['category_name']); ?></td>
                                    <td><?php echo AppConfig::escape($row['location_name']); ?></td>
                                    <td>
                                        <?php 
                                        $cBadge = 'badge-success';
                                        if ($row['condition_status'] === 'Rusak Ringan') $cBadge = 'badge-warning';
                                        elseif ($row['condition_status'] === 'Rusak Berat' || $row['condition_status'] === 'Hilang') $cBadge = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $cBadge; ?>"><?php echo $row['condition_status']; ?></span>
                                    </td>
                                    <td><strong><?php echo $row['available_qty']; ?></strong> / <?php echo $row['total_qty']; ?> Unit</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

            <!-- 2. PEMINJAMAN REPORT PREVIEW -->
            <?php elseif ($type === 'peminjaman'): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode Pinjam</th>
                            <th>Peminjam</th>
                            <th>Tgl Pinjam</th>
                            <th>Batas Kembali</th>
                            <th>Daftar Barang</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reportData)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:2rem; color:var(--text-muted);">Tidak ada data laporan yang sesuai filter.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td><strong><?php echo AppConfig::escape($row['loan_code']); ?></strong></td>
                                    <td>
                                        <strong><?php echo AppConfig::escape($row['borrower_name']); ?></strong>
                                        <div style="font-size:0.75rem; color:var(--text-muted);">(<?php echo AppConfig::escape($row['borrower_role']); ?>)</div>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($row['loan_date'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['return_date'])); ?></td>
                                    <td>
                                        <ul style="list-style:none; padding:0; font-size:0.8rem;">
                                            <?php foreach ($row['items'] as $item): ?>
                                                <li>- <?php echo AppConfig::escape($item['item_name']); ?> (<?php echo $item['quantity']; ?> Unit)</li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                    <td>
                                        <?php 
                                        $badge = 'badge-secondary';
                                        if ($row['status'] === 'Dipinjam') $badge = 'badge-info';
                                        elseif ($row['status'] === 'Selesai') $badge = 'badge-success';
                                        elseif ($row['status'] === 'Ditolak') $badge = 'badge-danger';
                                        elseif ($row['status'] === 'Menunggu Persetujuan') $badge = 'badge-warning';
                                        ?>
                                        <span class="badge <?php echo $badge; ?>"><?php echo $row['status']; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

            <!-- 3. PENGEMBALIAN REPORT PREVIEW -->
            <?php elseif ($type === 'pengembalian'): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Pengembalian</th>
                            <th>No. Pinjam</th>
                            <th>Peminjam</th>
                            <th>Tgl Kembali</th>
                            <th>Petugas Penerima</th>
                            <th>Detail Barang & Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reportData)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:2rem; color:var(--text-muted);">Tidak ada data laporan yang sesuai filter.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td><strong><?php echo AppConfig::escape($row['return_code']); ?></strong></td>
                                    <td><code><?php echo AppConfig::escape($row['loan_code']); ?></code></td>
                                    <td><?php echo AppConfig::escape($row['borrower_name']); ?></td>
                                    <td><?php echo date('d M Y, H:i', strtotime($row['return_date'])); ?></td>
                                    <td><strong><?php echo AppConfig::escape($row['officer_name']); ?></strong></td>
                                    <td>
                                        <ul style="list-style:none; padding:0; font-size:0.8rem;">
                                            <?php foreach ($row['items'] as $item): 
                                                $cBadge = 'badge-success';
                                                if ($item['condition_status'] === 'Rusak Ringan') $cBadge = 'badge-warning';
                                                elseif ($item['condition_status'] === 'Rusak Berat' || $item['condition_status'] === 'Hilang') $cBadge = 'badge-danger';
                                            ?>
                                                <li style="margin-bottom: 0.15rem;">
                                                    - <?php echo AppConfig::escape($item['item_name']); ?> (<?php echo $item['quantity']; ?> Unit) - 
                                                    <span class="badge <?php echo $cBadge; ?>" style="font-size:0.6rem; padding:0.1rem 0.25rem;"><?php echo $item['condition_status']; ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleFilterFields(type) {
    const dateFields = document.querySelectorAll('.date-fields');
    const itemFields = document.querySelectorAll('.item-fields');
    
    if (type === 'peminjaman' || type === 'pengembalian') {
        dateFields.forEach(el => el.style.display = 'block');
        itemFields.forEach(el => el.style.display = 'none');
    } else {
        dateFields.forEach(el => el.style.display = 'none');
        itemFields.forEach(el => el.style.display = 'block');
    }
}
</script>

<?php require_once dirname(__DIR__) . '/layouts/footer.php'; ?>
