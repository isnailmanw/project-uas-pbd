<?php
require_once __DIR__ . "/../../config/connection.php";

$db = new DBConnection();
$conn = $db->get();

$id = $_GET['id'];

$result = $conn->query("
    SELECT dp.idbarang, b.nama_barang, dp.jumlah_pesan, dp.harga_satuan
    FROM detail_pengadaan dp
    JOIN barang b ON dp.idbarang = b.idbarang
    WHERE dp.idpengadaan = $id
");
?>

<div class="mt-6">
    <h3 class="text-xl font-semibold text-lilac-dark mb-4">Detail Barang</h3>

    <table class="w-full text-sm border rounded-xl overflow-hidden">
        <thead class="bg-lilac-main/20 text-lilac-dark">
            <tr>
                <th class="p-3 text-left">Barang</th>
                <th class="p-3 text-center">Jumlah Pesan</th>
                <th class="p-3 text-center">Jumlah Terima</th>
                <th class="p-3 text-center">Harga</th>
            </tr>
        </thead>

        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr class="border-t">

                    <td class="p-3 font-medium">
                        <?= $row['nama_barang']; ?>
                        <input type="hidden" name="idbarang[]" value="<?= $row['idbarang']; ?>">
                    </td>

                    <td class="p-3 text-center">
                        <?= $row['jumlah_pesan']; ?>
                    </td>

                    <td class="p-3 text-center">
                        <input type="number" name="jumlah_terima[]" min="0" max="<?= $row['jumlah_pesan']; ?>"
                            value="<?= $row['jumlah_pesan']; ?>" class="w-24 p-2 border rounded-xl text-center">
                    </td>

                    <td class="p-3 text-center">
                        Rp<?= number_format($row['harga_satuan'], 0, ',', '.') ?>
                        <input type="hidden" name="harga[]" value="<?= $row['harga_satuan']; ?>">
                    </td>

                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

</div>