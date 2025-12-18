<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

header("Content-Type: application/json");

$db = new DBConnection();
$conn = $db->get();

// baca JSON dari body
$data = json_decode(file_get_contents("php://input"), true);

$idvendor = isset($data['idvendor']) ? (int) $data['idvendor'] : null;
$items = isset($data['items']) ? $data['items'] : [];

if (!$idvendor || !is_array($items) || count($items) === 0) {
    echo json_encode(["status" => "error", "message" => "Data tidak lengkap (vendor/items)."]);
    exit;
}

// set user (sementara)
$iduser = 1;

// hitung subtotal dari items (pastikan item berisi qty & harga atau subtotal)
$subtotal_nilai = 0;
foreach ($items as $it) {
    // toleransi: jika frontend pakai key 'qty' atau 'jumlah'
    $qty = isset($it['qty']) ? (int) $it['qty'] : (isset($it['jumlah']) ? (int) $it['jumlah'] : 0);
    $harga = isset($it['harga']) ? (int) $it['harga'] : (isset($it['harga_satuan']) ? (int) $it['harga_satuan'] : 0);
    $subtotal_row = $qty * $harga;
    $subtotal_nilai += $subtotal_row;
}

// tentukan PPN (saya pakai 11%; ubah bila mau 10%)
// Kalau kamu mau PPN = 0, ganti $ppn = 0;
$ppn = (int) round($subtotal_nilai * 0.11);
$total_nilai = $subtotal_nilai + $ppn;

try {
    $conn->begin_transaction();

    // Insert header pengadaan
    // Perhatikan: kolom tanggal di schema kamu bernama `TIMESTAMP` (case-sensitive in SQL identifiers depends),
    // sehingga kita gunakan backticks. Sesuaikan jika nama kolom berbeda.
    $sqlHeader = "INSERT INTO pengadaan (`TIMESTAMP`, iduser, status_pengadaan, idvendor, subtotal_nilai, ppn, total_nilai)
                  VALUES (NOW(), ?, 'P', ?, ?, ?, ?)";
    $stmt = $conn->prepare($sqlHeader);
    if (!$stmt)
        throw new Exception("Prepare header failed: " . $conn->error);
    $stmt->bind_param("iiiii", $iduser, $idvendor, $subtotal_nilai, $ppn, $total_nilai);
    $stmt->execute();
    $idpengadaan = $conn->insert_id;
    $stmt->close();

    // Insert detail_pengadaan (kolom: harga_satuan, jumlah, sub_total, idbarang, idpengadaan)
    $sqlDetail = "INSERT INTO detail_pengadaan (harga_satuan, jumlah, sub_total, idbarang, idpengadaan)
                  VALUES (?, ?, ?, ?, ?)";
    $stmtDetail = $conn->prepare($sqlDetail);
    if (!$stmtDetail)
        throw new Exception("Prepare detail failed: " . $conn->error);

    foreach ($items as $it) {
        $idbarang = isset($it['idbarang']) ? (int) $it['idbarang'] : (isset($it['id_barang']) ? (int) $it['id_barang'] : 0);
        $qty = isset($it['qty']) ? (int) $it['qty'] : (isset($it['jumlah']) ? (int) $it['jumlah'] : 0);
        $harga_satuan = isset($it['harga']) ? (int) $it['harga'] : (isset($it['harga_satuan']) ? (int) $it['harga_satuan'] : 0);
        $sub_total = $qty * $harga_satuan;

        if ($idbarang <= 0 || $qty <= 0) {
            // skip invalid rows (atau bisa throw)
            throw new Exception("Item invalid: idbarang={$idbarang}, qty={$qty}");
        }

        $stmtDetail->bind_param("iiiii", $harga_satuan, $qty, $sub_total, $idbarang, $idpengadaan);
        $stmtDetail->execute();
    }
    $stmtDetail->close();

    // Optional: update pengadaan status jika perlu, atau insert ke kartu_stok, dst.

    // log aktivitas (sesuaikan fungsi)
    logAktivitas($conn, $iduser, "Menambah pengadaan #$idpengadaan (vendor: $idvendor)");

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Pengadaan berhasil disimpan (ID: $idpengadaan).",
        "idpengadaan" => $idpengadaan
    ]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => "Gagal menyimpan: " . $e->getMessage()]);
}
