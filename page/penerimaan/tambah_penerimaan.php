<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

$user_id = 1; // sementara (ganti dengan session user login)
logAktivitas($conn, $user_id, 'Halaman Tambah Penerimaan Dibuka (multi-barang)');

// =========================
// 1. Ambil daftar pengadaan berstatus Pending
// =========================
$pengadaan_sql = "
    SELECT idpengadaan, timestamp AS tanggal_pengadaan, total_nilai
    FROM pengadaan
    WHERE status_pengadaan = 'P'      -- P = Pending
    ORDER BY idpengadaan DESC
";
$pengadaan = $conn->query($pengadaan_sql);
if (!$pengadaan) {
    die("Error Query Pengadaan: " . $conn->error);
}

// =========================
// 2. Jika pengadaan dipilih → ambil detail_pengadaan + qty_sudah_diterima
// =========================
$selected_pengadaan = null;
$detail_rows = [];

if (isset($_GET['idpengadaan']) && is_numeric($_GET['idpengadaan'])) {
    $selected_pengadaan = (int) $_GET['idpengadaan'];

    $detail_sql = "
        SELECT 
            dp.iddetail_pengadaan,
            dp.idbarang,
            b.nama AS nama_barang,
            dp.jumlah AS qty_dipesan,
            dp.harga_satuan AS harga_pesan,
            COALESCE((
                SELECT SUM(dp2.jumlah_terima)
                FROM detail_penerimaan dp2
                JOIN penerimaan p2 ON dp2.idpenerimaan = p2.idpenerimaan
                WHERE p2.idpengadaan = dp.idpengadaan
                  AND dp2.idbarang   = dp.idbarang
            ), 0) AS qty_sudah_diterima
        FROM detail_pengadaan dp
        JOIN barang b ON dp.idbarang = b.idbarang
        WHERE dp.idpengadaan = {$selected_pengadaan}
        ORDER BY dp.iddetail_pengadaan ASC
    ";

    $detail_res = $conn->query($detail_sql);
    if (!$detail_res) {
        die("Error Query Detail Pengadaan: " . $conn->error);
    }

    while ($row = $detail_res->fetch_assoc()) {
        $qty_dipesan = (int) $row['qty_dipesan'];
        $qty_sudah_diterima = (int) $row['qty_sudah_diterima'];
        $qty_sisa = max(0, $qty_dipesan - $qty_sudah_diterima);

        $row['qty_sisa'] = $qty_sisa;
        $detail_rows[] = $row;
    }
    if ($detail_res instanceof mysqli_result) {
        $detail_res->free_result();
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tambah Penerimaan - Inventori.ID</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-br from-purple-100 to-white text-gray-800">
    <div class="max-w-6xl mx-auto p-6">

        <div class="bg-white rounded-3xl shadow-xl border border-purple-200 p-6">

            <!-- Header: judul + tombol kembali -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-purple-800">Tambah Penerimaan</h1>
                    <p class="text-sm text-gray-600 mt-1">
                        Pilih pengadaan, lalu isi jumlah barang yang diterima dalam satu penerimaan.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 justify-end">
                    <a href="data_penerimaan.php"
                        class="inline-flex items-center px-4 py-2 rounded-xl bg-purple-700 hover:bg-purple-500 text-white text-sm font-semibold shadow-md transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 18l-6-6 6-6" />
                        </svg>
                        Kembali ke Data Penerimaan
                    </a>

                    <a href="../dashboard.php"
                        class="inline-flex items-center px-4 py-2 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium shadow-sm transition">
                        Dashboard
                    </a>
                </div>
            </div>

            <!-- BAGIAN 1: Pilih Pengadaan -->
            <div class="bg-purple-50 border border-purple-200 rounded-2xl p-4 mb-6">
                <form method="GET" id="form-pengadaan" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Pilih Pengadaan (status Pending)
                        </label>
                        <select name="idpengadaan" id="select-pengadaan"
                            onchange="document.getElementById('form-pengadaan').submit()"
                            class="w-full border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-purple-400">
                            <option value="">-- Pilih Pengadaan --</option>
                            <?php if ($pengadaan && $pengadaan->num_rows > 0): ?>
                                <?php while ($row = $pengadaan->fetch_assoc()): ?>
                                    <?php
                                    $tid = $row['idpengadaan'];
                                    $tgl = $row['tanggal_pengadaan'];
                                    $total = isset($row['total_nilai']) ? (int) $row['total_nilai'] : 0;
                                    ?>
                                    <option value="<?= $tid; ?>" <?= ($selected_pengadaan === (int) $tid) ? 'selected' : ''; ?>>
                                        #<?= $tid; ?> - <?= htmlspecialchars($tgl); ?>
                                        (Rp<?= number_format($total, 0, ',', '.'); ?>)
                                    </option>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <option value="">(Tidak ada pengadaan Pending)</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Tanggal Penerimaan
                        </label>
                        <input type="datetime-local" form="form-penerimaan" name="tanggal_penerimaan"
                            id="tanggal_penerimaan"6
                            class="w-full border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-purple-400"
                            value="<?= date('Y-m-d\TH:i'); ?>">
                        <p class="text-[11px] text-gray-500 mt-1">
                            Dalam satu penerimaan, semua barang memakai tanggal ini.
                        </p>
                    </div>
                </form>
            </div>

            <!-- BAGIAN 2: Form Penerimaan Multi-Barang -->
            <?php if ($selected_pengadaan !== null): ?>

                <?php if (!empty($detail_rows)): ?>

                    <form method="POST" action="proses_tambah_penerimaan.php" id="form-penerimaan" class="space-y-4">

                        <input type="hidden" name="idpengadaan" value="<?= $selected_pengadaan; ?>">

                        <div class="text-xs text-gray-600 mb-2">
                            <p>
                                Pengadaan #<?= $selected_pengadaan; ?> memiliki <?= count($detail_rows); ?> item.
                                Kolom <strong>Qty Sisa</strong> = Qty Dipesan − Qty yang sudah pernah diterima.
                                Isi <strong>Qty Diterima Sekarang</strong> sesuai barang yang datang.
                            </p>
                        </div>

                        <div class="overflow-x-auto border border-purple-100 rounded-2xl shadow-sm bg-white">
                            <table class="min-w-full text-sm">
                                <thead class="bg-purple-100/70 text-purple-800 font-semibold">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Barang</th>
                                        <th class="px-3 py-2 text-center">Qty Dipesan</th>
                                        <th class="px-3 py-2 text-center">Qty Sudah Diterima</th>
                                        <th class="px-3 py-2 text-center">Qty Sisa</th>
                                        <th class="px-3 py-2 text-center">Qty Diterima Sekarang</th>
                                        <th class="px-3 py-2 text-right">Harga Pesan</th>
                                        <th class="px-3 py-2 text-right">Harga Terima</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($detail_rows as $d): ?>
                                        <?php
                                        $qty_dipesan = (int) $d['qty_dipesan'];
                                        $qty_sudah_diterima = (int) $d['qty_sudah_diterima'];
                                        $qty_sisa = (int) $d['qty_sisa'];
                                        $harga_pesan = (int) $d['harga_pesan'];

                                        $default_qty_terima = $qty_sisa > 0 ? $qty_sisa : 0;
                                        ?>
                                        <tr class="border-t hover:bg-purple-50/60 transition">
                                            <td class="px-3 py-2">
                                                <div class="font-semibold text-gray-800">
                                                    <?= htmlspecialchars($d['nama_barang']); ?>
                                                </div>
                                                <div class="text-[11px] text-gray-500">
                                                    ID Detail Pengadaan: <?= (int) $d['iddetail_pengadaan']; ?>
                                                </div>

                                                <input type="hidden" name="iddetail_pengadaan[]"
                                                    value="<?= (int) $d['iddetail_pengadaan']; ?>">
                                            </td>

                                            <td class="px-3 py-2 text-center">
                                                <?= $qty_dipesan; ?>
                                            </td>

                                            <td class="px-3 py-2 text-center">
                                                <?= $qty_sudah_diterima; ?>
                                            </td>

                                            <td
                                                class="px-3 py-2 text-center font-medium <?= $qty_sisa > 0 ? 'text-emerald-700' : 'text-gray-500'; ?>">
                                                <?= $qty_sisa; ?>
                                            </td>

                                            <td class="px-3 py-2 text-center">
                                                <?php if ($qty_sisa > 0): ?>
                                                    <input type="number" name="qty_terima[]" min="0" max="<?= $qty_sisa; ?>"
                                                        value="<?= $default_qty_terima; ?>"
                                                        class="w-20 border rounded-lg px-2 py-1 text-sm text-center focus:outline-none focus:ring-2 focus:ring-purple-300">
                                                <?php else: ?>
                                                    <input type="number" name="qty_terima[]" min="0" max="0" value="0"
                                                        class="w-20 border rounded-lg px-2 py-1 text-sm text-center text-gray-400 bg-gray-50"
                                                        readonly>
                                                <?php endif; ?>
                                            </td>

                                            <td class="px-3 py-2 text-right">
                                                Rp<?= number_format($harga_pesan, 0, ',', '.'); ?>
                                            </td>

                                            <td class="px-3 py-2 text-right">
                                                <input type="number" name="harga_terima[]" min="0" value="<?= $harga_pesan; ?>"
                                                    class="w-28 border rounded-lg px-2 py-1 text-sm text-right focus:outline-none focus:ring-2 focus:ring-purple-300">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mt-4">
                            <div class="text-xs text-gray-500">
                                <p>
                                    Baris dengan <strong>Qty Sisa = 0</strong> artinya sudah pernah diterima penuh.
                                    Backend boleh mengabaikan baris yang <strong>Qty Diterima Sekarang = 0</strong>.
                                </p>
                            </div>

                            <div class="flex gap-3 justify-end">
                                <a href="tambah_penerimaan.php"
                                    class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-sm hover:bg-gray-50 transition">
                                    Reset / Pilih Pengadaan Lain
                                </a>

                                <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-purple-700 hover:bg-purple-500 text-white text-sm font-semibold shadow-md transition"
                                    onclick="return confirm('Proses penerimaan untuk pengadaan #<?= $selected_pengadaan; ?>?');">
                                    Proses Penerimaan
                                </button>
                            </div>
                        </div>
                    </form>

                <?php else: ?>
                    <div class="p-4 rounded-xl bg-yellow-50 border border-yellow-200 text-sm text-yellow-800">
                        Pengadaan #<?= $selected_pengadaan; ?> belum memiliki detail barang,
                        atau semua barang sudah diterima penuh.
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <p class="text-sm text-gray-600">
                    Silakan pilih pengadaan terlebih dahulu untuk mengisi penerimaan barang.
                </p>
            <?php endif; ?>

        </div>
    </div>

</body>

</html>