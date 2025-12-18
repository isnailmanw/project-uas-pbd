<?php
session_start();

require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// sementara hardcode user login
$user_id = 1;

// log halaman dibuka
logAktivitas($conn, $user_id, 'Halaman Tambah Penjualan Dibuka (multi barang + margin)');

// inisialisasi keranjang di session
if (!isset($_SESSION['cart_penjualan'])) {
    $_SESSION['cart_penjualan'] = [];
}

// 🔹 Ambil margin aktif sekali di awal (kalau ada)
$marginAktifPersen = null;
$sqlMargin = "
    SELECT persen 
    FROM margin_penjualan
    WHERE status_margin = 1
    ORDER BY created_at DESC
    LIMIT 1
";
$resMargin = $conn->query($sqlMargin);
if ($resMargin && $rowM = $resMargin->fetch_assoc()) {
    $marginAktifPersen = (float) $rowM['persen']; // misal 10.0 = 10%
}
if ($resMargin instanceof mysqli_result) {
    $resMargin->free_result();
}

/**
 * DETEKSI KOLom NAMA PADA TABEL SATUAN
 * Cari kolom yang umum: 'nama', 'nama_satuan', 'satuan'
 * Jika tabel atau kolom tidak ada, kita fallback ke string '-' dan tidak melakukan JOIN.
 */
$satuan_table_exists = false;
$satuan_col_name = null;
$res = $conn->query("SHOW TABLES LIKE 'satuan'");
if ($res && $res->num_rows > 0) {
    $satuan_table_exists = true;
    $cols = $conn->query("SHOW COLUMNS FROM satuan");
    if ($cols) {
        while ($c = $cols->fetch_assoc()) {
            $f = strtolower($c['Field']);
            if (in_array($f, ['nama', 'nama_satuan', 'satuan'])) {
                $satuan_col_name = $c['Field'];
                break;
            }
        }
        $cols->free_result();
    }
}

/**
 * Build bagian SELECT untuk nama satuan dan JOIN jika memungkinkan
 */
if ($satuan_table_exists && $satuan_col_name !== null) {
    $select_satuan = "s.`" . $satuan_col_name . "` AS nama_satuan";
    $join_satuan = "LEFT JOIN satuan s ON b.idsatuan = s.idsatuan";
} else {
    // fallback: tidak ada tabel/kolom satuan atau kolom tak dikenali
    $select_satuan = "'' AS nama_satuan";
    $join_satuan = ""; // tidak melakukan JOIN
}

// Ambil daftar barang aktif + stok terakhir (menggunakan tabel barang langsung)
$sql_barang = "
    SELECT
        b.idbarang,
        b.nama AS nama_barang,
        {$select_satuan},
        b.harga,
        IFNULL((
            SELECT ks.stock
            FROM kartu_stok ks
            WHERE ks.idbarang = b.idbarang
            ORDER BY ks.created_at DESC, ks.idkartu_stok DESC
            LIMIT 1
        ), 0) AS stock_akhir
    FROM barang b
    {$join_satuan}
    WHERE (b.is_active = 1 OR b.is_active IS NULL)
    ORDER BY b.nama ASC
";

// Jika kolom is_active tidak ada di barang, hapus klausa WHERE secara otomatis
$resCheck = $conn->query("SHOW COLUMNS FROM barang LIKE 'is_active'");
if ($resCheck && $resCheck->num_rows === 0) {
    // hilangkan "WHERE (b.is_active = 1 OR b.is_active IS NULL)"
    $sql_barang = str_replace("WHERE (b.is_active = 1 OR b.is_active IS NULL)", "", $sql_barang);
}

$barang_result = $conn->query($sql_barang);
if (!$barang_result) {
    die("Error mengambil data barang: " . $conn->error);
}

// Pesan
$success_message = null;
$error_message = null;

