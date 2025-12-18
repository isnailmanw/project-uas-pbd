<?php
require_once __DIR__ . "/../../config/connection.php";

$db = new DBConnection();
$conn = $db->get();

// Ambil ID pengadaan
if (!isset($_GET['id'])) {
    die("ID Pengadaan tidak ditemukan.");
}

$idpengadaan = intval($_GET['id']);

// Query header pengadaan
$qHeader = $conn->query("
    SELECT *
    FROM view_pengadaan_header
    WHERE idpengadaan = $idpengadaan
");

$header = $qHeader->fetch_assoc();

if (!$header) {
    die("Data pengadaan tidak ditemukan.");
}

// Query detail item
$qDetail = $conn->query("
    SELECT *
    FROM view_detail_pengadaan
    WHERE idpengadaan = $idpengadaan
");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Detail Pengadaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 min-h-screen p-6">

    <!-- Tombol Kembali -->
    <div class="mb-6">
        <a href="data_pengadaan.php"
            class="px-4 py-2 bg-purple-700 hover:bg-purple-600 text-white rounded-xl text-sm shadow flex w-max items-center gap-2 transition">
            <span class="text-lg">⬅</span> Kembali
        </a>
    </div>

    <!-- Header Informasi -->
    <div class="bg-white shadow-md rounded-xl p-6 mb-8 border border-gray-200">
        <h1 class="text-2xl font-semibold mb-4 text-gray-800">Detail Pengadaan</h1>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-gray-500">ID Pengadaan</p>
                <p class="font-semibold text-gray-800"><?= $header['idpengadaan'] ?></p>
            </div>

            <div>
                <p class="text-gray-500">Tanggal Pengadaan</p>
                <p class="font-semibold text-gray-800"><?= $header['tanggal_pengadaan'] ?></p>
            </div>

            <div>
                <p class="text-gray-500">Vendor</p>
                <p class="font-semibold text-gray-800"><?= $header['nama_vendor'] ?></p>
            </div>

            <div>
                <p class="text-gray-500">Dibuat Oleh</p>
                <p class="font-semibold text-gray-800"><?= $header['dibuat_oleh'] ?></p>
            </div>

            <div>
                <p class="text-gray-500">Status</p>
                <span class="px-3 py-1 rounded-lg text-white text-xs
                    <?= ($header['status_ket'] == 'Selesai' ? 'bg-green-600' : 'bg-yellow-600') ?>">
                    <?= $header['status_ket'] ?>
                </span>
            </div>
        </div>

        <hr class="my-4">

        <!-- Nilai Pengadaan -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
                <p class="text-gray-500">Subtotal</p>
                <p class="font-bold text-gray-800">Rp <?= number_format($header['subtotal_nilai'], 0, ',', '.') ?></p>
            </div>

            <div>
                <p class="text-gray-500">PPN</p>
                <p class="font-bold text-gray-800">Rp <?= number_format($header['ppn'], 0, ',', '.') ?></p>
            </div>

            <div>
                <p class="text-gray-500">Total Nilai</p>
                <p class="font-bold text-purple-700 text-xl">Rp
                    <?= number_format($header['total_nilai'], 0, ',', '.') ?></p>
            </div>
        </div>
    </div>

    <!-- Detail Tabel -->
    <div class="bg-white shadow-md rounded-xl p-6 border border-gray-200">
        <h2 class="text-xl font-semibold mb-4 text-gray-800">Daftar Barang</h2>

        <div class="overflow-auto rounded-lg">
            <table class="min-w-full border-collapse">
                <thead class="bg-purple-700 text-white">
                    <tr>
                        <th class="px-4 py-2 text-left">No</th>
                        <th class="px-4 py-2 text-left">Nama Barang</th>
                        <th class="px-4 py-2 text-left">Satuan</th>
                        <th class="px-4 py-2 text-right">Jumlah</th>
                        <th class="px-4 py-2 text-right">Harga Satuan</th>
                        <th class="px-4 py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>

                    <?php
                    $no = 1;
                    while ($row = $qDetail->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-gray-100 transition">
                            <td class="px-4 py-2"><?= $no++ ?></td>
                            <td class="px-4 py-2"><?= $row['nama_barang'] ?></td>
                            <td class="px-4 py-2"><?= $row['nama_satuan'] ?></td>
                            <td class="px-4 py-2 text-right"><?= number_format($row['jumlah'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2 text-right">Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2 text-right font-semibold">Rp
                                <?= number_format($row['sub_total'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endwhile; ?>

                </tbody>
            </table>
        </div>
    </div>

</body>

</html>