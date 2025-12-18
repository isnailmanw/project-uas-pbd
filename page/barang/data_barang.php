<?php
// data_barang.php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// ID User login sementara. Ganti dengan mekanisme otentikasi yang sebenarnya.
$user_id = 1;

// --- Pengaturan Tampilan ---
// Mode tampilan: 'all' (semua) atau 'aktif' (hanya aktif)
$mode = $_GET['mode'] ?? 'all';

// 🧮 Ambil margin aktif (kalau ada) dari tabel margin_penjualan
$marginAktifPersen = null; // misal 10.0 = 10%
$sqlMargin = "
    SELECT persen 
    FROM margin_penjualan
    WHERE status_margin = 1
    ORDER BY created_at DESC
    LIMIT 1
";
$resMargin = $conn->query($sqlMargin);
if ($resMargin && $rowM = $resMargin->fetch_assoc()) {
  $marginAktifPersen = (float) $rowM['persen'];
}
if ($resMargin instanceof mysqli_result) {
  $resMargin->free_result();
}

// Ambil daftar Satuan untuk form
$satuanRes = $conn->query("SELECT idsatuan, nama_satuan FROM satuan ORDER BY nama_satuan ASC");
$satuanList = [];
while ($s = $satuanRes->fetch_assoc()) {
  $satuanList[] = $s;
}
if ($satuanRes instanceof mysqli_result) {
  $satuanRes->free_result();
}

// --- Operasi CRUD ---

// 1. Tambah barang (CREATE)
if (isset($_POST['add'])) {
  $nama = trim($_POST['nama']);
  $idsatuan = (int) $_POST['satuan'];
  $harga = (int) $_POST['harga']; // Harga dasar / HPP
  $jenis = trim($_POST['jenis']); // A / B / C

  if ($nama && $idsatuan > 0 && $harga >= 0 && in_array($jenis, ['A', 'B', 'C', 'D'])) {
    // status_barang default 1 = aktif
    $stmt = $conn->prepare("INSERT INTO barang (nama, idsatuan, harga, jenis, status_barang) VALUES (?, ?, ?, ?, 1)");
    $stmt->bind_param("sids", $nama, $idsatuan, $harga, $jenis);
    $stmt->execute();
    $stmt->close();

    logAktivitas($conn, $user_id, "Menambahkan barang baru: $nama");
  }

  header("Location: data_barang.php?mode=$mode");
  exit;
}

// 2. Update barang (UPDATE)
if (isset($_POST['update'])) {
  $id = (int) $_POST['idbarang'];
  $nama = trim($_POST['nama']);
  $idsatuan = (int) $_POST['satuan'];
  $harga = (int) $_POST['harga'];
  $jenis = trim($_POST['jenis']);

  if ($id > 0 && $nama && $idsatuan > 0 && $harga >= 0 && in_array($jenis, ['A', 'B', 'C', 'D'])) {
    $stmt = $conn->prepare("UPDATE barang SET nama = ?, idsatuan = ?, harga = ?, jenis = ? WHERE idbarang = ?");
    $stmt->bind_param("sidsi", $nama, $idsatuan, $harga, $jenis, $id);
    $stmt->execute();
    $stmt->close();

    logAktivitas($conn, $user_id, "Memperbarui data barang: $nama (ID: $id)");
  }

  header("Location: data_barang.php?mode=$mode");
  exit;
}

