<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// User login sementara
$user_id = 1;

// Mode tampilan (all / aktif)
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'aktif') ? 'aktif' : 'all';

// ---- CRUD ---- //

// Tambah satuan
if (isset($_POST['add'])) {
  $nama = trim($_POST['nama']);

  if ($nama !== '') {
    // status_satuan: 'A' = Aktif, 'N' = Nonaktif (boleh kamu sesuaikan)
    $stmt = $conn->prepare("INSERT INTO satuan (nama_satuan, status_satuan) VALUES (?, 'A')");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $stmt->close();

    logAktivitas($conn, $user_id, "Menambahkan satuan: $nama");
  }

  header("Location: data_satuan.php?mode={$mode}");
  exit;
}

// Update satuan
if (isset($_POST['update'])) {
  $id = isset($_POST['idsatuan']) ? (int) $_POST['idsatuan'] : 0;
  $nama = trim($_POST['nama']);

  if ($id > 0 && $nama !== '') {
    $stmt = $conn->prepare("UPDATE satuan SET nama_satuan = ? WHERE idsatuan = ?");
    $stmt->bind_param("si", $nama, $id);
    $stmt->execute();
    $stmt->close();

    logAktivitas($conn, $user_id, "Mengubah satuan ID {$id} menjadi: {$nama}");
  }

  header("Location: data_satuan.php?mode={$mode}");
  exit;
}

// Toggle status aktif / nonaktif
if (isset($_GET['toggle'])) {
  $id = (int) $_GET['toggle'];
  $statusNow = isset($_GET['status']) ? (int) $_GET['status'] : 0; // 1=aktif, 0=nonaktif

  // Ambil nama & status sekarang
  $res = $conn->query("SELECT nama_satuan, status_satuan FROM satuan WHERE idsatuan = {$id}");
  $row = $res ? $res->fetch_assoc() : null;

  if ($row) {
    $namaSatuan = $row['nama_satuan'];
    $statusBaruCh = ($statusNow === 1) ? 'N' : 'A';  // kalau tadinya aktif → N, kalau nonaktif → A

    $stmt = $conn->prepare("UPDATE satuan SET status_satuan = ? WHERE idsatuan = ?");
    $stmt->bind_param("si", $statusBaruCh, $id);
    $stmt->execute();
    $stmt->close();

    $aksi = ($statusBaruCh === 'A') ? 'Mengaktifkan' : 'Menonaktifkan';
    logAktivitas($conn, $user_id, "{$aksi} satuan: {$namaSatuan} (ID: {$id})");
  }

  header("Location: data_satuan.php?mode={$mode}");
  exit;
}

