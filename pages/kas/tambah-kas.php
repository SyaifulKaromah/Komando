<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}
include '../../koneksi.php';

// jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $anggota_id = $_POST['anggota_id'];
    $jumlah     = $_POST['jumlah'];
    $tanggal    = $_POST['tanggal'];

    $sql = "INSERT INTO pembayaran_kas (anggota_id, jumlah, tanggal) 
            VALUES ('$anggota_id', '$jumlah', '$tanggal')";
    if ($conn->query($sql) === TRUE) {
        header("Location: ../manajemen-kas.php?success=1");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}

// ambil daftar anggota
$anggota = $conn->query("SELECT id, nama FROM anggota");

// default anggota kalau dipanggil dari query string ?anggota_id=xx
$defaultAnggota = $_GET['anggota_id'] ?? "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Pembayaran Kas</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-lg rounded-lg w-full max-w-lg p-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Tambah Pembayaran Kas</h2>

        <form method="POST" class="space-y-4">
            <!-- pilih anggota -->
            <div>
                <label class="block text-gray-700">Nama Anggota</label>
                <select name="anggota_id" required 
                        class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih Anggota --</option>
                    <?php while($a = $anggota->fetch_assoc()): ?>
                        <option value="<?= $a['id'] ?>" <?= $defaultAnggota==$a['id'] ? "selected":"" ?>>
                            <?= $a['nama'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- jumlah bayar -->
            <div>
                <label class="block text-gray-700">Jumlah Bayar (Rp)</label>
                <input type="number" name="jumlah" required 
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- tanggal -->
            <div>
                <label class="block text-gray-700">Tanggal</label>
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- tombol -->
            <div class="flex justify-between mt-6">
                <a href="../manajemen-kas.php" class="px-4 py-2 bg-red-400 text-white rounded-lg hover:bg-red-500">Batal</a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
</body>
</html>