// 3. Hapus barang (DELETE)
if (isset($_GET['delete'])) {
  $id = (int) $_GET['delete'];

  if ($id > 0) {
    $res = $conn->query("SELECT nama FROM barang WHERE idbarang = $id");
    $barang = $res->fetch_assoc();
    $namaBarang = $barang['nama'] ?? 'Barang tidak diketahui';
    if ($res instanceof mysqli_result) {
      $res->free_result();
    }

    $stmt = $conn->prepare("DELETE FROM barang WHERE idbarang = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    logAktivitas($conn, $user_id, "Menghapus barang: $namaBarang (ID: $id)");
  }

  header("Location: data_barang.php?mode=$mode");
  exit;
}

// 4. Toggle status (Aktifkan / Nonaktifkan)
if (isset($_GET['toggle'])) {
  $id = (int) $_GET['toggle'];
  $status_current = (int) ($_GET['status'] ?? 0); // 1=Aktif, 0=Nonaktif
  $newStatus = ($status_current == 1) ? 0 : 1;

  if ($id > 0) {
    $res = $conn->query("SELECT nama FROM barang WHERE idbarang = $id");
    $barang = $res->fetch_assoc();
    $namaBarang = $barang['nama'] ?? 'Barang tidak diketahui';
    if ($res instanceof mysqli_result) {
      $res->free_result();
    }

    $stmt = $conn->prepare("UPDATE barang SET status_barang = ? WHERE idbarang = ?");
    $stmt->bind_param("ii", $newStatus, $id);

    if ($stmt->execute()) {
      $statusText = ($newStatus == 1) ? 'Mengaktifkan' : 'Menonaktifkan';
      logAktivitas($conn, $user_id, "$statusText barang: $namaBarang (ID: $id)");
    }
    $stmt->close();
  }

  header("Location: data_barang.php?mode=$mode");
  exit;
}

// --- Ambil Data Tampilan ---
$sql = "
  SELECT
    b.idbarang,
    b.nama         AS nama_barang,
    b.idsatuan,
    s.nama_satuan,
    b.harga,              -- harga dasar / HPP
    b.jenis,
    CASE 
      WHEN b.jenis = 'A' THEN 'Makanan Ringan'
      WHEN b.jenis = 'B' THEN 'Bahan Pokok'
      WHEN b.jenis = 'C' THEN 'Minuman'
      WHEN b.jenis = 'D' THEN 'Alat Tulis'
      ELSE 'Lainnya'
    END AS jenis_barang,
    CASE 
      WHEN b.status_barang = 1 THEN 'Aktif'
      ELSE 'Nonaktif'
    END AS status_ket
  FROM barang b
  JOIN satuan s ON b.idsatuan = s.idsatuan
";

if ($mode === 'aktif') {
  $sql .= " WHERE b.status_barang = 1";
}

$sql .= " ORDER BY b.idbarang ASC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Data Barang - Inventori.ID</title>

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
            'success': '#10b981',
            'warning': '#f59e0b',
            'danger': '#ef4444',
          }
        }
      }
    }
  </script>

  <style>
    .switch {
      position: relative;
      display: inline-block;
      width: 50px;
      height: 26px;
    }

    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #ccc;
      transition: .4s;
      border-radius: 20px;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 20px;
      width: 20px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }

    input:checked+.slider {
      background-color: #a84aa3;
    }

    input:checked+.slider:before {
      transform: translateX(24px);
    }
  </style>
</head>

