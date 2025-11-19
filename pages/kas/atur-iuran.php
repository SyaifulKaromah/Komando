<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}
include '../../koneksi.php';

// simpan data iuran baru
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $jumlah = $_POST['jumlah'];
    $bulan  = $_POST['bulan'];
    $tahun  = $_POST['tahun'];

    $sql = "INSERT INTO aturan_kas (jumlah, bulan, tahun) VALUES ('$jumlah','$bulan','$tahun')";
    if ($conn->query($sql) === TRUE) {
        header("Location: atur-iuran.php?success=1");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}

// ambil daftar iuran yang sudah diatur
$iuran = $conn->query("SELECT * FROM aturan_kas ORDER BY tahun DESC, bulan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Atur Iuran Bulanan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-lg rounded-lg w-full max-w-3xl p-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Atur Iuran Bulanan</h2>

        <?php if(isset($_GET['success'])): ?>
            <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg">
                Iuran berhasil ditambahkan!
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div>
                <label class="block text-gray-700">Jumlah (Rp)</label>
                <input type="number" name="jumlah" required 
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-gray-700">Bulan</label>
                <select name="bulan" required class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
                    <?php 
                    $bulanList = [
                        1=>"Januari",2=>"Februari",3=>"Maret",4=>"April",5=>"Mei",6=>"Juni",
                        7=>"Juli",8=>"Agustus",9=>"September",10=>"Oktober",11=>"November",12=>"Desember"
                    ];
                    foreach($bulanList as $num=>$nama): ?>
                        <option value="<?= $num ?>"><?= $nama ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-gray-700">Tahun</label>
                <input type="number" name="tahun" value="<?= date('Y') ?>" required 
                       class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="md:col-span-3 flex justify-end mt-2">
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Simpan</button>
            </div>
        </form>

        <!-- daftar iuran -->
<h3 class="text-lg font-semibold mb-3">Daftar Iuran Bulanan</h3>
<div class="overflow-x-auto">
    <table class="w-full text-sm text-left text-gray-500 border">
        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
            <tr>
                <th class="px-6 py-3">Bulan</th>
                <th class="px-6 py-3">Tahun</th>
                <th class="px-6 py-3">Jumlah</th>
                <th class="px-6 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $iuran->fetch_assoc()): ?>
                <tr class="bg-white border-b">
                    <td class="px-6 py-4"><?= $bulanList[$row['bulan']] ?></td>
                    <td class="px-6 py-4"><?= $row['tahun'] ?></td>
                    <td class="px-6 py-4">Rp <?= number_format($row['jumlah'],0,',','.') ?></td>
                    <td class="px-6 py-4 flex gap-2">
                        <a href="edit-iuran.php?id=<?= $row['id'] ?>" 
                           class="px-3 py-1 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600">Edit</a>
                        <a href="hapus-iuran.php?id=<?= $row['id'] ?>" 
                           onclick="return confirm('Yakin ingin menghapus iuran ini?')" 
                           class="px-3 py-1 bg-red-600 text-white rounded-lg hover:bg-red-700">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>


        <div class="flex justify-between mt-6">
            <a href="../manajemen-kas.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">Kembali</a>
            <a href="../../dashboard.php" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Dashboard</a>
        </div>
    </div>
    
</body>
</html>
