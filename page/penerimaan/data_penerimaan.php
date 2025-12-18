<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// User sementara
$user_id = 1;

// Log halaman dibuka
logAktivitas($conn, $user_id, 'Melihat daftar data penerimaan');

// Ambil data penerimaan
$result = $conn->query("SELECT * FROM view_penerimaan ORDER BY idpenerimaan DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Data Penerimaan - Inventori.ID</title>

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

  <div class="max-w-6xl mx-auto mt-10 bg-white-clean p-8 rounded-3xl shadow-xl border border-lilac-main/30">

    <!-- Header -->
    <div class="flex justify-between items-center mb-8">

      <!-- Kembali -->
      <a href="../dashboard.php"
        class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        <span>Kembali</span>
      </a>

      <!-- Judul -->
      <h2 class="text-3xl font-bold text-lilac-dark">Data Penerimaan</h2>

      <!-- Tombol Tambah -->
      <a href="tambah_penerimaan.php"
        class="px-4 py-2 bg-lilac-main hover:bg-lilac-dark text-white rounded-xl text-sm shadow-md transition flex items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Penerimaan
      </a>

    </div>

    <!-- Tabel -->
    <div class="overflow-x-auto border border-lilac-main/20 rounded-xl shadow">
      <table class="w-full text-sm">
        <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
          <tr>
            <th class="p-3 text-center">ID</th>
            <th class="p-3 text-left">Tanggal</th>
            <th class="p-3 text-left">Pengadaan</th>
            <th class="p-3 text-left">Nilai</th>
            <th class="p-3 text-left">Diterima Oleh</th>
            <th class="p-3 text-left">Status</th>

            <!-- 🔥 Kolom baru -->
            <th class="p-3 text-center">Aksi</th>

          </tr>
        </thead>

        <tbody class="bg-white">
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr class="border-t hover:bg-lilac-light/40 transition">

                <td class="p-3 text-center font-medium text-lilac-dark">
                  #<?= $row['idpenerimaan']; ?>
                </td>

                <td class="p-3">
                  <?= date('d M Y H:i', strtotime($row['tanggal_penerimaan'])); ?>
                </td>

                <td class="p-3">
                  #<?= $row['idpengadaan']; ?>
                </td>

                <td class="p-3 font-medium text-gray-800">
                  Rp<?= number_format($row['nilai_pengadaan'], 0, ',', '.'); ?>
                </td>

                <td class="p-3">
                  <?= htmlspecialchars($row['diterima_oleh']); ?>
                </td>

                <td class="p-3">
                  <?php
                  $status = $row['status_penerimaan'];

                  if ($row['status_penerimaan'] == '1')
                    echo '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs">Diterima Penuh</span>';
                  elseif ($row['status_penerimaan'] == '2')
                    echo '<span class="px-3 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs">Diterima Sebagian</span>';

                  ?>
                </td>

                <!-- 🔥 Tombol Detail -->
                <td class="p-3 text-center">
                  <a href="detail_penerimaan.php?id=<?= $row['idpenerimaan']; ?>"
                    class="px-3 py-1 bg-lilac-dark hover:bg-lilac-main text-white text-xs rounded-lg transition">
                    Detail
                  </a>
                </td>

              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center text-gray-500 py-6">
                Belum ada data penerimaan
              </td>
            </tr>
          <?php endif; ?>
        </tbody>

      </table>
    </div>

  </div>

</body>

</html>