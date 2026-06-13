<?php
// HTML Template for Excel export
use App\Config\AppConfig;
$typeName = "Inventaris Barang";
if ($type === 'peminjaman') $typeName = "Transaksi Peminjaman";
elseif ($type === 'pengembalian') $typeName = "Transaksi Pengembalian";
elseif ($type === 'rusak') $typeName = "Barang Kondisi Rusak";
elseif ($type === 'hilang') $typeName = "Barang Hilang";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    <h3>SDN 01 PINJAM - LAPORAN <?php echo strtoupper($typeName); ?></h3>
    <p>Tanggal Cetak: <?php echo date('d-m-Y H:i:s'); ?></p>
    <p>Dicetak Oleh: <?php echo AppConfig::escape($_SESSION['user_name']); ?></p>
    <br>
    
    <table border="1">
        <!-- 1. INVENTORY -->
        <?php if (in_array($type, ['inventaris', 'rusak', 'hilang'])): ?>
            <thead>
                <tr style="background-color: #f2f2f2; font-weight: bold;">
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Merk</th>
                    <th>Model</th>
                    <th>Nomor Seri</th>
                    <th>Kategori</th>
                    <th>Lokasi Penyimpanan</th>
                    <th>Kondisi</th>
                    <th>Stok Tersedia</th>
                    <th>Stok Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $row): ?>
                    <tr>
                        <td><?php echo AppConfig::escape($row['item_code']); ?></td>
                        <td><?php echo AppConfig::escape($row['item_name']); ?></td>
                        <td><?php echo AppConfig::escape($row['brand']); ?></td>
                        <td><?php echo AppConfig::escape($row['model']); ?></td>
                        <td>'<?php echo AppConfig::escape($row['serial_number']); // Single quote prevents Excel parsing SN as scientific number ?></td>
                        <td><?php echo AppConfig::escape($row['category_name']); ?></td>
                        <td><?php echo AppConfig::escape($row['location_name']); ?></td>
                        <td><?php echo $row['condition_status']; ?></td>
                        <td><?php echo $row['available_qty']; ?></td>
                        <td><?php echo $row['total_qty']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        <!-- 2. PEMINJAMAN -->
        <?php elseif ($type === 'peminjaman'): ?>
            <thead>
                <tr style="background-color: #f2f2f2; font-weight: bold;">
                    <th>Kode Peminjaman</th>
                    <th>Nama Peminjam</th>
                    <th>Role Peminjam</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Tanggal Pinjam</th>
                    <th>Batas Pengembalian</th>
                    <th>Tanggal Aktual Kembali</th>
                    <th>Tujuan Penggunaan</th>
                    <th>Daftar Barang & Jumlah</th>
                    <th>Status Transaksi</th>
                    <th>Catatan Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $row): ?>
                    <tr>
                        <td><?php echo AppConfig::escape($row['loan_code']); ?></td>
                        <td><?php echo AppConfig::escape($row['borrower_name']); ?></td>
                        <td><?php echo AppConfig::escape($row['borrower_role']); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['request_date'])); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['loan_date'])); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['return_date'])); ?></td>
                        <td><?php echo $row['actual_return_date'] ? date('d-m-Y', strtotime($row['actual_return_date'])) : '-'; ?></td>
                        <td><?php echo AppConfig::escape($row['purpose']); ?></td>
                        <td>
                            <?php 
                            $itemsText = [];
                            foreach ($row['items'] as $item) {
                                $itemsText[] = $item['item_name'] . ' (' . $item['quantity'] . ' Unit)';
                            }
                            echo implode('; ', $itemsText);
                            ?>
                        </td>
                        <td><?php echo $row['status']; ?></td>
                        <td><?php echo AppConfig::escape($row['admin_notes']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        <!-- 3. PENGEMBALIAN -->
        <?php elseif ($type === 'pengembalian'): ?>
            <thead>
                <tr style="background-color: #f2f2f2; font-weight: bold;">
                    <th>Nomor Pengembalian</th>
                    <th>Nomor Peminjaman</th>
                    <th>Nama Peminjam</th>
                    <th>Tanggal Kembali</th>
                    <th>Petugas Penerima</th>
                    <th>Barang Dikembalikan & Kondisi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $row): ?>
                    <tr>
                        <td><?php echo AppConfig::escape($row['return_code']); ?></td>
                        <td><?php echo AppConfig::escape($row['loan_code']); ?></td>
                        <td><?php echo AppConfig::escape($row['borrower_name']); ?></td>
                        <td><?php echo date('d-m-Y H:i:s', strtotime($row['return_date'])); ?></td>
                        <td><?php echo AppConfig::escape($row['officer_name']); ?></td>
                        <td>
                            <?php 
                            $itemsText = [];
                            foreach ($row['items'] as $item) {
                                $itemsText[] = $item['item_name'] . ' (' . $item['quantity'] . ' unit: ' . $item['condition_status'] . ')';
                            }
                            echo implode('; ', $itemsText);
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        <?php endif; ?>
    </table>
</body>
</html>
