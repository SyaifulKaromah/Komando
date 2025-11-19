<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}
include '../../koneksi.php';

$id = $_GET['id'];
$iuran = $conn->query("SELECT * FROM aturan_kas WHERE id=$id")->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $jumlah = $_POST['jumlah'];
    $bulan  = $_POST['bulan'];
    $tahun  = $_POST['tahun'];

    $sql = "UPDATE aturan_kas SET jumlah='$jumlah', bulan='$bulan', tahun='$tahun' WHERE id=$id";
    if ($conn->query($sql) === TRUE) {
        header("Location: atur-iuran.php?updated=1");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}

$bulanList = [
    1=>"Januari",2=>"Februari",3=>"Maret",4=>"April",5=>"Mei",6=>"Juni",
    7=>"Juli",8=>"Agustus",9=>"September",10=>"Oktober",11=>"November",12=>"Desember"
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Iuran</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-lg rounded-lg w-full max-w-lg p-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Iuran</h2>
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-gray-700">Jumlah (Rp)</label>
                <input type="number" name="jumlah" value="<?= $iuran['jumlah'] ?>" required
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-gray-700">Bulan</label>
                <select name="bulan" required class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                    <?php foreach($bulanList as $num=>$nama): ?>
                        <option value="<?= $num ?>" <?= $iuran['bulan']==$num?"selected":"" ?>><?= $nama ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-700">Tahun</label>
                <input type="number" name="tahun" value="<?= $iuran['tahun'] ?>" required
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex justify-between">
                <a href="atur-iuran.php" class="px-4 py-2 bg-gray-400 text-white rounded-lg hover:bg-gray-500">Batal</a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
</body>
</html>
