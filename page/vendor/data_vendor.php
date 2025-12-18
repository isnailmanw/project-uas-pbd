<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// SET USER LOGIN (sementara)
$user_id = 1;

// MODE: aktif / all
$mode = isset($_GET['mode']) && $_GET['mode'] === 'aktif' ? 'aktif' : 'all';

$sql = ($mode === 'aktif')
  ? "SELECT *,
        CASE WHEN status_vendor = 1 THEN 'aktif' ELSE 'nonaktif' END AS status_ket
     FROM vendor
     WHERE status_vendor = 1
     ORDER BY idvendor ASC"
  : "SELECT *,
        CASE WHEN status_vendor = 1 THEN 'aktif' ELSE 'nonaktif' END AS status_ket
     FROM vendor
     ORDER BY idvendor ASC";

/**
 * Helper: normalisasi nilai badan_hukum supaya selalu 1 karakter:
 * - 'Y' / 'T' → dipakai apa adanya
 * - 'PT', 'CV', 'UD' → dianggap 'Y' (berbadan hukum)
 * - lainnya → 'T'
 */
function normalizeBadanHukum(string $raw): string
{
  $b = strtoupper(trim($raw));
  if ($b === 'Y' || $b === 'T') {
    return $b;
  }
  if (in_array($b, ['PT', 'CV', 'UD'], true)) {
    return 'Y';
  }
  return 'T';
}

// CREATE
if (isset($_POST['add'])) {
  $nama = trim($_POST['nama'] ?? '');
  $badan_raw = $_POST['badan_hukum'] ?? '';

  if ($nama !== '') {
    $badan = normalizeBadanHukum($badan_raw);

    $stmt = $conn->prepare(
      "INSERT INTO vendor (nama_vendor, badan_hukum, status_vendor)
             VALUES (?, ?, 1)"
    );
    if (!$stmt) {
      die("Prepare gagal: " . $conn->error);
    }

    $stmt->bind_param("ss", $nama, $badan);

    if (!$stmt->execute()) {
      die("Eksekusi gagal: " . $stmt->error);
    }

    $stmt->close();

    logAktivitas($conn, $user_id, "Menambahkan vendor baru: $nama (badan_hukum=$badan)");
  }

  header("Location: data_vendor.php?mode=$mode");
  exit;
}

// UPDATE
if (isset($_POST['update'])) {
  $id = (int) ($_POST['idvendor'] ?? 0);
  $nama = trim($_POST['nama'] ?? '');
  $badan_raw = $_POST['badan_hukum'] ?? '';

  if ($id > 0 && $nama !== '') {
    $badan = normalizeBadanHukum($badan_raw);

    $stmt = $conn->prepare(
      "UPDATE vendor
             SET nama_vendor = ?, badan_hukum = ?
             WHERE idvendor = ?"
    );
    if (!$stmt) {
      die("Prepare gagal (update): " . $conn->error);
    }

    $stmt->bind_param("ssi", $nama, $badan, $id);

    if (!$stmt->execute()) {
      die("Eksekusi gagal (update): " . $stmt->error);
    }

    $stmt->close();

    logAktivitas($conn, $user_id, "Memperbarui vendor: $nama (badan_hukum=$badan)");
  }

  header("Location: data_vendor.php?mode=$mode");
  exit;
}

// TOGGLE
if (isset($_GET['toggle'])) {
  $id = (int) ($_GET['toggle'] ?? 0);
  $statusNow = (int) ($_GET['status'] ?? 0);
  $newStatus = ($statusNow === 1) ? 0 : 1;

  if ($id > 0) {
    $res = $conn->query("SELECT nama_vendor FROM vendor WHERE idvendor = $id");
    $vn = $res && $res->num_rows > 0
      ? $res->fetch_assoc()['nama_vendor']
      : 'Vendor tidak diketahui';
    if ($res instanceof mysqli_result) {
      $res->free();
    }

    $stmt = $conn->prepare("UPDATE vendor SET status_vendor = ? WHERE idvendor = ?");
    if ($stmt) {
      $stmt->bind_param("ii", $newStatus, $id);
      $stmt->execute();
      $stmt->close();
    }

    $aksi = ($newStatus === 1) ? "Mengaktifkan vendor" : "Menonaktifkan vendor";
    logAktivitas($conn, $user_id, "$aksi: $vn");
  }

  header("Location: data_vendor.php?mode=$mode");
  exit;
}

