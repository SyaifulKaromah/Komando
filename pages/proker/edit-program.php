<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit;
}

include '../../koneksi.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: ../program-kerja.php");
    exit;
}

$program = $conn->query("SELECT * FROM program_kerja WHERE id = '$id'")->fetch_assoc();
if (!$program) {
    header("Location: ../program-kerja.php");
    exit;
}

$anggota = $conn->query("SELECT id, nama FROM anggota ORDER BY nama ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama_program'];
    $deskripsi = $_POST['deskripsi'];
    $penanggung_jawab = $_POST['penanggung_jawab'];
    $tanggal = $_POST['tanggal_pelaksanaan'];
    $status = $_POST['status'];
    $progress = $_POST['progress'];

    $res = $conn->query("SELECT nama FROM anggota WHERE id = '$penanggung_jawab'");
    $nama_penanggung = $res->fetch_assoc()['nama'] ?? $program['penanggung_jawab'];

    $stmt = $conn->prepare("UPDATE program_kerja SET nama_program=?, deskripsi=?, penanggung_jawab=?, tanggal_pelaksanaan=?, status=?, progress=? WHERE id=?");
    $stmt->bind_param("sssssii", $nama, $deskripsi, $nama_penanggung, $tanggal, $status, $progress, $id);
    $stmt->execute();

    header("Location: ../program-kerja.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Program - Komando</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../../assets/images/logo-light.png">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-lg rounded-lg w-full max-w-lg p-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Edit Program Kerja</h2>

    <form method="POST" class="space-y-4">
        <div>
            <label class="block font-medium mb-1">Nama Program</label>
            <input type="text" name="nama_program" value="<?= htmlspecialchars($program['nama_program']); ?>" required class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
        </div>

        <div>
            <label class="block font-medium mb-1">Deskripsi</label>
            <textarea name="deskripsi" rows="3" class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200"><?= htmlspecialchars($program['deskripsi']); ?></textarea>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block font-medium mb-1">Penanggung Jawab</label>
                <select name="penanggung_jawab" required class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
                    <?php while ($row = $anggota->fetch_assoc()): ?>
                        <option value="<?= $row['id']; ?>" <?= $row['nama'] == $program['penanggung_jawab'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($row['nama']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="block font-medium mb-1">Tanggal Pelaksanaan</label>
                <input type="date" name="tanggal_pelaksanaan" value="<?= $program['tanggal_pelaksanaan']; ?>" class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block font-medium mb-1">Status</label>
                <select name="status" class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
                    <?php foreach (['Direncanakan', 'Sedang Berjalan', 'Selesai'] as $s): ?>
                        <option <?= $s == $program['status'] ? 'selected' : ''; ?>><?= $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-medium mb-1">Progress (%)</label>
                <input type="number" name="progress" min="0" max="100" value="<?= $program['progress']; ?>" class="w-full p-2 border rounded-lg focus:ring focus:ring-blue-200">
            </div>
        </div>

        <button type="submit" class="w-full py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700">
            Simpan Perubahan
        </button>
    </form>

    <div class="flex justify-between mt-6">
        <a href="../../dashboard.php" class="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition">
            Dashboard
        </a>
        <a href="../program-kerja.php" class="px-4 py-2 bg-blue-100 text-blue-700 font-medium rounded-lg hover:bg-blue-200 transition">
            ← Kembali
        </a>
    </div>
</main>

</body>
</html>
