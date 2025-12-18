<?php
require_once __DIR__ . "/../../config/connection.php";

$db = new DBConnection();
$conn = $db->get();

// Ambil vendor (pake status_vendor = 'Y')
$vendor = $conn->query("SELECT idvendor, nama_vendor FROM vendor WHERE status_vendor = '1'");

// Ambil barang (kolom yang ada = idbarang, nama, harga)
$barang = $conn->query("SELECT idbarang, nama, harga FROM barang");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tambah Pengadaan - Inventori.ID</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

        .btn {
            padding: 10px 16px;
            border-radius: 10px;
            color: white;
            cursor: pointer;
        }

        .btn-main {
            background: #b357e3;
        }

        .btn-main:hover {
            background: #922bc7;
        }

        .btn-dark {
            background: #922bc7;
        }
    </style>
</head>

<body>

    <div class="max-w-4xl mx-auto mt-10 card">

        <div class="flex justify-between items-center mb-8">
            <a href="data_pengadaan.php"
                class="px-4 py-2 bg-purple-700 hover:bg-purple-600 text-white rounded-xl text-sm shadow flex items-center gap-2 transition">
                <span class="text-lg">⬅</span> Kembali
            </a>

            <h2 class="text-3xl font-bold text-lilac-dark">➕ Tambah Pengadaan</h2>
            <div></div>
        </div>

        <!-- FORM VENDOR -->
        <div class="mb-6">
            <label class="font-semibold text-lilac-dark">Vendor</label>
            <select id="vendor" class="w-full mt-2 px-3 py-2 border rounded-lg">
                <option value="">-- Pilih Vendor --</option>
                <?php while ($v = $vendor->fetch_assoc()): ?>
                    <option value="<?= $v['idvendor'] ?>"><?= $v['nama_vendor'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <hr class="my-6">

        <!-- DETAIL BARANG -->
        <h3 class="font-bold text-xl mb-3 text-lilac-dark">Detail Barang</h3>

        <div class="grid grid-cols-3 gap-3 mb-4">

            <select id="barang" class="px-3 py-2 border rounded-lg" onchange="autoHarga()">
                <option value="">-- Pilih Barang --</option>
                <?php while ($b = $barang->fetch_assoc()): ?>
                    <option value="<?= $b['idbarang'] ?>" data-harga="<?= $b['harga'] ?>">
                        <?= $b['nama'] ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <input type="number" id="qty" placeholder="Jumlah" class="px-3 py-2 border rounded-lg">

            <input type="number" id="harga" placeholder="Harga Satuan" class="px-3 py-2 border rounded-lg" readonly>
        </div>

        <button onclick="addItem()" class="btn btn-main mb-6">
            + Tambah Item
        </button>

        <!-- TABEL -->
        <div class="overflow-x-auto border border-lilac-soft rounded-xl shadow mb-6">
            <table class="w-full text-sm" id="tblItem">
                <thead class="bg-lilac-light text-lilac-dark font-semibold">
                    <tr>
                        <th class="p-3">Barang</th>
                        <th class="p-3 text-center">Qty</th>
                        <th class="p-3 text-center">Harga</th>
                        <th class="p-3 text-center">Subtotal</th>
                        <th class="p-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyItem" class="bg-white"></tbody>
            </table>
        </div>

        <div class="text-right font-bold text-lg text-lilac-dark mb-4">
            Total: Rp <span id="grandTotal">0</span>
        </div>

        <button onclick="submitForm()" class="btn btn-dark">
            Simpan Pengadaan
        </button>

    </div>

    <script>
        let items = [];

        function autoHarga() {
            let select = document.getElementById("barang");
            let harga = select.selectedOptions[0].getAttribute("data-harga");
            document.getElementById("harga").value = harga ? harga : "";
        }

        function addItem() {
            let select = document.getElementById("barang");
            let idbarang = select.value;
            let nama = select.selectedOptions[0].text;
            let harga = document.getElementById("harga").value;
            let qty = document.getElementById("qty").value;

            if (!idbarang || qty <= 0) {
                Swal.fire("Gagal", "Barang dan jumlah wajib diisi!", "warning");
                return;
            }

            let subtotal = qty * harga;

            items.push({ idbarang, nama, qty, harga, subtotal });

            renderTable();
            clearInput();
        }

        function clearInput() {
            document.getElementById("barang").value = "";
            document.getElementById("qty").value = "";
            document.getElementById("harga").value = "";
        }

        function renderTable() {
            let tbody = document.getElementById("tbodyItem");
            tbody.innerHTML = "";

            let total = 0;

            items.forEach((it, i) => {
                total += it.subtotal;

                tbody.innerHTML += `
                <tr class="border-t">
                    <td class="p-3">${it.nama}</td>
                    <td class="p-3 text-center">${it.qty}</td>
                    <td class="p-3 text-center">Rp${Number(it.harga).toLocaleString()}</td>
                    <td class="p-3 text-center">Rp${Number(it.subtotal).toLocaleString()}</td>
                    <td class="p-3 text-center">
                        <button onclick="removeItem(${i})" class="text-red-600">Hapus</button>
                    </td>
                </tr>
            `;
            });

            document.getElementById("grandTotal").innerText = total.toLocaleString();
        }

        function removeItem(index) {
            items.splice(index, 1);
            renderTable();
        }

        function submitForm() {
            let idvendor = document.getElementById("vendor").value;

            if (!idvendor) {
                Swal.fire("Gagal", "Vendor wajib dipilih!", "warning");
                return;
            }

            if (items.length === 0) {
                Swal.fire("Gagal", "Minimal 1 barang ditambahkan!", "warning");
                return;
            }

            fetch("tambah_pengadaan_action.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ idvendor, items })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.status === "success") {
                        Swal.fire("Berhasil!", data.message, "success").then(() => {
                            window.location.href = "data_pengadaan.php";
                        });
                    } else {
                        Swal.fire("Error", data.message, "error");
                    }
                });
        }
    </script>

</body>

</html>