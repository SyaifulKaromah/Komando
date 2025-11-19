<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}
include '../../koneksi.php';

$anggota_id = $_GET['id'] ?? 0;

// ambil data anggota
$anggota = $conn->query("SELECT * FROM anggota WHERE id=$anggota_id")->fetch_assoc();

// ambil daftar pembayaran anggota ini
$pembayaran = $conn->query("SELECT * FROM pembayaran_kas WHERE anggota_id=$anggota_id ORDER BY tanggal DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Detail Pembayaran Kas</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="max-w-4xl mx-auto p-6">
    <h2 class="text-2xl font-bold mb-4">Detail Pembayaran - <?= $anggota['nama'] ?></h2>

    <table class="w-full text-sm text-left text-gray-600 border">
      <thead class="bg-gray-100 text-gray-700">
        <tr>
          <th class="px-4 py-2">Tanggal</th>
          <th class="px-4 py-2">Jumlah</th>
          <th class="px-4 py-2">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $pembayaran->fetch_assoc()): ?>
        <tr class="border-b bg-white">
          <td class="px-4 py-2"><?= $row['tanggal'] ?></td>
          <td class="px-4 py-2">Rp <?= number_format($row['jumlah'],0,',','.') ?></td>
          <td class="px-4 py-2 space-x-2">
            <a href="edit-kas.php?id=<?= $row['id'] ?>" class="px-3 py-1 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600">Edit</a>
            <a href="hapus-kas.php?id=<?= $row['id'] ?>&anggota_id=<?= $anggota_id ?>" onclick="return confirm('Yakin hapus pembayaran ini?')" class="px-3 py-1 bg-red-600 text-white rounded-lg hover:bg-red-700">Hapus</a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>

    <div class="mt-6">
      <a href="../manajemen-kas.php" class="px-4 py-2 bg-gray-400 text-white rounded-lg hover:bg-gray-500">Kembali</a>
    </div>
  </div>
</body>
</html>
