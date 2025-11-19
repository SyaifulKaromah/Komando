<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit;
}
include '../koneksi.php';

// Handle search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// ambil tahun sekarang
$tahun = date("Y");

// hitung total kewajiban (sum aturan kas sampai bulan ini) dengan prepared statement
$aturan_stmt = $conn->prepare("SELECT SUM(jumlah) as total_wajib FROM aturan_kas WHERE tahun = ?");
$aturan_stmt->bind_param("i", $tahun);
$aturan_stmt->execute();
$aturan_result = $aturan_stmt->get_result();
$total_wajib = $aturan_result->fetch_assoc()['total_wajib'] ?? 0;

// Build query for members with filters
$anggota_query = "SELECT * FROM anggota WHERE 1=1";
$anggota_params = [];
$anggota_types = "";

if (!empty($search)) {
    $anggota_query .= " AND (nama LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $anggota_params = array_merge($anggota_params, [$search_term, $search_term]);
    $anggota_types .= "ss";
}

$anggota_query .= " ORDER BY nama ASC";

// Prepare and execute member statement
$anggota_stmt = $conn->prepare($anggota_query);
if (!empty($anggota_params)) {
    $anggota_stmt->bind_param($anggota_types, ...$anggota_params);
}
$anggota_stmt->execute();
$anggota = $anggota_stmt->get_result();

$totalKas = 0;
$totalBelum = 0;
$totalAnggota = 0;
$totalLunas = 0;
$dataAnggota = [];