// DELETE
if (isset($_GET['delete'])) {
  $id = (int) ($_GET['delete'] ?? 0);

  if ($id > 0) {
    $res = $conn->query("SELECT nama_vendor FROM vendor WHERE idvendor = $id");
    $vn = $res && $res->num_rows > 0
      ? $res->fetch_assoc()['nama_vendor']
      : 'Vendor tidak diketahui';
    if ($res instanceof mysqli_result) {
      $res->free();
    }

    $stmt = $conn->prepare("DELETE FROM vendor WHERE idvendor = ?");
    if ($stmt) {
      $stmt->bind_param("i", $id);
      $stmt->execute();
      $stmt->close();
    }

    logAktivitas($conn, $user_id, "Menghapus vendor: $vn");
  }

  header("Location: data_vendor.php?mode=$mode");
  exit;
}

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Data Vendor - Inventori.ID</title>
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

      <button onclick="openAddModal()"
        class="px-5 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-xl shadow-lg flex items-center space-x-2">
        <span>➕</span> <span>Tambah Vendor Baru</span>
      </button>
    </div>

    <!-- Title -->
    <h2 class="text-3xl font-bold text-purple-800 mb-6">Data Vendor</h2>

    <!-- Switch -->
    <div class="flex justify-end mb-4 items-center space-x-2">
      <span class="text-gray-600">Semua</span>
      <label class="inline-flex cursor-pointer">
        <input type="checkbox" id="viewSwitch" <?= $mode === 'aktif' ? 'checked' : ''; ?> class="sr-only peer">
        <div class="w-11 h-6 bg-gray-300 rounded-full peer peer-checked:bg-purple-500 transition"></div>
      </label>
      <span class="text-gray-600">Aktif</span>
    </div>

    <script>
      document.addEventListener("DOMContentLoaded", () => {
        document.getElementById("viewSwitch").addEventListener("change", function () {
          window.location.href = "?mode=" + (this.checked ? "aktif" : "all");
        });
      });
    </script>

    <!-- Table -->
    <div class="overflow-x-auto mt-4">
      <table class="w-full border-collapse rounded-xl overflow-hidden">
        <thead class="bg-purple-100 text-purple-900">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Nama Vendor</th>
            <th class="p-3">Badan Hukum</th>
            <?php if ($mode === 'all'): ?>
              <th class="p-3">Status</th>
            <?php endif; ?>
            <th class="p-3 text-center">Aksi</th>
          </tr>
        </thead>

        <tbody class="bg-white">
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr class="border-b hover:bg-purple-50 transition">
              <td class="p-3"><?= $row['idvendor']; ?></td>
              <td class="p-3 font-medium"><?= htmlspecialchars($row['nama_vendor']); ?></td>

              <!-- TAMPILKAN badan_hukum DALAM BENTUK TEKS -->
              <td class="p-3">
                <?= ($row['badan_hukum'] === 'Y')
                  ? 'Berbadan Hukum'
                  : 'Tidak Berbadan Hukum'; ?>
              </td>

              <?php if ($mode === 'all'): ?>
                <td class="p-3">
                  <?= ($row['status_ket'] === 'aktif')
                    ? '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm">Aktif</span>'
                    : '<span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm">Nonaktif</span>'; ?>
                </td>
              <?php endif; ?>

              <td class="p-3 space-x-2 text-center">

                <!-- Toggle -->
                <?php if ($mode === 'all'): ?>
                  <a href="?toggle=<?= $row['idvendor']; ?>&status=<?= $row['status_vendor']; ?>&mode=<?= $mode; ?>" class="px-3 py-1 rounded-lg text-white text-sm shadow
                          <?= ($row['status_vendor'] == 1 ? 'bg-gray-400' : 'bg-green-500'); ?>">
                    <?= ($row['status_vendor'] == 1 ? 'Nonaktifkan' : 'Aktifkan'); ?>
                  </a>
                <?php endif; ?>

                <!-- Edit -->
                <button onclick='openEditModal(
                  <?= $row["idvendor"]; ?>,
                  <?= json_encode($row["nama_vendor"]); ?>,
                  <?= json_encode($row["badan_hukum"]); ?>
                )' class="px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-sm shadow">
                  Edit
                </button>

                <!-- Delete -->
                <a href="?delete=<?= $row['idvendor']; ?>&mode=<?= $mode; ?>"
                  onclick="return confirm('Yakin ingin menghapus vendor ini?')"
                  class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-sm shadow">
                  Hapus
                </a>

              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>

      </table>
    </div>

  </div>

  <!-- ========================== MODAL TAMBAH VENDOR =============================== -->

  <div id="modalAdd" class="modal">
    <div class="bg-white p-6 rounded-2xl shadow-xl w-96 animate-fade">
      <h3 class="text-xl font-bold mb-4 text-purple-700">Tambah Vendor Baru</h3>

      <form method="POST">
        <input type="text" name="nama" placeholder="Nama Vendor" required class="w-full p-2 border rounded-lg mb-3">

        <select name="badan_hukum" class="w-full p-2 border rounded-lg mb-3">
          <option value="Y">Berbadan Hukum (PT/CV/UD/dll)</option>
          <option value="T">Tidak Berbadan Hukum</option>
        </select>

        <div class="flex justify-end space-x-2 mt-4">
          <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-300 rounded-lg">Batal</button>

          <button type="submit" name="add" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg">
            Simpan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ========================== MODAL EDIT VENDOR =============================== -->

  <div id="modalEdit" class="modal">
    <div class="bg-white p-6 rounded-2xl shadow-xl w-96">
      <h3 class="text-xl font-bold mb-4 text-purple-700">Edit Vendor</h3>

      <form method="POST">
        <input type="hidden" name="idvendor" id="edit_idvendor">

        <input type="text" name="nama" id="edit_nama" required class="w-full p-2 border rounded-lg mb-3">

        <select name="badan_hukum" id="edit_badan" class="w-full p-2 border rounded-lg mb-3">
          <option value="Y">Berbadan Hukum (PT/CV/UD/dll)</option>
          <option value="T">Tidak Berbadan Hukum</option>
        </select>

        <div class="flex justify-end space-x-2 mt-4">
          <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded-lg">Batal</button>

          <button type="submit" name="update" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg">
            Update
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function openAddModal() {
      document.getElementById("modalAdd").classList.add("active");
    }
    function closeAddModal() {
      document.getElementById("modalAdd").classList.remove("active");
    }

    function openEditModal(id, nama, badan) {
      document.getElementById("edit_idvendor").value = id;
      document.getElementById("edit_nama").value = nama;

      // badan = 'Y' / 'T' / atau 'PT','CV','UD' → disamakan
      if (badan === 'Y' || badan === 'T') {
        document.getElementById("edit_badan").value = badan;
      } else {
        // kalau dulu sempat tersimpan PT/CV/UD → anggap Y
        document.getElementById("edit_badan").value = 'Y';
      }

      document.getElementById("modalEdit").classList.add("active");
    }
    function closeEditModal() {
      document.getElementById("modalEdit").classList.remove("active");
    }

    // close modal kalau klik di luar
    document.querySelectorAll('.modal').forEach(modal => {
      modal.addEventListener('click', function (e) {
        if (e.target === modal) modal.classList.remove('active');
      });
    });
  </script>

</body>

</html>