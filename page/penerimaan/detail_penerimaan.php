<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// User sementara (nanti bisa diganti dari session)
$user_id = 1;

// Ambil ID penerimaan dari URL
$idpenerimaan = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($idpenerimaan <= 0) {
    die("ID Penerimaan tidak valid.");
}

// Log aktivitas
logAktivitas($conn, $user_id, "Melihat detail penerimaan ID $idpenerimaan");

// Ambil header penerimaan dari view_penerimaan
$sql_header = "
    SELECT *
    FROM view_penerimaan
    WHERE idpenerimaan = $idpenerimaan
    LIMIT 1
";
$header_result = $conn->query($sql_header);
$header = $header_result ? $header_result->fetch_assoc() : null;

if (!$header) {
    die("Data penerimaan tidak ditemukan.");
}

// Ambil detail barang dari view_detail_penerimaan
$sql_detail = "
    SELECT *
    FROM view_detail_penerimaan
    WHERE idpenerimaan = $idpenerimaan
";
$detail_result = $conn->query($sql_detail);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Detail Penerimaan #<?= htmlspecialchars($idpenerimaan); ?> - Inventori.ID</title>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Tailwind Config -->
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

        <!-- Header Atas -->
        <div class="flex justify-between items-center mb-6">
            <!-- Tombol Kembali -->
            <a href="data_penerimaan.php"
                class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali</span>
            </a>

            <h2 class="text-2xl md:text-3xl font-bold text-lilac-dark">
                Detail Penerimaan #<?= htmlspecialchars($idpenerimaan); ?>
            </h2>

            <div class="w-24"></div>
        </div>

        <!-- Card Info Header -->
        <div class="mb-8 bg-lilac-light/60 border border-lilac-main/30 rounded-2xl p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-gray-500">Vendor</p>
                    <p class="font-semibold text-gray-800">
                        <?= htmlspecialchars($header['nama_vendor']); ?>
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">ID Pengadaan</p>
                    <p class="font-semibold text-gray-800">
                        #<?= htmlspecialchars($header['idpengadaan']); ?>
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">Tanggal Penerimaan</p>
                    <p class="font-semibold text-gray-800">
                        <?php
                        $tgl = $header['tanggal_penerimaan'];
                        echo $tgl ? date('d M Y H:i', strtotime($tgl)) : '-';
                        ?>
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">Diterima Oleh</p>
                    <p class="font-semibold text-gray-800">
                        <?= htmlspecialchars($header['diterima_oleh']); ?>
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">Nilai Pengadaan</p>
                    <p class="font-bold text-lilac-dark text-lg">
                        Rp<?= number_format($header['nilai_pengadaan'], 0, ',', '.'); ?>
                    </p>
                </div>

                <div>
                    <p class="text-gray-500">Status</p>
                    <?php
                    $status = $header['status_penerimaan'];
                    $badgeClass = 'bg-gray-100 text-gray-700';

                    if ($status === 'Diterima Penuh') {
                        $badgeClass = 'bg-green-100 text-green-700';
                    } elseif ($status === 'Diterima Sebagian') {
                        $badgeClass = 'bg-yellow-100 text-yellow-700';

                    }
                    ?>
                    <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold <?= $badgeClass; ?>">
                        <?= htmlspecialchars($status); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Tabel Detail Penerimaan -->
        <div class="bg-white-clean border border-lilac-main/20 rounded-2xl shadow-md overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
                    <tr>
                        <th class="p-3 text-left">Barang</th>
                        <th class="p-3 text-center">Jumlah Terima</th>
                        <th class="p-3 text-center">Harga Satuan</th>
                        <th class="p-3 text-center">Subtotal</th>
                    </tr>
                </thead>

                <tbody class="bg-white">
                    <?php if ($detail_result && $detail_result->num_rows > 0): ?>
                        <?php while ($row = $detail_result->fetch_assoc()): ?>
                            <tr class="border-t hover:bg-lilac-light/40 transition">

                                <!-- Nama Barang -->
                                <td class="p-3">
                                    <div class="font-semibold text-gray-800">
                                        <?= htmlspecialchars($row['nama']); ?>
                                    </div>
                                </td>

                                <!-- Jumlah Terima -->
                                <td class="p-3 text-center">
                                    <?= number_format($row['jumlah_terima'], 0, ',', '.'); ?>
                                </td>

                                <!-- Harga Satuan -->
                                <td class="p-3 text-center">
                                    Rp<?= number_format($row['harga_satuan_terima'], 0, ',', '.'); ?>
                                </td>

                                <!-- Subtotal -->
                                <td class="p-3 text-center font-semibold text-lilac-dark">
                                    Rp<?= number_format($row['sub_total_terima'], 0, ',', '.'); ?>
                                </td>

                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="p-4 text-center text-gray-500">
                                Belum ada detail penerimaan untuk transaksi ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>

</html>