while ($a = $anggota->fetch_assoc()) {
    $totalAnggota++;

    // total pembayaran anggota ini dengan prepared statement
    $pembayaran_stmt = $conn->prepare("SELECT SUM(jumlah) as total_bayar FROM pembayaran_kas WHERE anggota_id = ?");
    $pembayaran_stmt->bind_param("i", $a['id']);
    $pembayaran_stmt->execute();
    $pembayaran_result = $pembayaran_stmt->get_result();
    $total_bayar = $pembayaran_result->fetch_assoc()['total_bayar'] ?? 0;

    // sisa kewajiban
    $sisa = $total_wajib - $total_bayar;

    if ($sisa <= 0) {
        $status = "Lunas";
        $totalLunas++;
    } else {
        $status = "Belum Lunas";
        $totalBelum += $sisa;
    }

    // Apply status filter
    if (!empty($status_filter) && $status_filter !== $status) {
        $totalAnggota--;
        if ($status === "Lunas") $totalLunas--;
        if ($status === "Belum Lunas") $totalBelum -= $sisa;
        $totalKas -= $total_bayar;
        continue;
    }

    $totalKas += $total_bayar;

    $dataAnggota[] = [
        "id" => $a['id'],
        "nama" => $a['nama'],
        "email" => $a['email'],
        "total_bayar" => $total_bayar,
        "sisa" => $sisa,
        "status" => $status
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Komando - Manajemen Kas</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="icon" type="image/png" href="../assets/images/logo-light.png">
  <link rel="stylesheet" href="../assets/css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
  <!-- Header -->
<header class="bg-white shadow-lg border-b-4 border-blue-500 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-2 sm:px-4 lg:px-8">
        <div class="flex justify-between items-center py-3 md:py-4">
            <div class="flex items-center space-x-2 md:space-x-4">
                <button id="sidebarToggle" class="lg:hidden p-2 rounded-md text-gray-600 hover:bg-gray-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div class="flex items-center space-x-2 md:space-x-3">
                    <img src="../assets/images/logo-light.png" alt="Komando Logo" class="w-8 h-8">
                    <div class="hidden sm:block">
                        <h1 class="text-lg md:text-2xl font-bold text-gray-800">Komando</h1>
                        <p class="text-xs md:text-sm text-gray-600">Komunikasi dan Manajemen Organisasi</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center space-x-2 md:space-x-4">
                <div class="flex items-center space-x-1 md:space-x-2">
                    <img src="../assets/images/avatars/ava-light.png" alt="Admin Avatar" class="w-7 h-7 md:w-8 md:h-8 rounded-full">
                    <span class="hidden md:block text-sm font-medium text-gray-700"><?= htmlspecialchars($_SESSION['name']); ?></span>
                </div>
                <a href="../logout.php" class="inline-flex items-center gap-x-1.5 px-3 py-1 bg-red-100 text-red-600 text-xs font-semibold rounded-full hover:bg-red-200">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
</header>

<div class="flex h-screen bg-gray-100">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-xl transform -translate-x-full lg:translate-x-0 sidebar-transition lg:static lg:inset-0">
        <div class="flex flex-col h-full">
            <div class="lg:hidden flex justify-end p-4">
                <button id="sidebarClose" class="p-2 rounded-md text-gray-600 hover:bg-gray-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <nav class="flex-1 px-3 md:px-4 py-2 md:py-6 space-y-1 md:space-y-2 overflow-y-auto">
                <a href="../dashboard.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
                </a>
                <a href="manajemen-kas.php" class="nav-item flex items-center px-4 py-3 text-white bg-blue-600 rounded-lg transition-colors">
                    <i class="fas fa-money-bill-wave mr-3"></i>Manajemen Kas
                </a>
                <a href="manajemen-berkas.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-folder mr-3"></i>Manajemen Berkas
                </a>
                <a href="data-anggota.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-users mr-3"></i>Data Anggota
                </a>
                <a href="program-kerja.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-tasks mr-3"></i>Program Kerja
                </a>
                <a href="kepanitiaan.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-user-friends mr-3"></i>Kepanitiaan
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gradient-to-br from-blue-50 to-indigo-100 p-6">
        <div class="max-w-9xl mx-auto">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                <div>
                    <h2 class="text-3xl font-bold text-gray-800 mb-2">Manajemen Kas</h2>
                    <p class="text-gray-600">Kelola pembayaran kas anggota organisasi</p>
                </div>
                <div class="flex space-x-3">
                    <a href="kas/tambah-kas.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
                        <i class="fas fa-plus mr-2"></i>Tambah Pembayaran
                    </a>
                    <a href="kas/atur-iuran.php" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition flex items-center">
                        <i class="fas fa-cog mr-2"></i>Atur Iuran
                    </a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-green-100 p-3 mr-4">
                        <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Kas Terkumpul</p>
                        <p class="text-2xl font-bold text-gray-800">Rp <?= number_format($totalKas,0,',','.') ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-yellow-100 p-3 mr-4">
                        <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Tunggakan</p>
                        <p class="text-2xl font-bold text-gray-800">Rp <?= number_format($totalBelum,0,',','.') ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-blue-100 p-3 mr-4">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Anggota Lunas</p>
                        <p class="text-2xl font-bold text-gray-800"><?= $totalLunas ?> / <?= $totalAnggota ?></p>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-4 mb-6">
                <form method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Cari anggota..." 
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    <div>
                        <select name="status" class="w-full md:w-48 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua Status</option>
                            <option value="Lunas" <?= $status_filter == 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                            <option value="Belum Lunas" <?= $status_filter == 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                        <a href="manajemen-kas.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 flex items-center">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Members Table -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 md:mb-0">Daftar Status Kas Anggota</h3>
                    <div class="text-sm text-gray-600">
                        Menampilkan <?= count($dataAnggota) ?> dari <?= $totalAnggota ?> anggota
                    </div>
                </div>

                <?php if (count($dataAnggota) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-600">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                            <tr>
                                <th class="px-6 py-3">Nama Anggota</th>
                                <th class="px-6 py-3">Total Dibayar</th>
                                <th class="px-6 py-3">Sisa Tunggakan</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($dataAnggota as $row): ?>
                            <tr class="bg-white border-b hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    <div>
                                        <p class="font-semibold"><?= htmlspecialchars($row['nama']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($row['email']) ?></p>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-medium text-green-600">
                                    Rp <?= number_format($row['total_bayar'],0,',','.') ?>
                                </td>
                                <td class="px-6 py-4 font-medium <?= $row['sisa'] > 0 ? 'text-red-600' : 'text-gray-500' ?>">
                                    Rp <?= number_format(max($row['sisa'],0),0,',','.') ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if($row['status']=="Lunas"): ?>
                                        <span class="px-3 py-1 text-xs font-semibold bg-green-100 text-green-700 rounded-full flex items-center w-fit">
                                            <i class="fas fa-check-circle mr-1"></i> Lunas
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 text-xs font-semibold bg-yellow-100 text-yellow-700 rounded-full flex items-center w-fit">
                                            <i class="fas fa-clock mr-1"></i> Belum Lunas
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center space-x-3">
                                        <a href="kas/tambah-kas.php?anggota_id=<?= $row['id'] ?>" class="text-blue-600 hover:text-blue-800 flex items-center" title="Tambah Pembayaran">
                                            <i class="fas fa-plus-circle mr-1"></i>
                                        </a>
                                        <a href="kas/detail-kas.php?id=<?= $row['id'] ?>" class="text-indigo-600 hover:text-indigo-800 flex items-center" title="Detail Pembayaran">
                                            <i class="fas fa-eye mr-1"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-12">
                    <i class="fas fa-money-bill-wave text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-medium text-gray-700 mb-2">Tidak ada anggota ditemukan</h3>
                    <p class="text-gray-500 mb-6">Coba ubah filter pencarian atau tambahkan anggota baru</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
// Toggle sidebar for mobile
document.getElementById('sidebarToggle').addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('-translate-x-full');
});

document.getElementById('sidebarClose').addEventListener('click', function() {
    document.getElementById('sidebar').classList.add('-translate-x-full');
});

// Add search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[placeholder="Cari anggota..."]');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const form = this.closest('form');
                if (form) {
                    form.submit();
                }
            }
        });
    }
});
</script>
</body>
</html>