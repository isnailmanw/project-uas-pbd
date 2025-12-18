<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// User login sementara
$user_id = 1;

// Catat aktivitas
logAktivitas($conn, $user_id, 'Melihat daftar data penjualan');

// Ambil data penjualan dari VIEW
// Pastikan view_penjualan punya kolom:
// idpenjualan, tanggal_penjualan, dibuat_oleh, subtotal_nilai, ppn, total_nilai
$sql = "SELECT * FROM view_penjualan ORDER BY idpenjualan DESC";
$result = $conn->query($sql);

if (!$result) {
  die("Gagal mengambil data penjualan: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <title>Data Penjualan - Inventori.ID</title>

  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Tailwind Config -->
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

      <!-- Kembali ke dashboard -->
      <a href="../dashboard.php"
        class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        <span>Kembali ke Dashboard</span>
      </a>

      <h2 class="text-3xl font-bold text-lilac-dark">Data Penjualan</h2>

      <!-- TOMBOL TAMBAH PENJUALAN BARU -->
      <a href="tambah_penjualan.php"
        class="px-4 py-2 bg-lilac-main hover:bg-lilac-dark text-white-clean rounded-xl text-sm shadow-md transition">
        + Tambah Penjualan
      </a>
    </div>

    <!-- Tabel Penjualan -->
    <div class="overflow-x-auto border border-lilac-main/20 rounded-xl shadow">
      <table class="w-full text-sm">
        <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
          <tr>
            <th class="p-3 text-center">ID</th>
            <th class="p-3 text-left">Tanggal</th>
            <th class="p-3 text-left">User</th>
            <th class="p-3 text-left">Subtotal</th>
            <th class="p-3 text-left">PPN</th>
            <th class="p-3 text-left">Total Pembayaran</th>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>

        <tbody class="bg-white">
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr class="border-t hover:bg-lilac-light/40 transition">
                <!-- ID -->
                <td class="p-3 text-center font-medium text-lilac-dark">
                  #<?= $row['idpenjualan']; ?>
                </td>

                <!-- Tanggal -->
                <td class="p-3">
                  <?= date('d M Y H:i', strtotime($row['tanggal_penjualan'])); ?>
                </td>

                <!-- User -->
                <td class="p-3">
                  <?= htmlspecialchars($row['dibuat_oleh']); ?>
                </td>

                <!-- Subtotal -->
                <td class="p-3 text-gray-800 font-medium">
                  Rp<?= number_format($row['subtotal_nilai'], 0, ',', '.'); ?>
                </td>

                <!-- PPN -->
                <td class="p-3 text-gray-800">
                  Rp<?= number_format($row['ppn'], 0, ',', '.'); ?>
                </td>

                <!-- Total Nilai -->
                <td class="p-3 font-bold text-lilac-dark">
                  Rp<?= number_format($row['total_nilai'], 0, ',', '.'); ?>
                </td>

                <!-- Aksi -->
                <td class="p-3 text-center">
                  <a href="detail_penjualan.php?id=<?= $row['idpenjualan']; ?>"
                    class="px-3 py-1 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-lg text-xs shadow transition">
                    Detail
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>

          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center text-gray-500 py-6">
                Belum ada data penjualan
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>

</body>

</html>