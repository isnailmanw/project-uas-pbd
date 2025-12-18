<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

$user_id = 1;
logAktivitas($conn, $user_id, "Melihat daftar data pengadaan");

// Ambil data view
$result = $conn->query("SELECT * FROM view_pengadaan ORDER BY idpengadaan DESC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Data Pengadaan - Inventori.ID</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            lilac: {
              light: "#F8E8FF",
              soft: "#F3D0FF",
              main: "#D57BFF",
              dark: "#A445C5"
            }
          }
        }
      }
    }
  </script>

  <style>
    body {
      background: linear-gradient(180deg, #fce7ff, #f4e5ff);
      font-family: "Inter", sans-serif;
    }

    .card {
      background: white;
      padding: 32px;
      border-radius: 28px;
      border: 1px solid #f3d0ff;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
    }
  </style>
</head>

<body>

  <div class="max-w-6xl mx-auto mt-10 card">

    <!-- HEADER -->
    <div class="flex justify-between items-center mb-6">

      <!-- Tombol Dashboard -->
      <a href="../dashboard.php"
        class="px-4 py-2 bg-purple-700 hover:bg-purple-600 text-white rounded-xl text-sm shadow flex items-center gap-2 transition">
        <span class="text-lg">⬅</span> Dashboard
      </a>

      <h2 class="text-3xl font-bold text-lilac-dark">📦 Data Pengadaan</h2>

      <!-- Tombol Tambah -->
      <button onclick="location.href='tambah_pengadaan.php'"
        class="px-5 py-2 bg-lilac-main hover:bg-lilac-dark text-white rounded-xl shadow text-sm transition">
        + Tambah Pengadaan
      </button>
    </div>

    <!-- TABEL -->
    <div class="overflow-x-auto border border-lilac-soft rounded-xl shadow">
      <table class="w-full text-sm">
        <thead class="bg-lilac-light text-lilac-dark font-semibold">
          <tr>
            <th class="p-3 text-center">ID</th>
            <th class="p-3">Tanggal</th>
            <th class="p-3">Vendor</th>
            <th class="p-3">Dibuat Oleh</th>
            <th class="p-3">Subtotal</th>
            <th class="p-3">PPN</th>
            <th class="p-3">Total</th>
            <th class="p-3 text-center">Status</th>
            <th class="p-3 text-center">Detail</th>
          </tr>
        </thead>

        <tbody class="bg-white">

          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr class="border-t hover:bg-lilac-light/40 transition">

                <!-- ID -->
                <td class="p-3 text-center font-semibold text-lilac-dark">#<?= $row['idpengadaan']; ?></td>

                <!-- Tanggal -->
                <td class="p-3">
                  <?= date('d M Y H:i', strtotime($row['tanggal_pengadaan'])); ?>
                </td>

                <!-- Vendor -->
                <td class="p-3 text-gray-700">
                  <?= htmlspecialchars($row['nama_vendor']); ?>
                </td>

                <!-- Dibuat Oleh -->
                <td class="p-3 text-gray-700">
                  <?= htmlspecialchars($row['dibuat_oleh']); ?>
                </td>

                <!-- Subtotal -->
                <td class="p-3 font-medium text-gray-800">
                  Rp<?= number_format($row['subtotal_nilai'], 0, ',', '.'); ?>
                </td>

                <!-- PPN -->
                <td class="p-3 text-gray-700">
                  Rp<?= number_format($row['ppn'], 0, ',', '.'); ?>
                </td>

                <!-- Total -->
                <td class="p-3 font-semibold text-lilac-dark">
                  Rp<?= number_format($row['total_nilai'], 0, ',', '.'); ?>
                </td>

                <!-- Status -->
                <td class="p-3 text-center">
                  <?php if ($row['status_ket'] === 'Selesai'): ?>
                    <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs">Selesai</span>
                  <?php elseif ($row['status_ket'] === 'Pending'): ?>
                    <span class="px-3 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs">Pending</span>
                  <?php else: ?>
                    <span class="px-3 py-1 bg-gray-200 text-gray-700 rounded-full text-xs">Tidak Diketahui</span>
                  <?php endif; ?>
                </td>

                <!-- Tombol Detail -->
                <td class="p-3 text-center">
                  <a href="detail_pengadaan.php?id=<?= $row['idpengadaan']; ?>"
                    class="px-3 py-1 bg-purple-700 hover:bg-purple-600 text-white rounded-lg text-xs shadow transition">
                    Lihat
                  </a>
                </td>

              </tr>
            <?php endwhile; ?>

          <?php else: ?>
            <tr>
              <td colspan="9" class="text-center text-gray-500 py-6">
                Belum ada data pengadaan.
              </td>
            </tr>
          <?php endif; ?>

        </tbody>
      </table>
    </div>

  </div>

</body>

</html>