<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit;
}

include '../../koneksi.php';

// Ambil data berdasarkan ID
$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM kepanitiaan WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!');window.location='kepanitiaan.php';</script>";
    exit;
}

// Ambil daftar program & anggota
$programs = $conn->query("SELECT id, nama_program FROM program_kerja ORDER BY nama_program ASC");
$anggota = $conn->query("SELECT id, nama, jabatan FROM anggota ORDER BY nama ASC");

// Update data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_program = $_POST['id_program'];
    $id_anggota = $_POST['id_anggota'];
    $posisi = $_POST['posisi'];

    $update = $conn->prepare("UPDATE kepanitiaan SET id_program=?, id_anggota=?, posisi=? WHERE id=?");
    $update->bind_param("iisi", $id_program, $id_anggota, $posisi, $id);
    $update->execute();

    header("Location: ../kepanitiaan.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Kepanitiaan - Komando</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../assets/images/logo-light.png">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen text-gray-800">

<main class="max-w-3xl mx-auto bg-white p-8 mt-10 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold mb-6 text-gray-800">Edit Kepanitiaan</h2>

    <form method="POST" class="space-y-4">
        <div>
            <label class="block font-medium mb-1">Program Kerja</label>
            <select name="id_program" required class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
                <?php while ($p = $programs->fetch_assoc()): ?>
                    <option value="<?= $p['id']; ?>" <?= $p['id'] == $data['id_program'] ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($p['nama_program']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label class="block font-medium mb-1">Anggota</label>
            <select name="id_anggota" required class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
                <?php while ($a = $anggota->fetch_assoc()): ?>
                    <option value="<?= $a['id']; ?>" <?= $a['id'] == $data['id_anggota'] ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($a['nama']); ?> - <?= htmlspecialchars($a['jabatan']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label class="block font-medium mb-1">Posisi</label>
            <input type="text" name="posisi" value="<?= htmlspecialchars($data['posisi']); ?>" required class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
        </div>

        <button type="submit" class="w-full py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700">Update</button>
    </form>

    <div class="flex justify-end mt-6 space-x-3">
        <a href="../../dashboard.php" class="px-5 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition">Dashboard</a>
        <a href="../kepanitiaan.php" class="px-5 py-2 bg-blue-100 text-blue-700 font-medium rounded-lg hover:bg-blue-200 transition">← Kembali</a>
    </div>
</main>

</body>
</html>
