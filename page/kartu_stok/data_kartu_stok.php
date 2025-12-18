<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// sementara hardcode user login
$user_id = 1;

// Catat aktivitas buka halaman
logAktivitas($conn, $user_id, "Melihat data kartu stok");

// Ambil data dari VIEW (semua logika stok sudah di-handle SP + trigger)
$sql = "SELECT * FROM view_kartu_stok ORDER BY tanggal DESC, idkartu_stok DESC";
$result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Kartu Stok - Inventori.ID</title>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'lilac-bg': '#f8e0f6',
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

    <div class="max-w-6xl mx-auto mt-10 bg-white-clean p-8 rounded-3xl shadow-xl border border-lilac-main/30">

        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <!-- Kembali -->
            <a href="../dashboard.php"
                class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Dashboard</span>
            </a>

            <h2 class="text-3xl font-bold text-lilac-dark">Kartu Stok</h2>

            <!-- Placeholder kanan biar rata -->
            <div class="w-32"></div>
        </div>

        <!-- Tabel Kartu Stok -->
        <div class="overflow-x-auto border border-lilac-main/20 rounded-xl shadow">
            <table class="w-full text-sm">
                <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
                    <tr>
                        <th class="p-3 text-center">ID</th>
                        <th class="p-3 text-left">Tanggal</th>
                        <th class="p-3 text-left">Barang</th>
                        <th class="p-3 text-center">Masuk</th>
                        <th class="p-3 text-center">Keluar</th>
                        <th class="p-3 text-center">Saldo Akhir</th>
                    </tr>
                </thead>

                <tbody class="bg-white">
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>

                            <?php
                            // badge warna berdasarkan jenis_transaksi_ket / arah
                            $jenis_ket = $row['jenis_transaksi_ket'] ?? $row['jenis_transaksi'];
                            $arah = $row['arah'] ?? '';

                            $badgeClass = 'bg-gray-100 text-gray-700';
                            if ($jenis_ket === 'Penerimaan') {
                                $badgeClass = 'bg-green-100 text-green-700';
                            } elseif ($jenis_ket === 'Penjualan') {
                                $badgeClass = 'bg-red-100 text-red-700';
                            } elseif ($jenis_ket === 'Koreksi Stok') {
                                $badgeClass = 'bg-yellow-100 text-yellow-700';
                            } elseif ($jenis_ket === 'Retur') {
                                $badgeClass = 'bg-blue-100 text-blue-700';
                            }
                            ?>

                            <tr class="border-t hover:bg-lilac-light/40 transition">

                                <!-- ID -->
                                <td class="p-3 text-center font-medium text-lilac-dark">
                                    #<?= $row['idkartu_stok']; ?>
                                </td>

                                <!-- Tanggal -->
                                <td class="p-3">
                                    <?php
                                    $tgl = $row['tanggal'];
                                    echo $tgl ? date('d M Y H:i', strtotime($tgl)) : '-';
                                    ?>
                                </td>

                                <!-- Barang + Satuan -->
                                <td class="p-3">
                                    <div class="font-semibold text-gray-800">
                                        <?= htmlspecialchars($row['nama_barang']); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        Satuan: <?= htmlspecialchars($row['nama_satuan']); ?>
                                    </div>
                                </td>


                                <!-- Masuk -->
                                <td class="p-3 text-center">
                                    <?php if ((int) $row['masuk'] > 0): ?>
                                        <span class="font-semibold text-green-700">
                                            +<?= number_format($row['masuk'], 0, ',', '.'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Keluar -->
                                <td class="p-3 text-center">
                                    <?php if ((int) $row['keluar'] > 0): ?>
                                        <span class="font-semibold text-red-700">
                                            -<?= number_format($row['keluar'], 0, ',', '.'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Saldo Akhir -->
                                <td class="p-3 text-center font-bold text-lilac-dark">
                                    <?= number_format($row['stok_saat_ini'], 0, ',', '.'); ?>
                                </td>

                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-gray-500 py-6">
                                Belum ada data kartu stok
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>

</html>