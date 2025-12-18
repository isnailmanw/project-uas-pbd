<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

session_start();
$user_id = 1; // sementara, nanti pakai session login

// 🔹 Ambil data POST
$idpengadaan = isset($_POST['idpengadaan']) ? (int) $_POST['idpengadaan'] : 0;

// dari form: <input type="datetime-local" name="tanggal_penerimaan">
$raw_tanggal = $_POST['tanggal_penerimaan'] ?? null;

// html datetime-local: 2025-11-23T16:44 -> 2025-11-23 16:44:00
if ($raw_tanggal) {
    $tanggal_penerimaan = str_replace('T', ' ', $raw_tanggal) . ':00';
} else {
    $tanggal_penerimaan = date('Y-m-d H:i:s');
}

$iddetail_list = $_POST['iddetail_pengadaan'] ?? [];
$qty_list = $_POST['qty_terima'] ?? [];
$harga_list = $_POST['harga_terima'] ?? [];

// ✅ Validasi dasar
if ($idpengadaan <= 0 || empty($iddetail_list)) {
    die("Data tidak valid.");
}

try {
    $conn->begin_transaction();

    // 1️⃣ INSERT HEADER PENERIMAAN (awal: status 0 = Pending)
    $stmt = $conn->prepare("
        INSERT INTO penerimaan (created_at, status_penerimaan, idpengadaan, iduser)
        VALUES (?, '0', ?, ?)
    ");
    $stmt->bind_param("sii", $tanggal_penerimaan, $idpengadaan, $user_id);
    $stmt->execute();
    $idpenerimaan_baru = $stmt->insert_id;
    $stmt->close();

    logAktivitas($conn, $user_id, "Tambah Penerimaan #$idpenerimaan_baru untuk Pengadaan #$idpengadaan");

    // 2️⃣ INSERT DETAIL PENERIMAAN (trigger yang ngurus kartu_stok)
    $ada_qty = false; // flag: apakah ada barang yang benar-benar diterima di batch ini

    for ($i = 0; $i < count($iddetail_list); $i++) {

        $iddetail = (int) $iddetail_list[$i];
        $qty_terima = isset($qty_list[$i]) ? (int) $qty_list[$i] : 0;
        $harga_ter = isset($harga_list[$i]) ? (int) $harga_list[$i] : 0;

        // Lewati baris kalau qty 0
        if ($qty_terima <= 0)
            continue;

        $ada_qty = true;

        // 🔹 Ambil idbarang dari detail_pengadaan
        $sql = "SELECT idbarang FROM detail_pengadaan WHERE iddetail_pengadaan = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $iddetail);
        $stmt->execute();
        $resBarang = $stmt->get_result();
        $rowBarang = $resBarang->fetch_assoc();
        $stmt->close();

        if (!$rowBarang)
            continue;
        $idbarang = (int) $rowBarang['idbarang'];

        $sub_total = $qty_terima * $harga_ter;

        // 🔹 Insert detail penerimaan
        $stmt = $conn->prepare("
            INSERT INTO detail_penerimaan (
                idpenerimaan, idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima
            )
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiiii", $idpenerimaan_baru, $idbarang, $qty_terima, $harga_ter, $sub_total);
        $stmt->execute();
        $stmt->close();
    }

    // kalau tidak ada satupun qty > 0, jangan lanjut
    if (!$ada_qty) {
        throw new Exception("Tidak ada barang yang diterima (qty semua 0).");
    }

    // 3️⃣ CEK APAKAH PENGADAAN SUDAH DITERIMA PENUH ATAU BELUM
    //    - kalau semua barang terpenuhi → pengadaan: S, penerimaan batch ini: 1 (Full)
    //    - kalau masih ada kekurangan → pengadaan: P, penerimaan batch ini: 2 (Partial)

    $semua_selesai = true;   // anggap selesai dulu

    $sqlCek = "
        SELECT 
            dp.iddetail_pengadaan,
            dp.jumlah AS qty_dipesan,
            COALESCE((
                SELECT SUM(dp2.jumlah_terima)
                FROM detail_penerimaan dp2
                JOIN penerimaan p2 ON dp2.idpenerimaan = p2.idpenerimaan
                WHERE p2.idpengadaan = dp.idpengadaan
                  AND dp2.idbarang   = dp.idbarang
            ), 0) AS qty_terima_total
        FROM detail_pengadaan dp
        WHERE dp.idpengadaan = ?
    ";

    $stmt = $conn->prepare($sqlCek);
    $stmt->bind_param("i", $idpengadaan);
    $stmt->execute();
    $resCek = $stmt->get_result();

    while ($r = $resCek->fetch_assoc()) {
        $qty_dipesan = (int) $r['qty_dipesan'];
        $qty_terima_tot = (int) $r['qty_terima_total'];

        // Kalau ada SATU saja barang yang total terimanya < dipesan → pengadaan belum selesai
        if ($qty_terima_tot < $qty_dipesan) {
            $semua_selesai = false;
            break;
        }
    }
    $stmt->close();

    if ($semua_selesai) {
        // ✅ PENGADAAN: semua barang sudah terpenuhi
        $conn->query("UPDATE pengadaan SET status_pengadaan = 'S' WHERE idpengadaan = $idpengadaan");

        // ✅ PENERIMAAN batch ini: "DITERIMA PENUH"
        // (karena setelah batch ini, pengadaan jadi full)
        $conn->query("UPDATE penerimaan SET status_penerimaan = '1' WHERE idpenerimaan = $idpenerimaan_baru");
    } else {
        // ✅ PENGADAAN: masih Pending (belum semua qty terpenuhi)
        $conn->query("UPDATE pengadaan SET status_pengadaan = 'P' WHERE idpengadaan = $idpengadaan");

        // ✅ PENERIMAAN batch ini: "DITERIMA SEBAGIAN"
        $conn->query("UPDATE penerimaan SET status_penerimaan = '2' WHERE idpenerimaan = $idpenerimaan_baru");
    }

    // 4️⃣ Commit dan kembali ke data_penerimaan
    $conn->commit();

    header("Location: data_penerimaan.php");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    die("Error saat proses penerimaan: " . $e->getMessage());
}
