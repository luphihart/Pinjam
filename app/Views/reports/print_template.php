<?php
// Printable report template page
use App\Config\AppConfig;
$settingModel = new \App\Models\Setting();
$schoolSettings = $settingModel->getAll();
$schoolName = !empty($schoolSettings['school_name']) ? $schoolSettings['school_name'] : 'SDN 01 Pinjam';
$schoolAddress = !empty($schoolSettings['school_address']) ? $schoolSettings['school_address'] : 'Jl. Merdeka Raya No. 12, Kota Baru';

$typeName = "Inventaris Barang";
if ($type === 'peminjaman') $typeName = "Transaksi Peminjaman";
elseif ($type === 'pengembalian') $typeName = "Transaksi Pengembalian";
elseif ($type === 'rusak') $typeName = "Barang Kondisi Rusak";
elseif ($type === 'hilang') $typeName = "Barang Hilang";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan - <?php echo $typeName; ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11pt;
            color: #000;
            background: #fff;
            margin: 2cm;
            line-height: 1.3;
        }
        .header-print {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        .header-print h1 {
            font-size: 18pt;
            margin: 0;
            font-weight: bold;
            text-transform: uppercase;
        }
        .header-print h2 {
            font-size: 13pt;
            margin: 5px 0 0 0;
            font-weight: normal;
        }
        .meta-print {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            font-size: 10pt;
        }
        table.table-print {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }
        table.table-print th, table.table-print td {
            border: 1px solid #000;
            padding: 8px 12px;
            text-align: left;
            font-size: 10pt;
        }
        table.table-print th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
        }
        .footer-print {
            margin-top: 3cm;
            display: flex;
            justify-content: flex-end;
            font-size: 10pt;
        }
        .signature-block {
            text-align: center;
            width: 250px;
        }
        .signature-space {
            height: 1.8cm;
        }
        @media print {
            body {
                margin: 1cm;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    
    <div class="no-print" style="background: #fff9db; border: 1px solid #ffe3e3; padding: 10px; margin-bottom: 20px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center;">
        <span style="font-size: 9pt; color:#856404;">ℹ️ Pratinjau cetak laporan. Tekan tombol kanan untuk mencetak secara manual jika dialog printer tidak otomatis terbuka.</span>
        <button onclick="window.print()" style="background:#1e40af; color:#fff; border:none; padding:6px 12px; border-radius:4px; font-weight:600; cursor:pointer;">Cetak Sekarang</button>
    </div>

    <!-- REPORT KOP / HEADER -->
    <div class="header-print">
        <h1><?php echo AppConfig::escape($schoolName); ?></h1>
        <h2>Laporan Sistem Peminjaman Barang &amp; Inventaris Sekolah</h2>
        <div style="font-size: 9pt; margin-top: 5px; color: #555;"><?php echo AppConfig::escape($schoolAddress); ?></div>
    </div>

    <!-- META DATA -->
    <div class="meta-print">
        <div>
            Jenis Laporan: <strong><?php echo $typeName; ?></strong><br>
            Filter Kriteria: 
            <?php 
                if (in_array($type, ['peminjaman', 'pengembalian'])) {
                    echo ($startDate ? date('d/m/Y', strtotime($startDate)) : 'Awal') . ' s.d. ' . ($endDate ? date('d/m/Y', strtotime($endDate)) : 'Akhir');
                } else {
                    echo 'Kategori: ' . ($categoryId ? 'Terfilter' : 'Semua') . ' | Lokasi: ' . ($locationId ? 'Terfilter' : 'Semua');
                }
            ?>
        </div>
        <div style="text-align: right;">
            Tanggal Cetak: <?php echo date('d M Y, H:i'); ?><br>
            Petugas Cetak: <?php echo AppConfig::escape($_SESSION['user_name']); ?>
        </div>
    </div>

    <!-- PRINT DATA TABLE -->
    <table class="table-print">
        <!-- 1. INVENTORY TYPE -->
        <?php if (in_array($type, ['inventaris', 'rusak', 'hilang'])): ?>
            <thead>
                <tr>
                    <th style="width: 15%;">Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Lokasi Simpan</th>
                    <th style="width: 15%;">Kondisi</th>
                    <th style="width: 15%;">Tersedia / Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $row): ?>
                    <tr>
                        <td><code><?php echo AppConfig::escape($row['item_code']); ?></code></td>
                        <td><?php echo AppConfig::escape($row['item_name']); ?> (<?php echo AppConfig::escape($row['brand'] ?: '-'); ?>)</td>
                        <td><?php echo AppConfig::escape($row['category_name']); ?></td>
                        <td><?php echo AppConfig::escape($row['location_name']); ?></td>
                        <td><?php echo $row['condition_status']; ?></td>
                        <td><?php echo $row['available_qty']; ?> / <?php echo $row['total_qty']; ?> Unit</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        <!-- 2. PEMINJAMAN TYPE -->
        <?php elseif ($type === 'peminjaman'): ?>
            <thead>
                <tr>
                    <th style="width: 18%;">Kode Pinjam</th>
                    <th>Peminjam (Role)</th>
                    <th>Tgl Pinjam</th>
                    <th>Batas Kembali</th>
                    <th>Detail Barang</th>
                    <th style="width: 15%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $row): ?>
                    <tr>
                        <td><code><?php echo AppConfig::escape($row['loan_code']); ?></code></td>
                        <td><?php echo AppConfig::escape($row['borrower_name']); ?> (<?php echo AppConfig::escape($row['borrower_role']); ?>)</td>
                        <td><?php echo date('d/m/Y', strtotime($row['loan_date'])); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($row['return_date'])); ?></td>
                        <td>
                            <?php 
                            $itemsText = [];
                            foreach ($row['items'] as $item) {
                                $itemsText[] = $item['item_name'] . ' (' . $item['quantity'] . ' Unit)';
                            }
                            echo implode(', ', $itemsText);
                            ?>
                        </td>
                        <td><?php echo $row['status']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        <!-- 3. PENGEMBALIAN TYPE -->
        <?php elseif ($type === 'pengembalian'): ?>
            <thead>
                <tr>
                    <th style="width: 18%;">No. Kembali</th>
                    <th style="width: 18%;">No. Pinjam</th>
                    <th>Peminjam</th>
                    <th>Tgl Kembali</th>
                    <th>Petugas Penerima</th>
                    <th>Detail Barang & Kondisi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $row): ?>
                    <tr>
                        <td><code><?php echo AppConfig::escape($row['return_code']); ?></code></td>
                        <td><code><?php echo AppConfig::escape($row['loan_code']); ?></code></td>
                        <td><?php echo AppConfig::escape($row['borrower_name']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['return_date'])); ?></td>
                        <td><?php echo AppConfig::escape($row['officer_name']); ?></td>
                        <td>
                            <?php 
                            $itemsText = [];
                            foreach ($row['items'] as $item) {
                                $itemsText[] = $item['item_name'] . ' (' . $item['quantity'] . ' unit: ' . $item['condition_status'] . ')';
                            }
                            echo implode(', ', $itemsText);
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        <?php endif; ?>
    </table>

    <!-- SIGNATURE BLOCKS -->
    <div class="footer-print">
        <div class="signature-block">
            Jakarta, <?php echo date('d F Y'); ?><br>
            Petugas Inventaris
            <div class="signature-space"></div>
            <strong><?php echo AppConfig::escape($_SESSION['user_name']); ?></strong>
        </div>
    </div>

    <!-- Print dialog trigger -->
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        }
    </script>
</body>
</html>
