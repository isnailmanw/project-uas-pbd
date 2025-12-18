<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

$user_id = 1;

// Log
logAktivitas($conn, $user_id, 'Melihat daftar data retur');

// Pakai view_retur yang BENAR
$result = $conn->query("SELECT * FROM view_retur ORDER BY idretur DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Data Retur Barang - Inventori.ID</title>

  <script src="https://cdn.tailwindcss.com"></script>

  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            'lilac-main': '#ffb5e2',
            'lilac-dark': '#a84aa3',
            'lilac-light': '#F5F3FF',
            'white-clean': '#ffffff'
          }
        }
      }
    }
  </script>
</head>

<body class="bg-gradient-to-br from-purple-100 to-white text-gray-800 font-sans">

  <div class="max-w-6xl mx-auto mt-10 bg-white-clean p-8 rounded-3xl shadow-xl border border-lilac-main/30">

    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
      <a href="../dashboard.php"
        class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        Kembali ke Dashboard
      </a>

      <h2 class="text-3xl font-bold text-lilac-dark">Data Retur Barang</h2>
    </div>

    <!-- Tabel -->
    <div class="overflow-x-auto border border-lilac-main/20 rounded-xl shadow">
      <table class="w-full text-sm">
        <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
          <tr>
            <th class="p-3 text-center">ID</th>
            <th class="p-3 text-left">Tanggal Retur</th>
            <th class="p-3 text-left">ID Penerimaan</th>
            <th class="p-3 text-left">ID Pengadaan</th>
            <th class="p-3 text-left">Nilai Pengadaan</th>
            <th class="p-3 text-left">Status</th>
            <th class="p-3 text-left">Dibuat Oleh</th>
          </tr>
        </thead>

        <tbody class="bg-white">
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr class="border-t hover:bg-lilac-light/40 transition">

                <td class="p-3 text-center font-semibold text-lilac-dark">
                  #<?= $row['idretur']; ?>
                </td>

                <td class="p-3">
                  <?= date('d M Y H:i', strtotime($row['tanggal_retur'])); ?>
                </td>

                <td class="p-3">#<?= $row['idpenerimaan']; ?></td>

                <td class="p-3">#<?= $row['idpengadaan']; ?></td>

                <td class="p-3 text-blue-800 font-medium">
                  Rp<?= number_format($row['nilai_pengadaan'], 0, ',', '.'); ?>
                </td>

                <td class="p-3">
                  <?php
                  $status = $row['status_penerimaan_ket'];

                  if ($status === 'Diterima Penuh') {
                    echo '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs">Diterima Penuh</span>';
                  } elseif ($status === 'Pending') {
                    echo '<span class="px-3 py-1 bg-orange-100 text-orange-700 rounded-full text-xs">Pending</span>';
                  } else {
                    echo '<span class="px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-xs">Tidak Diketahui</span>';
                  }
                  ?>
                </td>

                <td class="p-3"><?= htmlspecialchars($row['dibuat_oleh']); ?></td>

              </tr>
            <?php endwhile; ?>

          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center text-gray-500 py-6">
                Belum ada data retur
              </td>
            </tr>
          <?php endif; ?>
        </tbody>

      </table>
    </div>

  </div>

</body>

</html>