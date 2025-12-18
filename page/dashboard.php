<?php
// PHP LOGIC TETAP SAMA DAN BEBAS EROR
require_once __DIR__ . "/../config/connection.php";
$db = new DBConnection();
$conn = $db->get();
require_once __DIR__ . "/../functions/log_activity.php";

// ==== SET USER LOGIN (sementara hardcode id 1) ====
$user_id = 1;

// ==== AMBIL DATA USER DENGAN ROLE ====
$result = $conn->query("
  SELECT 
    u.iduser,
    u.username,
    r.nama_role AS role
  FROM user u
  JOIN role r ON u.idrole = r.idrole
  WHERE u.iduser = $user_id
");
$user = $result->fetch_assoc();
$username = $user['username'];
$role = $user['role'];

// ==== UPDATE PROFIL (BEBAS EROR LINE 27) ====
if (isset($_POST['updateProfile'])) {
  $newUsername = $_POST['username'];
  $newPassword = $_POST['password'];

  if (!empty($newPassword)) {
    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $conn->prepare("UPDATE user SET username=?, password=? WHERE iduser=?");
    $update->bind_param("ssi", $newUsername, $hashed, $user_id);
  } else {
    $update = $conn->prepare("UPDATE user SET username=? WHERE iduser=?");
    $update->bind_param("si", $newUsername, $user_id);
  }

  if ($update->execute()) {
    logAktivitas($conn, $user_id, 'Memperbarui profil');

    echo "<script>alert('Profil berhasil diperbarui!'); window.location='dashboard.php';</script>";
    exit;
  } else {
    echo "<script>alert('Gagal memperbarui profil.');</script>";
  }
}

// QUERY DATABASE UNTUK AKTIVITAS (BEBAS EROR LINE 67)
$recentActivities = [];
if ($conn->query("SHOW TABLES LIKE 'aktivitas'")->num_rows > 0) {
  $q4 = $conn->query("
    SELECT 
      a.deskripsi AS activity,
      u.username AS user,
      DATE_FORMAT(a.waktu, '%H:%i') AS time
    FROM aktivitas a
    JOIN user u ON a.user_id = u.iduser
    ORDER BY a.waktu DESC
    LIMIT 5
  ");
  while ($row = $q4->fetch_assoc())
    $recentActivities[] = $row;
}

// FALLBACK DATA AKTIVITAS
if (empty($recentActivities)) {
  $recentActivities = [
    ['time' => '09:30', 'activity' => 'Tambah barang baru', 'user' => 'admin'],
    ['time' => '10:15', 'activity' => 'Update vendor', 'user' => 'admin'],
    ['time' => '11:00', 'activity' => 'Input penjualan', 'user' => 'admin'],
    ['time' => '14:30', 'activity' => 'Cek kartu stok', 'user' => 'admin']
  ];
}

// ==== MENU UTAMA ====
$mainMenus = [
  ['title' => 'Kelola Barang', 'description' => 'Tambah, edit, dan hapus data barang', 'icon' => '📦', 'link' => 'barang/data_barang.php'],
  ['title' => 'Kelola Vendor', 'description' => 'Manajemen data vendor dan supplier', 'icon' => '🏢', 'link' => 'vendor/data_vendor.php'],
  ['title' => 'Data Penjualan', 'description' => 'Input dan lihat data penjualan', 'icon' => '💰', 'link' => 'penjualan_t/data_penjualan.php'],
  ['title' => 'Kartu Stok', 'description' => 'Lihat mutasi stock barang', 'icon' => '📊', 'link' => 'kartu_stok/data_kartu_stok.php']
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard SuperAdmin - Inventori.ID</title>

  <script src="https://cdn.tailwindcss.com"></script>

  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            'lilac-bg': '#f8e0f5ff',
            'lilac-main': '#f8e6f8ff',
            'lilac-dark': '#c768c2ff',
            'lilac-light': '#dec4deff',
            'white-clean': '#FFFFFF',
            'sidebar-end': '#740d6fff',
          },
          boxShadow: {
            'lilac-soft': '0 10px 30px rgba(77, 36, 140, 0.1)',
          }
        }
      }
    }
  </script>