// Handle aksi POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ========== 1. TAMBAH ITEM KE KERANJANG ========== */
    if ($action === 'add_item') {
        $idbarang = isset($_POST['idbarang']) ? (int) $_POST['idbarang'] : 0;
        $jumlah = isset($_POST['jumlah']) ? (int) $_POST['jumlah'] : 0;

        if ($idbarang <= 0 || $jumlah <= 0) {
            $error_message = "Pilih barang dan isi jumlah dengan benar.";
        } else {
            // Siapkan dynamic SELECT untuk prepared statement (sama logika seperti di atas)
            if ($satuan_table_exists && $satuan_col_name !== null) {
                $select_satuan_stmt = "s.`" . $satuan_col_name . "` AS nama_satuan";
                $join_satuan_stmt = "LEFT JOIN satuan s ON b.idsatuan = s.idsatuan";
            } else {
                $select_satuan_stmt = "'' AS nama_satuan";
                $join_satuan_stmt = "";
            }

            $stmt_sql = "
                SELECT
                    b.idbarang,
                    b.nama AS nama_barang,
                    {$select_satuan_stmt},
                    b.harga,
                    IFNULL((
                        SELECT ks.stock
                        FROM kartu_stok ks
                        WHERE ks.idbarang = b.idbarang
                        ORDER BY ks.created_at DESC, ks.idkartu_stok DESC
                        LIMIT 1
                    ), 0) AS stock_akhir
                FROM barang b
                {$join_satuan_stmt}
                WHERE b.idbarang = ?
                LIMIT 1
            ";

            $stmt = $conn->prepare($stmt_sql);
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("i", $idbarang);
            $stmt->execute();
            $res = $stmt->get_result();
            $barang = $res->fetch_assoc();
            $stmt->close();

            if (!$barang) {
                $error_message = "Barang tidak ditemukan atau tidak aktif.";
            } else {
                // cek stok cukup nggak (opsional tapi enak)
                if ($barang['stock_akhir'] < $jumlah) {
                    $error_message = "Stok tidak mencukupi. Stok tersisa: " . (int) $barang['stock_akhir'];
                } else {
                    $hargaDasar = (int) $barang['harga'];

                    // 🔹 Hitung harga jual pakai margin aktif (kalau ada)
                    if ($marginAktifPersen !== null) {
                        $hargaJual = (int) round($hargaDasar * (1 + $marginAktifPersen / 100));
                    } else {
                        // fallback: kalau tidak ada margin aktif, pakai harga dasar
                        $hargaJual = $hargaDasar;
                    }

                    // cek apakah barang sudah ada di cart → kalau ada, tambahkan qty
                    $found = false;
                    foreach ($_SESSION['cart_penjualan'] as &$item) {
                        if ($item['idbarang'] == $idbarang) {
                            $item['jumlah'] += $jumlah;
                            $item['subtotal'] = $item['harga_satuan'] * $item['jumlah']; // harga_satuan = harga jual
                            $found = true;
                            break;
                        }
                    }
                    unset($item);

                    if (!$found) {
                        $_SESSION['cart_penjualan'][] = [
                            'idbarang' => (int) $barang['idbarang'],
                            'nama_barang' => $barang['nama_barang'],
                            'nama_satuan' => ($barang['nama_satuan'] ?? '-'),
                            'harga_satuan' => $hargaJual, // 🔹 harga jual (sudah kena margin)
                            'jumlah' => $jumlah,
                            'subtotal' => $hargaJual * $jumlah,
                        ];
                    }

                    $success_message = "Barang berhasil ditambahkan ke daftar penjualan.";
                }
            }
        }

        // hindari resubmit form kalau di-refresh
        header("Location: tambah_penjualan.php");
        exit;
    }

    /* ========== 2. HAPUS SATU ITEM DARI KERANJANG ========== */
    if ($action === 'remove_item') {
        $index = isset($_POST['index']) ? (int) $_POST['index'] : -1;
        if ($index >= 0 && isset($_SESSION['cart_penjualan'][$index])) {
            array_splice($_SESSION['cart_penjualan'], $index, 1);
        }
        header("Location: tambah_penjualan.php");
        exit;
    }

    /* ========== 3. PROSES PENJUALAN (1 header + banyak detail, harga jual pakai margin) ========== */
    if ($action === 'proses_penjualan') {
        if (empty($_SESSION['cart_penjualan'])) {
            $error_message = "Daftar penjualan masih kosong. Tambahkan barang terlebih dahulu.";
        } else {

            try {
                // mulai transaksi
                $conn->begin_transaction();

                // 1) Insert header penjualan dulu (subtotal, ppn, total = 0 dulu)
                $stmt = $conn->prepare("
                    INSERT INTO penjualan (created_at, subtotal_nilai, ppn, total_nilai, iduser, idmargin_penjualan)
                    VALUES (NOW(), 0, 0, 0, ?, NULL)
                ");
                $stmt->bind_param("i", $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal insert penjualan: " . $stmt->error);
                }
                $idpenjualan_baru = $stmt->insert_id;
                $stmt->close();

                $subtotal_all = 0;

                // 2) Loop setiap item di keranjang → insert ke detail_penjualan
                foreach ($_SESSION['cart_penjualan'] as $item) {
                    $idbarang = $item['idbarang'];
                    $jumlah = $item['jumlah'];
                    $hargaJual = $item['harga_satuan']; // sudah harga jual (kena margin)
                    $subtotalItem = $item['subtotal'];

                    // insert ke detail_penjualan
                    $stmt = $conn->prepare("
                        INSERT INTO detail_penjualan (harga_satuan, jumlah, subtotal, idpenjualan, idbarang)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("iiiii", $hargaJual, $jumlah, $subtotalItem, $idpenjualan_baru, $idbarang);
                    if (!$stmt->execute()) {
                        throw new Exception("Gagal insert detail_penjualan: " . $stmt->error);
                    }
                    $stmt->close();

                    $subtotal_all += $subtotalItem;
                }

                // 3) Hitung PPN pakai FUNCTION hitung_ppn di DB
                $stmt = $conn->prepare("SELECT hitung_ppn(?) AS ppn");
                $stmt->bind_param("i", $subtotal_all);
                $stmt->execute();
                $resPPN = $stmt->get_result();
                $rowPPN = $resPPN->fetch_assoc();
                $stmt->close();

                $ppn_total = isset($rowPPN['ppn']) ? (int) $rowPPN['ppn'] : 0;
                $total_nilai = $subtotal_all + $ppn_total;

                // 4) Update header penjualan dengan subtotal_nilai, ppn, total_nilai
                $stmt = $conn->prepare("
                    UPDATE penjualan
                    SET subtotal_nilai = ?, ppn = ?, total_nilai = ?
                    WHERE idpenjualan = ?
                ");
                $stmt->bind_param("iiii", $subtotal_all, $ppn_total, $total_nilai, $idpenjualan_baru);
                if (!$stmt->execute()) {
                    throw new Exception("Gagal update header penjualan: " . $stmt->error);
                }
                $stmt->close();

                // 5) Commit transaksi
                $conn->commit();

                // kosongkan keranjang
                $_SESSION['cart_penjualan'] = [];

                // log
                logAktivitas($conn, $user_id, "Berhasil memproses penjualan multi-barang (idpenjualan={$idpenjualan_baru})");

                // redirect ke data_penjualan
                header("Location: data_penjualan.php");
                exit;

            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "Terjadi kesalahan saat memproses penjualan: " . $e->getMessage();
                logAktivitas($conn, $user_id, "Error proses penjualan multi-barang: " . $e->getMessage());
            }
        }
    }

    // refresh ulang barang setelah action (kalau nggak redirect)
    $barang_result = $conn->query($sql_barang);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tambah Penjualan (Multi Barang) - Inventori.ID</title>

    <script src="https://cdn.tailwindcss.com"></script>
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

    <div class="max-w-5xl mx-auto mt-10 bg-white-clean p-8 rounded-3xl shadow-xl border border-lilac-main/30">

        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <a href="data_penjualan.php"
                class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white-clean rounded-xl text-sm flex items-center gap-2 shadow-md transition">
                ⬅ Kembali ke Data Penjualan
            </a>

            <h1 class="text-2xl md:text-3xl font-bold text-lilac-dark">
                Tambah Penjualan (Multi Barang)
            </h1>
        </div>

        <!-- Info margin aktif -->
        <div class="mb-4 p-3 rounded-xl bg-lilac-light/60 text-sm text-gray-700 border border-lilac-main/40">
            <?php if ($marginAktifPersen !== null): ?>
                <p>
                    Margin penjualan aktif saat ini:
                    <span class="font-semibold text-lilac-dark"><?= number_format($marginAktifPersen, 2); ?>%</span>.<br>
                    Harga jual per barang = <strong>Harga Dasar × (1 + margin)</strong>. Nilai ini yang dipakai sebagai
                    <code>harga_satuan</code> di <code>detail_penjualan</code>.
                </p>
            <?php else: ?>
                <p class="text-red-700">
                    Belum ada margin penjualan yang aktif. Harga jual akan sama dengan harga dasar barang.
                </p>
            <?php endif; ?>
        </div>

        <!-- Alert -->
        <?php if (!empty($error_message)): ?>
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-100 text-red-700 text-sm">
                <?= htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="mb-4 px-4 py-3 rounded-xl bg-emerald-100 text-emerald-700 text-sm">
                <?= htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <!-- Form Tambah Item ke Daftar -->
        <form method="POST" class="space-y-4 mb-8">
            <input type="hidden" name="action" value="add_item">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <!-- Pilih Barang -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Barang</label>
                    <select name="idbarang"
                        class="w-full border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-lilac-main"
                        required>
                        <option value="">-- Pilih Barang --</option>
                        <?php if ($barang_result && $barang_result->num_rows > 0): ?>
                            <?php while ($b = $barang_result->fetch_assoc()): ?>
                                <option value="<?= (int) $b['idbarang']; ?>">
                                    <?= htmlspecialchars($b['nama_barang']); ?>
                                    (<?= $b['nama_satuan'] ? htmlspecialchars($b['nama_satuan']) : '-'; ?>)
                                    - Stok: <?= (int) $b['stock_akhir']; ?>
                                    - Harga Dasar: Rp<?= number_format($b['harga'], 0, ',', '.'); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="">(Belum ada barang aktif)</option>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Jumlah -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
                    <input type="number" name="jumlah" min="1"
                        class="w-full border rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-lilac-main"
                        placeholder="Qty" required>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                    class="px-5 py-2 rounded-xl bg-lilac-main hover:bg-lilac-dark text-white-clean text-sm font-semibold shadow-md transition">
                    + Tambah ke Daftar
                </button>
            </div>
        </form>

        <!-- Tabel Daftar Barang (Keranjang Penjualan) -->
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-lilac-dark mb-3">Daftar Barang yang Akan Dijual</h2>

            <div class="overflow-x-auto border border-lilac-main/20 rounded-xl shadow bg-white">
                <table class="w-full text-sm">
                    <thead class="bg-lilac-main/20 text-lilac-dark font-semibold">
                        <tr>
                            <th class="p-3 text-left">Barang</th>
                            <th class="p-3 text-center">Satuan</th>
                            <th class="p-3 text-center">Jumlah</th>
                            <th class="p-3 text-right">Harga Satuan (Jual)</th>
                            <th class="p-3 text-right">Subtotal</th>
                            <th class="p-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($_SESSION['cart_penjualan'])): ?>
                            <?php
                            $grand_subtotal = 0;
                            foreach ($_SESSION['cart_penjualan'] as $index => $item):
                                $grand_subtotal += $item['subtotal'];
                                ?>
                                <tr class="border-t hover:bg-lilac-light/30 transition">
                                    <td class="p-3">
                                        <?= htmlspecialchars($item['nama_barang']); ?>
                                    </td>
                                    <td class="p-3 text-center">
                                        <?= htmlspecialchars($item['nama_satuan']); ?>
                                    </td>
                                    <td class="p-3 text-center">
                                        <?= (int) $item['jumlah']; ?>
                                    </td>
                                    <td class="p-3 text-right">
                                        Rp<?= number_format($item['harga_satuan'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="p-3 text-right font-medium">
                                        Rp<?= number_format($item['subtotal'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="p-3 text-center">
                                        <form method="POST" onsubmit="return confirm('Hapus barang ini dari daftar?');">
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="index" value="<?= $index; ?>">
                                            <button type="submit"
                                                class="px-2 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs shadow">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="border-t bg-lilac-light/40">
                                <td colspan="4" class="p-3 text-right font-semibold text-gray-700">
                                    Perkiraan Subtotal (tanpa PPN, semua barang):
                                </td>
                                <td class="p-3 text-right font-bold text-lilac-dark">
                                    Rp<?= number_format($grand_subtotal, 0, ',', '.'); ?>
                                </td>
                                <td></td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-4 text-center text-gray-500">
                                    Belum ada barang di daftar penjualan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tombol Proses Penjualan -->
        <div class="flex justify-end gap-3">
            <a href="data_penjualan.php"
                class="px-4 py-2 rounded-xl border border-gray-300 text-gray-600 text-sm hover:bg-gray-50 transition">
                Batal
            </a>

            <form method="POST" onsubmit="return confirm('Yakin proses penjualan untuk semua barang di daftar ini?');">
                <input type="hidden" name="action" value="proses_penjualan">
                <button type="submit"
                    class="px-5 py-2 rounded-xl text-white-clean text-sm font-semibold shadow-md transition
                           <?= empty($_SESSION['cart_penjualan']) ? 'bg-gray-400 cursor-not-allowed' : 'bg-lilac-dark hover:bg-lilac-main'; ?>"
                    <?= empty($_SESSION['cart_penjualan']) ? 'disabled' : ''; ?>>
                    Proses Penjualan
                </button>
            </form>
        </div>

    </div>

</body>

</html>