// Hapus satuan
if (isset($_GET['delete'])) {
  $id = (int) $_GET['delete'];

  $res = $conn->query("SELECT nama_satuan FROM satuan WHERE idsatuan = {$id}");
  $row = $res ? $res->fetch_assoc() : null;
  $namaSatuan = $row['nama_satuan'] ?? 'Satuan tidak diketahui';

  $stmt = $conn->prepare("DELETE FROM satuan WHERE idsatuan = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->close();

  logAktivitas($conn, $user_id, "Menghapus satuan: {$namaSatuan} (ID: {$id})");

  header("Location: data_satuan.php?mode={$mode}");
  exit;
}

// ---- AMBIL DATA UNTUK TABEL ---- //
$sql = "
    SELECT
        idsatuan,
        nama_satuan,
        status_satuan,
        CASE
            WHEN status_satuan = 'A' THEN 'Aktif'
            ELSE 'Nonaktif'
        END AS status_ket
    FROM satuan
";

if ($mode === 'aktif') {
  $sql .= " WHERE status_satuan = 'A'";
}

$sql .= " ORDER BY idsatuan ASC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <title>Data Satuan - Inventori.ID</title>

  <script src="https://cdn.tailwindcss.com"></script>

  <style>
    body {
      background: linear-gradient(180deg, #ffe6f4, #f3e8ff);
      font-family: 'Inter', sans-serif;
    }

    .card {
      background: white;
      border-radius: 24px;
      padding: 32px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
      border: 1px solid #f3d0ff;
    }

    .modal {
      position: fixed;
      inset: 0;
      display: none;
      background: rgba(0, 0, 0, 0.35);
      backdrop-filter: blur(4px);
      justify-content: center;
      align-items: center;
      z-index: 50;
    }

    .modal.active {
      display: flex;
    }
  </style>
</head>

<body>

  <div class="max-w-5xl mx-auto mt-10 card">

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <a href="../dashboard.php"
        class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-sm font-medium shadow">
        ⬅ Kembali ke Dashboard
      </a>

      <button type="button" onclick="openAddModal()"
        class="px-5 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-xl shadow-lg flex items-center space-x-2">
        <span>➕</span> <span>Tambah Satuan Baru</span>
      </button>
    </div>

    <h2 class="text-3xl font-bold text-purple-800 mb-6">📏 Data Satuan</h2>

    <!-- Switch Mode -->
    <div class="flex justify-end mb-4 items-center space-x-2">
      <span class="text-gray-600">Semua</span>
      <label class="inline-flex cursor-pointer items-center">
        <input type="checkbox" id="viewSwitch" <?= $mode === 'aktif' ? 'checked' : ''; ?> class="sr-only peer" />
        <div class="w-11 h-6 bg-gray-300 rounded-full peer-checked:bg-purple-500 transition"></div>
      </label>
      <span class="text-gray-600">Aktif</span>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto mt-4">
      <table class="w-full border-collapse rounded-xl overflow-hidden">
        <thead class="bg-purple-100 text-purple-900">
          <tr>
            <th class="p-3 text-left">ID</th>
            <th class="p-3 text-left">Nama Satuan</th>
            <?php if ($mode === 'all'): ?>
              <th class="p-3 text-left">Status</th>
            <?php endif; ?>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>

        <tbody class="bg-white">
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <?php $isAktif = ($row['status_satuan'] === 'A'); ?>
              <tr class="border-b hover:bg-purple-50 transition">
                <td class="p-3 font-medium"><?= $row['idsatuan']; ?></td>
                <td class="p-3"><?= htmlspecialchars($row['nama_satuan']); ?></td>

                <?php if ($mode === 'all'): ?>
                  <td class="p-3">
                    <?= $isAktif
                      ? '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs">Aktif</span>'
                      : '<span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-xs">Nonaktif</span>'; ?>
                  </td>
                <?php endif; ?>

                <td class="p-3 text-center space-x-2">

                  <?php if ($mode === 'all'): ?>
                    <a href="?toggle=<?= $row['idsatuan']; ?>&status=<?= $isAktif ? 1 : 0; ?>&mode=<?= $mode; ?>" class="inline-block px-3 py-1 rounded-lg text-white text-xs shadow
                        <?= $isAktif ? 'bg-gray-400 hover:bg-gray-500' : 'bg-green-500 hover:bg-green-600'; ?>">
                      <?= $isAktif ? 'Nonaktifkan' : 'Aktifkan'; ?>
                    </a>
                  <?php endif; ?>

                  <button type="button"
                    onclick='openEditModal(<?= (int) $row["idsatuan"]; ?>, <?= json_encode($row["nama_satuan"]); ?>)'
                    class="inline-block px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-xs shadow">
                    Edit
                  </button>

                  <a href="?delete=<?= $row['idsatuan']; ?>&mode=<?= $mode; ?>"
                    onclick="return confirm('Hapus satuan ini?')"
                    class="inline-block px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs shadow">
                    Hapus
                  </a>

                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="<?= ($mode === 'all') ? 4 : 3; ?>" class="p-4 text-center text-gray-500">
                Belum ada data satuan.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- MODAL TAMBAH -->
  <div id="modalAdd" class="modal">
    <div class="bg-white p-6 rounded-2xl shadow-xl w-96">
      <h3 class="text-xl font-bold text-purple-700 mb-4">Tambah Satuan Baru</h3>

      <form method="POST">
        <input type="text" name="nama" placeholder="Nama Satuan" required class="w-full p-2 border rounded-lg mb-3" />

        <div class="flex justify-end space-x-2">
          <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-300 rounded-lg">
            Batal
          </button>
          <button type="submit" name="add" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg">
            Simpan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL EDIT -->
  <div id="modalEdit" class="modal">
    <div class="bg-white p-6 rounded-2xl shadow-xl w-96">
      <h3 class="text-xl font-bold text-purple-700 mb-4">Edit Satuan</h3>

      <form method="POST">
        <input type="hidden" name="idsatuan" id="edit_idsatuan" />

        <input type="text" name="nama" id="edit_nama" required class="w-full p-2 border rounded-lg mb-3" />

        <div class="flex justify-end space-x-2">
          <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded-lg">
            Batal
          </button>
          <button type="submit" name="update" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg">
            Update
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // switch mode
    document.getElementById('viewSwitch').addEventListener('change', function () {
      window.location.href = 'data_satuan.php?mode=' + (this.checked ? 'aktif' : 'all');
    });

    function openAddModal() {
      document.getElementById('modalAdd').classList.add('active');
    }
    function closeAddModal() {
      document.getElementById('modalAdd').classList.remove('active');
    }

    function openEditModal(id, nama) {
      document.getElementById('edit_idsatuan').value = id;
      document.getElementById('edit_nama').value = nama;
      document.getElementById('modalEdit').classList.add('active');
    }
    function closeEditModal() {
      document.getElementById('modalEdit').classList.remove('active');
    }

    // klik area gelap untuk nutup modal
    document.querySelectorAll('.modal').forEach(modal => {
      modal.addEventListener('click', function (e) {
        if (e.target === modal) modal.classList.remove('active');
      });
    });
  </script>

</body>

</html>