<body class="font-sans bg-gradient-to-br from-purple-100 to-white text-gray-800">

  <div class="max-w-6xl mx-auto mt-10 bg-white-clean p-8 rounded-3xl shadow-xl border border-lilac-main/30">

    <div class="flex justify-between items-start mb-4">

      <a href="../dashboard.php"
        class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
        <span>Kembali ke Dashboard</span>
      </a>

      <div class="flex flex-col items-end space-y-3">

        <button id="btnAddBarang"
          class="px-5 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl font-semibold flex items-center gap-2 shadow">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2"
            stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m-8-8h16" />
          </svg>
          Tambah Barang Baru
        </button>

        <div class="flex items-center space-x-2 bg-gray-50 px-3 py-1.5 rounded-xl border">
          <span class="text-sm text-gray-600">Semua</span>
          <label class="switch">
            <input type="checkbox" id="viewSwitch" <?= $mode === 'aktif' ? 'checked' : ''; ?>>
            <span class="slider"></span>
          </label>
          <span class="text-sm text-gray-600">Aktif</span>
        </div>
      </div>
    </div>

    <!-- Info margin aktif -->
    <div class="mb-6 p-3 rounded-xl bg-lilac-light/60 text-sm text-gray-700 border border-lilac-main/40">
      <?php if ($marginAktifPersen !== null): ?>
        <p>
          Margin penjualan aktif saat ini:
          <span class="font-semibold text-lilac-dark"><?= number_format($marginAktifPersen, 2); ?>%</span>.<br>
          Harga jual per barang di tabel di bawah ini = <strong>Harga Dasar + (Harga Dasar × margin aktif)</strong>.
        </p>
      <?php else: ?>
        <p class="text-red-700">
          Belum ada margin penjualan yang aktif. Kolom <strong>Harga Jual (dengan Margin)</strong> akan kosong.
        </p>
      <?php endif; ?>
    </div>

    <h2 class="text-3xl font-bold text-lilac-dark mb-4">Data Barang</h2>

    <div class="overflow-x-auto border border-lilac-main/20 rounded-xl shadow">
      <table class="w-full text-sm">
        <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
          <tr>
            <th class="p-3 text-center">ID</th>
            <th class="p-3 text-left">Nama Barang</th>
            <th class="p-3 text-left">Satuan</th>
            <th class="p-3 text-right">Harga Dasar</th>
            <th class="p-3 text-right">Harga Jual (dengan Margin)</th>
            <th class="p-3 text-left">Jenis</th>
            <?php if ($mode === 'all'): ?>
              <th class="p-3 text-center">Status</th>
            <?php endif; ?>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>

        <tbody class="bg-white">
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <?php
              $hargaDasar = (int) $row['harga'];
              if ($marginAktifPersen !== null) {
                $hargaJual = (int) round($hargaDasar + ($hargaDasar * $marginAktifPersen / 100));
              } else {
                $hargaJual = null;
              }
              ?>
              <tr class="border-t hover:bg-lilac-light/40">
                <td class="p-3 text-center"><?= $row['idbarang']; ?></td>
                <td class="p-3 font-semibold"><?= htmlspecialchars($row['nama_barang']); ?></td>
                <td class="p-3"><?= htmlspecialchars($row['nama_satuan']); ?></td>

                <!-- Harga Dasar -->
                <td class="p-3 text-right">
                  Rp<?= number_format($hargaDasar, 0, ',', '.'); ?>
                </td>

                <!-- Harga Jual dengan Margin -->
                <td class="p-3 text-right">
                  <?php if ($hargaJual !== null): ?>
                    Rp<?= number_format($hargaJual, 0, ',', '.'); ?>
                  <?php else: ?>
                    <span class="text-gray-400 text-xs">- tidak ada margin aktif -</span>
                  <?php endif; ?>
                </td>

                <td class="p-3"><?= htmlspecialchars($row['jenis_barang']); ?></td>

                <?php if ($mode === 'all'): ?>
                  <td class="p-3 text-center">
                    <?= (strtolower($row['status_ket']) === 'aktif')
                      ? '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">Aktif</span>'
                      : '<span class="px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-medium">Nonaktif</span>'; ?>
                  </td>
                <?php endif; ?>

                <td class="p-3 text-center space-x-2">

                  <?php if ($mode === 'all'): ?>
                    <?php
                    $is_aktif = (strtolower($row['status_ket']) === 'aktif');
                    $link_class = $is_aktif ? 'bg-red-500 hover:bg-red-600' : 'bg-green-500 hover:bg-green-600';
                    $link_text = $is_aktif ? 'Nonaktifkan' : 'Aktifkan';
                    $status_toggle = $is_aktif ? 1 : 0;
                    ?>
                    <a href="?toggle=<?= $row['idbarang']; ?>&status=<?= $status_toggle; ?>&mode=<?= $mode; ?>"
                      class="px-3 py-1 <?= $link_class; ?> text-white rounded text-xs transition duration-150">
                      <?= $link_text; ?>
                    </a>
                  <?php endif; ?>

                  <button onclick='openEditModal(
                      <?= (int) $row["idbarang"]; ?>,
                      <?= json_encode($row["nama_barang"]); ?>,
                      <?= (int) $row["idsatuan"]; ?>,
                      <?= (int) $row["harga"]; ?>,
                      <?= json_encode($row["jenis"]); ?>
                    )'
                    class="px-3 py-1 bg-yellow-500 hover:bg-yellow-600 text-white rounded text-xs transition duration-150">
                    Edit
                  </button>

                  <a href="?delete=<?= $row['idbarang']; ?>&mode=<?= $mode; ?>"
                    onclick="return confirm('Yakin hapus data barang: <?= htmlspecialchars($row['nama_barang']); ?>? Tindakan ini tidak dapat dibatalkan!')"
                    class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded text-xs transition duration-150">
                    Hapus
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="<?= ($mode === 'all') ? 8 : 7; ?>" class="p-5 text-center text-gray-500">
                Tidak ada data barang yang ditemukan.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- MODAL FORM TAMBAH / EDIT -->
  <div id="modalForm" class="fixed inset-0 bg-black/50 flex items-center justify-center p-4 hidden z-50">
    <div class="bg-white w-full max-w-lg p-6 rounded-xl shadow-2xl transform transition-all scale-100 opacity-100">
      <h2 id="modalTitle" class="text-2xl font-bold text-lilac-dark mb-6">Tambah Barang Baru</h2>

      <form id="barangForm" method="POST" class="grid grid-cols-2 gap-4">
        <input type="hidden" name="idbarang" id="idbarang">

        <div class="col-span-2">
          <label for="nama" class="block text-sm font-medium text-gray-700 mb-1">Nama Barang</label>
          <input type="text" name="nama" id="nama"
            class="w-full p-2 border border-gray-300 rounded-lg focus:ring-lilac-dark focus:border-lilac-dark" required>
        </div>

        <div>
          <label for="satuan" class="block text-sm font-medium text-gray-700 mb-1">Satuan</label>
          <select name="satuan" id="satuan"
            class="w-full p-2 border border-gray-300 rounded-lg focus:ring-lilac-dark focus:border-lilac-dark" required>
            <option value="">-- Pilih Satuan --</option>
            <?php foreach ($satuanList as $s): ?>
              <option value="<?= $s['idsatuan']; ?>">
                <?= htmlspecialchars($s['nama_satuan']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="harga" class="block text-sm font-medium text-gray-700 mb-1">Harga Dasar (Rp)</label>
          <input type="number" name="harga" id="harga" min="0" step="1"
            class="w-full p-2 border border-gray-300 rounded-lg focus:ring-lilac-dark focus:border-lilac-dark" required>
        </div>

        <div class="col-span-2">
          <label for="jenis" class="block text-sm font-medium text-gray-700 mb-1">Jenis</label>
          <select name="jenis" id="jenis"
            class="w-full p-2 border border-gray-300 rounded-lg focus:ring-lilac-dark focus:border-lilac-dark" required>
            <option value="A">A - Makanan Ringan</option>
            <option value="B">B - Bahan Pokok</option>
            <option value="C">C - Minuman</option>
            <option value="D">D - Alat Tulis</option>
          </select>
        </div>

        <div class="col-span-2 flex justify-end gap-3 pt-6 border-t mt-4">
          <button type="button" id="btnCancel"
            class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-lg font-medium transition duration-150">
            Batal
          </button>
          <button type="submit" id="btnSubmit" name="add"
            class="px-4 py-2 bg-lilac-dark hover:bg-lilac-dark/90 text-white rounded-lg font-medium transition duration-150">
            Tambah Barang
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const modal = document.getElementById('modalForm');
    const modalTitle = document.getElementById('modalTitle');
    const btnSubmit = document.getElementById('btnSubmit');
    const barangForm = document.getElementById('barangForm');

    function showModal() {
      modal.classList.remove('hidden');
    }

    function hideModal() {
      modal.classList.add('hidden');
    }

    function resetForm() {
      barangForm.reset();
      document.getElementById('idbarang').value = '';
      modalTitle.innerText = 'Tambah Barang Baru';
      btnSubmit.innerText = 'Tambah Barang';
      btnSubmit.name = 'add';
    }

    function openEditModal(id, nama, idsatuan, harga, jenis) {
      document.getElementById('idbarang').value = id;
      document.getElementById('nama').value = nama;
      document.getElementById('satuan').value = idsatuan;
      document.getElementById('harga').value = parseInt(harga);
      document.getElementById('jenis').value = jenis;

      modalTitle.innerText = 'Edit Barang (ID: ' + id + ')';
      btnSubmit.innerText = 'Update Barang';
      btnSubmit.name = 'update';

      showModal();
    }

    document.getElementById('btnAddBarang').onclick = () => {
      resetForm();
      showModal();
    };

    document.getElementById('btnCancel').onclick = hideModal;

    modal.onclick = function (e) {
      if (e.target === modal) hideModal();
    };

    document.getElementById('viewSwitch').onchange = function () {
      window.location.href = 'data_barang.php?mode=' + (this.checked ? 'aktif' : 'all');
    };
  </script>

</body>

</html>