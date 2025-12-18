<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// sementara user login hardcode
$user_id = 1;

$idpenjualan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($idpenjualan <= 0) {
    die("ID penjualan tidak valid.");
}

// catat log
logAktivitas($conn, $user_id, "Melihat detail penjualan ID {$idpenjualan}");

// ambil header penjualan
$sql_header = "
    SELECT 
        p.idpenjualan,
        p.created_at      AS tanggal_penjualan,
        u.username        AS dibuat_oleh,
        p.subtotal_nilai,
        p.ppn,
        p.total_nilai
    FROM penjualan p
    JOIN user u ON p.iduser = u.iduser
    WHERE p.idpenjualan = {$idpenjualan}
    LIMIT 1
";
$header_result = $conn->query($sql_header);
$header = $header_result ? $header_result->fetch_assoc() : null;

if (!$header) {
    die("Data penjualan tidak ditemukan.");
}

// ambil detail dari VIEW
$sql_detail = "
    SELECT *
    FROM view_detail_penjualan
    WHERE idpenjualan = {$idpenjualan}
    ORDER BY iddetail_penjualan ASC
";
$detail_result = $conn->query($sql_detail);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Detail Penjualan #<?= $idpenjualan; ?> - Inventori.ID</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'lilac-main': '#ffb5e2',
                        'lilac-dark': '#a84aa3',
                        'lilac-light': '#F5F3FF',
                        'white-clean': '#ffffff',
                    }
                }
            }
        }
    </script>
</head>

<body class="font-sans bg-gradient-to-br from-purple-100 to-white text-gray-800">

    <div class="max-w-5xl mx-auto mt-10 bg-white-clean p-8 rounded-3xl shadow-xl border border-lilac-main/30">

        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <a href="data_penjualan.php"
                class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md transition">
                ⬅ Kembali ke Data Penjualan
            </a>

            <h1 class="text-2xl md:text-3xl font-bold text-lilac-dark">
                Detail Penjualan #<?= $header['idpenjualan']; ?>
            </h1>
        </div>

        <!-- Info Header -->
        <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm bg-lilac-light/50 p-4 rounded-2xl">
            <div>
                <p><span class="font-semibold text-gray-700">Tanggal:</span><br>
                    <?= date('d M Y H:i', strtotime($header['tanggal_penjualan'])); ?></p>
                <p class="mt-2"><span class="font-semibold text-gray-700">User:</span><br>
                    <?= htmlspecialchars($header['dibuat_oleh']); ?></p>
            </div>
            <div>
                <p><span class="font-semibold text-gray-700">Subtotal:</span><br>
                    Rp<?= number_format($header['subtotal_nilai'], 0, ',', '.'); ?></p>
                <p class="mt-2"><span class="font-semibold text-gray-700">PPN:</span><br>
                    Rp<?= number_format($header['ppn'], 0, ',', '.'); ?></p>
                <p class="mt-2"><span class="font-semibold text-gray-700">Total:</span><br>
                    <span class="font-bold text-lilac-dark">
                        Rp<?= number_format($header['total_nilai'], 0, ',', '.'); ?>
                    </span>
                </p>
            </div>
        </div>

        <!-- Tabel Detail Barang -->
        <div class="overflow-x-auto border border-lilac-main/20 rounded-xl shadow">
            <table class="w-full text-sm">
                <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
                    <tr>
                        <th class="p-3 text-left">Barang</th>
                        <th class="p-3 text-center">Satuan</th>
                        <th class="p-3 text-center">Jumlah</th>
                        <th class="p-3 text-right">Harga Satuan</th>
                        <th class="p-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php if ($detail_result && $detail_result->num_rows > 0): ?>
                        <?php while ($row = $detail_result->fetch_assoc()): ?>
                            <tr class="border-t hover:bg-lilac-light/40 transition">
                                <td class="p-3">
                                    <?= htmlspecialchars($row['nama_barang']); ?>
                                </td>
                                <td class="p-3 text-center">
                                    <?= htmlspecialchars($row['nama_satuan']); ?>
                                </td>
                                <td class="p-3 text-center">
                                    <?= (int) $row['jumlah']; ?>
                                </td>
                                <td class="p-3 text-right">
                                    Rp<?= number_format($row['harga_satuan'], 0, ',', '.'); ?>
                                </td>
                                <td class="p-3 text-right font-medium">
                                    Rp<?= number_format($row['subtotal'], 0, ',', '.'); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="p-4 text-center text-gray-500">
                                Tidak ada detail barang untuk penjualan ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>

</html>