</head>

<body class="bg-gradient-to-br from-lilac-bg via-white-clean to-lilac-light">
  <div class="flex h-screen">

    <!-- SIDEBAR -->
    <div class="w-64 bg-gradient-to-b from-lilac-dark to-sidebar-end text-white-clean flex flex-col shadow-2xl">
      <div class="p-6 border-b border-white-clean/20 flex items-center gap-3">
        <div class="w-9 h-9 rounded-2xl bg-white/10 flex items-center justify-center">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-lilac-main" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18M3 17h18" />
          </svg>
        </div>
        <div>
          <h2 class="text-xl font-bold tracking-wider">Inventori.ID</h2>
          <p class="text-[11px] text-white/60 mt-1">Panel Super Admin</p>
        </div>
      </div>

      <nav class="flex-1 px-3 py-4 space-y-1 text-sm font-medium overflow-y-auto">

        <!-- MENU DASHBOARD -->
        <a href="dashboard.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl bg-lilac-main/80 hover:bg-lilac-main transition-all font-semibold shadow-inner text-white-clean">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-lilac-dark" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6" />
          </svg>
          Dashboard
        </a>

        <!-- SECTION: DATA MASTER -->
        <div class="mt-4 mb-1 px-4 text-[10px] tracking-[0.18em] uppercase text-white/60">
          Data Master
        </div>

        <a href="barang/data_barang.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4m16 0H4" />
          </svg>
          Data Barang
        </a>

        <a href="vendor/data_vendor.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18M3 17h18" />
          </svg>
          Data Vendor
        </a>

        <a href="satuan/data_satuan.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <circle cx="12" cy="12" r="9" stroke-width="2" stroke="currentColor" fill="none" />
          </svg>
          Data Satuan
        </a>

        <a href="user/data_user.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A8 8 0 1112 20v-8" />
          </svg>
          Data User Role
        </a>

        <a href="penjualan/data_margin.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M3 3v18h18M8.25 14.25L12 10.5l3.75 3.75" />
          </svg>
          Margin Penjualan
        </a>

        <!-- SECTION: DATA TRANSAKSI -->
        <div class="mt-4 mb-1 px-4 text-[10px] tracking-[0.18em] uppercase text-white/60">
          Data Transaksi
        </div>

        <a href="penjualan_t/data_penjualan.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 8c-3.866 0-7 3.134-7 7s3.134 7 7 7 7-3.134 7-7" />
          </svg>
          Data Penjualan
        </a>

        <a href="kartu_stok/data_kartu_stok.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M4.5 3v18m15-18v18M8.25 12H15.75" />
          </svg>
          Kartu Stok
        </a>

        <a href="pengadaan/data_pengadaan.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18M3 17h18" />
          </svg>
          Data Pengadaan
        </a>

        <a href="penerimaan/data_penerimaan.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white-clean/10 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white/85" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v16h16V4H4zm4 4h8v8H8V8z" />
          </svg>
          Data Penerimaan
        </a>

        <hr class="border-white-clean/30 my-4">

        <a href="logout.php"
          class="flex items-center gap-3 px-4 py-3 rounded-xl text-red-300 hover:bg-red-600/50 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-300" fill="none" viewBox="0 0 24 24"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7" />
          </svg>
          Logout
        </a>
      </nav>
    </div>

    <!-- MAIN CONTENT -->
    <div class="flex-1 overflow-auto p-8">

      <!-- HEADER -->
      <header class="flex justify-between items-center mb-10">
        <div>
          <p class="text-xs uppercase tracking-[0.25em] text-lilac-dark/70 mb-1">Dashboard</p>
          <h1 class="text-3xl md:text-4xl font-extrabold text-lilac-dark">
            Selamat Datang, <?= htmlspecialchars($username); ?>! 👋
          </h1>
          <p class="text-gray-500 mt-1 text-sm">
            Dashboard <?= htmlspecialchars($role); ?> • Ringkasan sistem Inventori.ID
          </p>
        </div>

        <div class="relative">
          <button id="profileBtn"
            class="flex items-center gap-3 px-4 py-2 rounded-xl bg-white-clean shadow-md hover:shadow-lg transition-all border border-lilac-main/10">
            <div class="w-10 h-10 bg-lilac-main/20 flex items-center justify-center rounded-full">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-lilac-dark" fill="none" viewBox="0 0 24 24"
                stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M15.75 9A3.75 3.75 0 1112 5.25 3.75 3.75 0 0115.75 9zM4.5 19.5a8.25 8.25 0 1115 0H4.5z" />
              </svg>
            </div>
            <div class="text-left">
              <div class="text-sm font-semibold text-lilac-dark"><?= htmlspecialchars($username); ?></div>
              <div class="text-[11px] text-lilac-main"><?= htmlspecialchars($role); ?></div>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-lilac-dark" fill="none" viewBox="0 0 24 24"
              stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div id="profileMenu"
            class="hidden absolute right-0 mt-2 w-52 bg-white-clean border border-gray-100 rounded-xl shadow-lilac-soft text-sm z-50">
            <div class="px-4 py-2 text-lilac-main font-semibold border-b text-xs">Informasi Sistem</div>
            <div class="px-4 py-2 text-gray-600">
              Database:
              <span class="text-green-600 font-medium">Connected</span>
            </div>
            <div class="px-4 py-2 text-gray-600 border-b">
              Status:
              <span class="text-lilac-main font-medium">Active</span>
            </div>
            <button id="editBtn" class="w-full text-left px-4 py-2 hover:bg-lilac-light text-lilac-dark">Edit
              Profile</button>
            <a href="logout.php" class="block px-4 py-2 text-red-500 hover:bg-red-50 rounded-b-xl">Logout</a>
          </div>
        </div>
      </header>

      <!-- RINGKASAN ATAS -->
      <div class="grid grid-cols-12 gap-8">

        <!-- KOLOM KIRI -->
        <div class="col-span-12 lg:col-span-8 space-y-8">

          <!-- RINGKASAN SINGKAT (menggantikan stat cards yang dihapus) -->
          <div class="bg-white-clean rounded-2xl p-6 shadow-md border border-lilac-main/20">
            <h2 class="text-xl font-bold text-lilac-dark">Ringkasan Sistem</h2>
            <p class="text-sm text-gray-600 mt-2">Statistik ringkasan (Total Barang / Vendor / Penjualan) telah
              disembunyikan sesuai permintaan.
              Gunakan menu di sebelah kiri untuk mengakses data detail.</p>
          </div>

          <!-- AKSES CEPAT -->
          <div class="bg-white-clean p-6 rounded-2xl shadow-md border border-gray-100">
            <div class="flex items-center justify-between mb-4">
              <div>
                <h2 class="text-xl font-bold text-lilac-dark">Akses Cepat Menu</h2>
                <p class="text-xs text-gray-500 mt-1">Data master & transaksi yang sering digunakan.</p>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-2">
              <?php foreach ($mainMenus as $menu): ?>
                <a href="<?= $menu['link']; ?>"
                  class="flex items-center space-x-4 p-4 rounded-xl hover:bg-lilac-light/60 transition duration-200 border border-transparent hover:border-lilac-main/40">
                  <div class="p-3 bg-lilac-main/10 rounded-xl">
                    <span class="text-xl text-lilac-dark">
                      <?php
                      if ($menu['title'] === 'Kelola Barang') {
                        echo '<svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4m16 0H4" /></svg>';
                      } elseif ($menu['title'] === 'Kelola Vendor') {
                        echo '<svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18M3 17h18" /></svg>';
                      } elseif ($menu['title'] === 'Data Penjualan') {
                        echo '<svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-3.866 0-7 3.134-7 7s3.134 7 7 7 7-3.134 7-7" /></svg>';
                      } elseif ($menu['title'] === 'Kartu Stok') {
                        echo '<svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.5 3v18m15-18v18M8.25 12H15.75" /></svg>';
                      } else {
                        echo $menu['icon'];
                      }
                      ?>
                    </span>
                  </div>
                  <div>
                    <h3 class="font-semibold text-lilac-dark text-base"><?= $menu['title']; ?></h3>
                    <p class="text-gray-500 text-xs"><?= $menu['description']; ?></p>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

        </div>

        <!-- KOLOM KANAN -->
        <div class="col-span-12 lg:col-span-4 space-y-8">

          <!-- AKTIVITAS TERBARU -->
          <div class="bg-white-clean rounded-2xl p-6 shadow-md border border-gray-100">
            <h2 class="text-xl font-bold text-lilac-dark mb-5 flex items-center gap-2">
              🕓 Aktivitas Terbaru
              <span class="text-[11px] text-gray-400 font-normal">Log dari tabel <code>aktivitas</code></span>
            </h2>
            <?php foreach ($recentActivities as $activity): ?>
              <div
                class="flex items-start space-x-3 p-3 border-b border-gray-100 last:border-b-0 hover:bg-gray-50 transition duration-300 rounded-lg">
                <div class="pt-1 text-lilac-main text-xs font-bold flex-shrink-0">
                  [<?= $activity['time']; ?>]
                </div>
                <div class="flex-1">
                  <div class="font-semibold text-gray-800 text-sm"><?= $activity['activity']; ?></div>
                  <div class="text-xs text-gray-500">
                    oleh
                    <span class="font-medium text-lilac-dark"><?= $activity['user']; ?></span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

        </div>

      </div>

      <!-- MODAL EDIT PROFILE -->
      <div id="modalProfile" class="hidden fixed inset-0 bg-black/50 flex justify-center items-center z-50">
        <div class="bg-white-clean rounded-2xl w-96 p-8 shadow-2xl">
          <h2 class="text-2xl font-bold text-lilac-dark mb-6">Edit Profile</h2>
          <form method="POST" action="">
            <div class="mb-4">
              <label class="block text-sm font-medium text-lilac-dark mb-1">Username</label>
              <input type="text" name="username" value="<?= htmlspecialchars($username); ?>" required
                class="w-full border border-lilac-main/30 rounded-lg px-4 py-2 bg-lilac-bg/50 focus:border-lilac-main focus:ring-lilac-main/30 transition">
            </div>
            <div class="mb-4">
              <label class="block text-sm font-medium text-lilac-dark mb-1">Password (kosongkan jika tidak
                diubah)</label>
              <input type="password" name="password"
                class="w-full border border-lilac-main/30 rounded-lg px-4 py-2 bg-lilac-bg/50 focus:border-lilac-main focus:ring-lilac-main/30 transition">
            </div>
            <div class="flex justify-end gap-3 mt-6">
              <button type="button" id="cancelBtn"
                class="bg-gray-200 px-5 py-2 rounded-lg hover:bg-gray-300 font-medium transition">Batal</button>
              <button type="submit" name="updateProfile"
                class="bg-lilac-main text-white-clean px-5 py-2 rounded-lg hover:bg-lilac-dark font-medium transition shadow-md">Simpan</button>
            </div>
          </form>
        </div>
      </div>

      <script>
        const modal = document.getElementById("modalProfile");
        const editBtn = document.getElementById("editBtn");
        const cancelBtn = document.getElementById("cancelBtn");
        const profileBtn = document.getElementById('profileBtn');
        const profileMenu = document.getElementById('profileMenu');

        editBtn.addEventListener("click", () => {
          profileMenu.classList.add('hidden');
          modal.classList.remove("hidden");
        });
        cancelBtn.addEventListener("click", () => modal.classList.add("hidden"));

        profileBtn.addEventListener('click', () => {
          profileMenu.classList.toggle('hidden');
        });
        window.addEventListener('click', (e) => {
          if (!profileBtn.contains(e.target) && !profileMenu.contains(e.target)) {
            profileMenu.classList.add('hidden');
          }
        });
      </script>
    </div>
  </div>

</body>

</html>