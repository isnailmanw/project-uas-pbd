<?php
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../functions/log_activity.php";

$db = new DBConnection();
$conn = $db->get();

// User login sementara
$user_id = 1;

// Log akses
logAktivitas($conn, $user_id, "Melihat daftar user");

// Ambil role
$roles = $conn->query("SELECT idrole, nama_role FROM role ORDER BY nama_role ASC");

// Tambah User
if (isset($_POST['add'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $idrole = $_POST['idrole'];

    if ($username && $password && $idrole) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $username, $hashed, $idrole);
        $stmt->execute();

        logAktivitas($conn, $user_id, "Menambahkan user: $username");
    }
    header("Location: data_user.php");
    exit;
}

// Update User
if (isset($_POST['update'])) {
    $iduser = $_POST['iduser'];
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $idrole = $_POST['idrole'];

    if ($iduser && $username) {
        if ($password !== "") {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user SET username=?, password=?, idrole=? WHERE iduser=?");
            $stmt->bind_param("ssii", $username, $hashed, $idrole, $iduser);
        } else {
            $stmt = $conn->prepare("UPDATE user SET username=?, idrole=? WHERE iduser=?");
            $stmt->bind_param("sii", $username, $idrole, $iduser);
        }
        $stmt->execute();

        logAktivitas($conn, $user_id, "Mengubah user: $username");
    }
    header("Location: data_user.php");
    exit;
}

// Delete User
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $res = $conn->query("SELECT username FROM user WHERE iduser=$id");
    $user = $res->fetch_assoc();
    $uname = $user['username'] ?? 'Tidak diketahui';

    $conn->query("DELETE FROM user WHERE iduser=$id");

    logAktivitas($conn, $user_id, "Menghapus user: $uname");

    header("Location: data_user.php");
    exit;
}

// Ambil data user
$result = $conn->query("
    SELECT u.iduser, u.username, r.nama_role AS role
    FROM user u
    JOIN role r ON u.idrole = r.idrole
    ORDER BY u.iduser ASC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data User Role - Inventori.ID</title>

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
            backdrop-filter: blur(3px);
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
                class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-sm shadow">
                ⬅ Kembali
            </a>

            <button onclick="openAddModal()"
                class="px-5 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-xl shadow-lg flex items-center space-x-2">
                <span>➕</span> <span>Tambah User Baru</span>
            </button>
        </div>

        <h2 class="text-3xl font-bold text-purple-800 mb-6">👥 Data User Role</h2>

        <!-- TABLE -->
        <div class="overflow-x-auto mt-4">
            <table class="w-full border-collapse rounded-xl overflow-hidden">
                <thead class="bg-purple-100 text-purple-900">
                    <tr>
                        <th class="p-3">ID</th>
                        <th class="p-3">Username</th>
                        <th class="p-3">Role</th>
                        <th class="p-3 text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody class="bg-white">
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-purple-50 transition">
                            <td class="p-3 font-semibold"><?= $row['iduser']; ?></td>
                            <td class="p-3"><?= htmlspecialchars($row['username']); ?></td>
                            <td class="p-3 text-purple-700 font-medium"><?= htmlspecialchars($row['role']); ?></td>

                            <td class="p-3 text-center space-x-2">
                                <button onclick='openEditModal(
                            <?= $row["iduser"]; ?>,
                            <?= json_encode($row["username"]); ?>,
                            <?= json_encode($row["role"]); ?>
                          )' class="px-3 py-1 bg-yellow-400 hover:bg-yellow-500 text-white rounded-lg text-sm shadow">
                                    Edit
                                </button>

                                <a href="?delete=<?= $row['iduser']; ?>" onclick="return confirm('Hapus user ini?')"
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

    <!-- ==================== MODAL TAMBAH ==================== -->
    <div id="modalAdd" class="modal">
        <div class="bg-white p-6 rounded-2xl shadow-xl w-96">
            <h3 class="text-xl font-bold text-purple-700 mb-4">Tambah User Baru</h3>

            <form method="POST">
                <input type="text" name="username" placeholder="Username" required
                    class="w-full p-2 border rounded-lg mb-3" />

                <input type="password" name="password" placeholder="Password" required
                    class="w-full p-2 border rounded-lg mb-3" />

                <select name="idrole" class="w-full p-2 border rounded-lg mb-3" required>
                    <option value="">-- Pilih Role --</option>
                    <?php
                    $roles->data_seek(0);
                    while ($r = $roles->fetch_assoc()):
                        ?>
                        <option value="<?= $r['idrole']; ?>"><?= htmlspecialchars($r['nama_role']); ?></option>
                    <?php endwhile; ?>
                </select>

                <div class="flex justify-end space-x-2 mt-4">
                    <button type="button" onclick="closeAddModal()"
                        class="px-4 py-2 bg-gray-300 rounded-lg">Batal</button>

                    <button type="submit" name="add"
                        class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================== MODAL EDIT ==================== -->
    <div id="modalEdit" class="modal">
        <div class="bg-white p-6 rounded-2xl shadow-xl w-96">
            <h3 class="text-xl font-bold text-purple-700 mb-4">Edit User</h3>

            <form method="POST">
                <input type="hidden" id="edit_iduser" name="iduser">

                <input type="text" id="edit_username" name="username" required
                    class="w-full p-2 border rounded-lg mb-3" />

                <input type="password" id="edit_password" name="password" placeholder="Kosongkan jika tidak diubah"
                    class="w-full p-2 border rounded-lg mb-3" />

                <select name="idrole" id="edit_role" class="w-full p-2 border rounded-lg mb-3" required>
                    <option value="">-- Pilih Role --</option>
                    <?php
                    $roles->data_seek(0);
                    while ($r = $roles->fetch_assoc()):
                        ?>
                        <option value="<?= $r['idrole']; ?>"><?= htmlspecialchars($r['nama_role']); ?></option>
                    <?php endwhile; ?>
                </select>

                <div class="flex justify-end space-x-2 mt-4">
                    <button type="button" onclick="closeEditModal()"
                        class="px-4 py-2 bg-gray-300 rounded-lg">Batal</button>

                    <button type="submit" name="update"
                        class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalAdd').classList.add('active');
        }
        function closeAddModal() {
            document.getElementById('modalAdd').classList.remove('active');
        }

        function openEditModal(id, username, roleName) {
            const modal = document.getElementById('modalEdit');

            document.getElementById('edit_iduser').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_password').value = "";

            const select = document.getElementById('edit_role');
            for (let opt of select.options) {
                if (opt.text === roleName) opt.selected = true;
            }

            modal.classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('modalEdit').classList.remove('active');
        }

        // click outside modal -> close
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener("click", e => {
                if (e.target === modal) modal.classList.remove("active");
            });
        });
    </script>

</body>

</html>