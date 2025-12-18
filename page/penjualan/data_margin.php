<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// User sementara (nanti bisa diganti session)
$user_id = 1;

// Mode tampil: all / aktif
$mode = (isset($_GET["mode"]) && $_GET["mode"] === "aktif") ? "aktif" : "all";

// Log akses
logAktivitas($conn, $user_id, "Melihat data margin penjualan (mode={$mode})");

/* ================== TAMBAH MARGIN ================== */
/*
    Aturan:
    - Setiap tambah margin baru:
        → Semua margin lama status_margin = 0
        → Margin baru di-insert sebagai status_margin = 1
        → Hasil akhir: hanya margin baru yang aktif
*/
if (isset($_POST['add'])) {
    $persen = floatval($_POST['persen'] ?? 0);

    if ($persen > 0) {
        $conn->begin_transaction();

        try {
            // Nonaktifkan semua margin lama
            $conn->query("UPDATE margin_penjualan SET status_margin = 0");

            // Insert margin baru sebagai AKTIF
            $stmt = $conn->prepare("
                INSERT INTO margin_penjualan (created_at, update_at, persen, status_margin, iduser)
                VALUES (NOW(), NOW(), ?, 1, ?)
            ");
            $stmt->bind_param("di", $persen, $user_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            logAktivitas($conn, $user_id, "Menambahkan margin baru (aktif): {$persen}%");
        } catch (Exception $e) {
            $conn->rollback();
            // Optional: log error
            // error_log('Gagal tambah margin: ' . $e->getMessage());
        }
    }

    header("Location: data_margin.php?mode={$mode}");
    exit;
}

/* ================== UPDATE MARGIN ================== */
if (isset($_POST['update'])) {
    $id = (int) ($_POST['idmargin'] ?? 0);
    $persen = floatval($_POST['persen'] ?? 0);

    if ($id > 0 && $persen > 0) {
        $stmt = $conn->prepare("
            UPDATE margin_penjualan
            SET persen = ?, update_at = NOW()
            WHERE idmargin_penjualan = ?
        ");
        $stmt->bind_param("di", $persen, $id);
        $stmt->execute();
        $stmt->close();

        logAktivitas($conn, $user_id, "Update margin ID {$id} menjadi {$persen}%");
    }

    header("Location: data_margin.php?mode={$mode}");
    exit;
}

/* ================== SET STATUS AKTIF / NONAKTIF ================== */
/*
    Digunakan oleh tombol "Aktif" / "Nonaktif" di kolom Status.

    Aturan:
    - Jika set_status = 1:
        → Semua margin lain dinonaktifkan (status_margin = 0)
        → Hanya margin dengan ID ini yang diaktifkan (status_margin = 1)
    - Jika set_status = 0:
        → Hanya margin dengan ID ini yang dinonaktifkan
        → Margin lain tidak diubah (boleh kondisi semua 0)
*/
if (isset($_GET['set_status'])) {
    $id = (int) ($_GET['id'] ?? 0);
    $newStatus = (int) $_GET['set_status'] === 1 ? 1 : 0;

    if ($id > 0) {
        if ($newStatus === 1) {
            // Jadikan margin ini satu-satunya yang aktif
            $conn->begin_transaction();

            try {
                // Nonaktifkan semua margin dulu
                $conn->query("UPDATE margin_penjualan SET status_margin = 0");

                // Aktifkan margin dengan ID ini
                $stmt = $conn->prepare("
                    UPDATE margin_penjualan
                    SET status_margin = 1, update_at = NOW()
                    WHERE idmargin_penjualan = ?
                ");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();

                $conn->commit();

                logAktivitas($conn, $user_id, "Mengaktifkan margin ID {$id} (satu-satunya yang aktif)");
            } catch (Exception $e) {
                $conn->rollback();
                // Optional: log error
                // error_log('Gagal set status margin: ' . $e->getMessage());
            }
        } else {
            // Nonaktifkan margin ini saja
            $stmt = $conn->prepare("
                UPDATE margin_penjualan
                SET status_margin = 0, update_at = NOW()
                WHERE idmargin_penjualan = ?
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            logAktivitas($conn, $user_id, "Menonaktifkan margin ID {$id}");
        }
    }

    header("Location: data_margin.php?mode={$mode}");
    exit;
}

/* ================== DELETE MARGIN ================== */
if (isset($_GET['delete'])) {
    $id = (int) ($_GET['delete'] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM margin_penjualan WHERE idmargin_penjualan = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        logAktivitas($conn, $user_id, "Menghapus margin ID {$id}");
    }

    header("Location: data_margin.php?mode={$mode}");
    exit;
}

/* ================== AMBIL DATA UNTUK TABEL ================== */
$sqlMargin = "
    SELECT 
        m.idmargin_penjualan,
        m.created_at AS tanggal_dibuat,
        m.update_at  AS tanggal_update,
        m.persen,
        m.status_margin,
        u.username   AS dibuat_oleh
    FROM margin_penjualan m
    JOIN user u ON m.iduser = u.iduser
";

if ($mode === "aktif") {
    $sqlMargin .= " WHERE m.status_margin = 1";
}

$sqlMargin .= " ORDER BY m.created_at DESC";

$result = $conn->query($sqlMargin);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Margin Penjualan - Inventori.ID</title>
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
        };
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
        <div class="flex justify-between mb-6">
            <a href="../dashboard.php"
                class="px-4 py-2 bg-lilac-dark hover:bg-lilac-main text-white rounded-xl shadow flex items-center gap-2">
                ⬅ Kembali
            </a>

            <button id="btnAddMargin"
                class="px-5 py-2 bg-lilac-dark hover:bg-lilac-main text-white rounded-xl shadow font-semibold flex items-center gap-2">
                ➕ Tambah Margin Baru
            </button>
        </div>

        <!-- FILTER MODE -->
        <div class="flex items-center gap-3 mb-6 bg-gray-50 px-4 py-2 rounded-xl border">
            <span class="text-sm text-gray-700">Semua</span>
            <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="modeSwitch" class="sr-only peer" <?= ($mode === "aktif") ? "checked" : ""; ?>>
                <div
                    class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:bg-lilac-dark transition">
                </div>
                <span
                    class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition peer-checked:translate-x-5"></span>
            </label>
            <span class="text-sm text-gray-700">Aktif</span>
        </div>

        <h2 class="text-3xl font-bold text-lilac-dark mb-6">📊 Data Margin Penjualan</h2>

        <!-- TABLE -->
        <div class="overflow-x-auto border border-lilac-soft rounded-xl shadow">
            <table class="w-full text-sm">
                <thead class="bg-lilac-light text-lilac-dark font-semibold">
                    <tr>
                        <th class="p-3 text-center">ID</th>
                        <th class="p-3">Dibuat</th>
                        <th class="p-3">Update</th>
                        <th class="p-3">Persen</th>
                        <th class="p-3">User</th>
                        <th class="p-3 text-center">Status</th>
                        <th class="p-3 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="bg-white">
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr class="border-t hover:bg-lilac-light/40">

                                <td class="p-3 text-center font-bold text-lilac-dark">
                                    #<?= $row['idmargin_penjualan']; ?>
                                </td>

                                <td class="p-3">
                                    <?= date("d M Y H:i", strtotime($row["tanggal_dibuat"])); ?>
                                </td>

                                <td class="p-3">
                                    <?= date("d M Y H:i", strtotime($row["tanggal_update"])); ?>
                                </td>

                                <td class="p-3 font-semibold">
                                    <?= $row["persen"]; ?>%
                                </td>

                                <td class="p-3">
                                    <?= htmlspecialchars($row["dibuat_oleh"]); ?>
                                </td>

                                <!-- STATUS: PILIHAN AKTIF / NONAKTIF -->
                                <td class="p-3 text-center">
                                    <div class="inline-flex rounded-full border border-gray-200 overflow-hidden text-xs">
                                        <a href="?id=<?= $row['idmargin_penjualan']; ?>&set_status=1&mode=<?= $mode; ?>" class="px-3 py-1 <?= $row['status_margin'] == 1
                                                ? 'bg-lilac-main text-white'
                                                : 'bg-white text-gray-500 hover:bg-lilac-light'; ?>">
                                            Aktif
                                        </a>
                                        <a href="?id=<?= $row['idmargin_penjualan']; ?>&set_status=0&mode=<?= $mode; ?>" class="px-3 py-1 <?= $row['status_margin'] == 0
                                                ? 'bg-gray-200 text-gray-700'
                                                : 'bg-white text-gray-500 hover:bg-gray-100'; ?>">
                                            Nonaktif
                                        </a>
                                    </div>
                                </td>

                                <!-- AKSI -->
                                <td class="p-3 text-center space-x-1">
                                    <button onclick='openEditModal(
                                            <?= $row["idmargin_penjualan"]; ?>,
                                            <?= json_encode($row["persen"]); ?>
                                        )'
                                        class="px-3 py-1 bg-yellow-500 hover:bg-yellow-600 text-white rounded text-xs">
                                        Edit
                                    </button>

                                    <a href="?delete=<?= $row["idmargin_penjualan"]; ?>&mode=<?= $mode; ?>"
                                        onclick="return confirm('Yakin hapus?')"
                                        class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded text-xs">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="p-5 text-center text-gray-500">
                                Belum ada data margin.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL -->
    <div id="modalMargin" class="fixed inset-0 bg-black/50 hidden justify-center items-center">
        <div class="bg-white w-full max-w-md p-6 rounded-2xl shadow-xl">
            <h2 id="modalTitle" class="text-xl font-bold text-lilac-dark mb-4">Tambah Margin Baru</h2>

            <form method="POST" id="marginForm">
                <input type="hidden" name="idmargin" id="idmargin">

                <label class="font-semibold">Persentase Margin (%)</label>
                <input type="number" name="persen" id="persen" class="w-full p-2 border rounded mt-1 mb-4" step="0.1"
                    required>

                <div class="flex justify-end gap-3 mt-4">
                    <button type="button" id="btnCancel" class="px-4 py-2 bg-gray-300 rounded">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmit" class="px-4 py-2 bg-lilac-dark text-white rounded">
                        Tambah
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById("modalMargin");
        const btnAdd = document.getElementById("btnAddMargin");
        const btnCancel = document.getElementById("btnCancel");
        const btnSubmit = document.getElementById("btnSubmit");
        const modalTitle = document.getElementById("modalTitle");
        const form = document.getElementById("marginForm");

        // Tambah margin
        btnAdd.onclick = () => {
            modal.classList.remove("hidden");
            modal.classList.add("flex");
            modalTitle.innerText = "Tambah Margin Baru";
            btnSubmit.name = "add";
            btnSubmit.innerText = "Tambah";
            form.reset();
            document.getElementById("idmargin").value = "";
        };

        // Batal modal
        btnCancel.onclick = () => {
            modal.classList.add("hidden");
        };

        // Edit margin
        function openEditModal(id, persen) {
            modal.classList.remove("hidden");
            modal.classList.add("flex");
            modalTitle.innerText = "Edit Margin";
            btnSubmit.name = "update";
            btnSubmit.innerText = "Update";
            document.getElementById("idmargin").value = id;
            document.getElementById("persen").value = persen;
        }

        // Switch atas: cuma ganti mode tampilan (all / aktif)
        document.getElementById("modeSwitch").onchange = function () {
            window.location.href = "?mode=" + (this.checked ? "aktif" : "all");
        };

        // Klik di luar modal → tutup
        modal.onclick = function (e) {
            if (e.target === modal) modal.classList.add("hidden");
        };
    </script>

</body>

</html>