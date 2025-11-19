<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}
include '../../koneksi.php';

$id = $_GET['id'];

// ambil data pembayaran
$pembayaran = $conn->query("SELECT * FROM pembayaran_kas WHERE id=$id")->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $jumlah = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];

    $sql = "UPDATE pembayaran_kas SET jumlah='$jumlah', tanggal='$tanggal' WHERE id=$id";
    if ($conn->query($sql) === TRUE) {
        header("Location: detail-kas.php?id=".$pembayaran['anggota_id']."&updated=1");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Pembayaran Kas</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
  <div class="bg-white shadow-lg rounded-lg w-full max-w-lg p-8">
    <h2 class="text-2xl font-bold mb-6">Edit Pembayaran</h2>
    <form method="POST" class="space-y-4">
      <div>
        <label class="block text-gray-700">Jumlah Bayar</label>
        <input type="number" name="jumlah" value="<?= $pembayaran['jumlah'] ?>" required
               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
      </div>
      <div>
        <label class="block text-gray-700">Tanggal</label>
        <input type="date" name="tanggal" value="<?= $pembayaran['tanggal'] ?>" required
               class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
      </div>
      <div class="flex justify-between mt-6">
        <a href="detail-kas.php?id=<?= $pembayaran['anggota_id'] ?>" class="px-4 py-2 bg-gray-400 text-white rounded-lg hover:bg-gray-500">Batal</a>
        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Simpan</button>
      </div>
    </form>
  </div>
</body>
</html>
