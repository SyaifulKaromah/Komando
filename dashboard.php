<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.html");
    exit;
}

include 'koneksi.php';

// === Ambil data dari database ===

// Total anggota
$totalAnggota = $conn->query("SELECT COUNT(*) AS jml FROM anggota")->fetch_assoc()['jml'] ?? 0;

// Total kas (saldo)
$totalKas = $conn->query("SELECT SUM(jumlah) AS total FROM pembayaran_kas")->fetch_assoc()['total'] ?? 0;

// Program aktif
$programAktif = $conn->query("SELECT COUNT(*) AS aktif FROM program_kerja WHERE status='Sedang Berjalan'")->fetch_assoc()['aktif'] ?? 0;

// Total file tersimpan
$totalFiles = $conn->query("SELECT COUNT(*) AS jml FROM files")->fetch_assoc()['jml'] ?? 0;

// Anggota baru bulan ini
$anggotaBaru = $conn->query("SELECT COUNT(*) AS baru FROM anggota WHERE MONTH(tanggal_bergabung) = MONTH(CURRENT_DATE()) AND YEAR(tanggal_bergabung) = YEAR(CURRENT_DATE())")->fetch_assoc()['baru'] ?? 0;

// Program selesai
$programSelesai = $conn->query("SELECT COUNT(*) AS selesai FROM program_kerja WHERE status='Selesai'")->fetch_assoc()['selesai'] ?? 0;

// Recent activities (last 5 programs)
$recentPrograms = $conn->query("SELECT nama_program, status, tanggal_pelaksanaan FROM program_kerja ORDER BY tanggal_pelaksanaan DESC LIMIT 5");

// Recent members (last 3 members)
$recentMembers = $conn->query("SELECT nama, tanggal_bergabung FROM anggota ORDER BY tanggal_bergabung DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komando - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="assets/images/logo-light.png">
    <link rel="stylesheet" href="assets/css/dashboard.css">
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
                    <img src="assets/images/logo-light.png" alt="Komando Logo" class="w-8 h-8">
                    <div class="hidden sm:block">
                        <h1 class="text-lg md:text-2xl font-bold text-gray-800">Komando</h1>
                        <p class="text-xs md:text-sm text-gray-600">Komunikasi dan Manajemen Organisasi</p>
                    </div>
                </div>
            </div>
            <div class="flex items-center space-x-2 md:space-x-4">
                <div class="flex items-center space-x-1 md:space-x-2">
                    <img src="assets/images/avatars/ava-light.png" alt="Admin Avatar" class="w-7 h-7 md:w-8 md:h-8 rounded-full">
                    <span class="hidden md:block text-sm font-medium text-gray-700">
                        <?= htmlspecialchars($_SESSION['name']); ?>
                    </span>
                </div>
                <a href="logout.php" class="inline-flex items-center gap-x-1.5 px-3 py-1 bg-red-100 text-red-600 text-xs font-semibold rounded-full hover:bg-red-200">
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
                <a href="dashboard.php" class="nav-item flex items-center px-4 py-3 text-white bg-blue-600 rounded-lg transition-colors">
                    <i class="fas fa-tachometer-alt mr-3"></i>Dashboard
                </a>
                <a href="pages/manajemen-kas.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-money-bill-wave mr-3"></i>Manajemen Kas
                </a>
                <a href="pages/manajemen-berkas.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-folder mr-3"></i>Manajemen Berkas
                </a>
                <a href="pages/data-anggota.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-users mr-3"></i>Data Anggota
                </a>
                <a href="pages/program-kerja.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-tasks mr-3"></i>Program Kerja
                </a>
                <a href="pages/kepanitiaan.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-user-friends mr-3"></i>Kepanitiaan
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gradient-to-br from-blue-50 to-indigo-100 p-6">
        <div class="max-w-9xl mx-auto">
            <!-- Welcome Section -->
            <div class="mb-8">
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Dashboard</h2>
                <p class="text-gray-600">Selamat datang kembali, <?= htmlspecialchars($_SESSION['name']); ?>! Berikut ringkasan organisasi Anda.</p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-center">
                        <div class="rounded-full bg-blue-100 p-3 mr-4">
                            <i class="fas fa-users text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Total Anggota</p>
                            <p class="text-2xl font-bold text-gray-800"><?= $totalAnggota; ?></p>
                        </div>
                    </div>
                    <?php if ($anggotaBaru > 0): ?>
                    <div class="mt-2 text-xs text-green-600">
                        <i class="fas fa-arrow-up mr-1"></i><?= $anggotaBaru ?> baru bulan ini
                    </div>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-center">
                        <div class="rounded-full bg-green-100 p-3 mr-4">
                            <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Saldo Kas</p>
                            <p class="text-2xl font-bold text-gray-800">Rp <?= number_format($totalKas, 0, ',', '.'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-center">
                        <div class="rounded-full bg-purple-100 p-3 mr-4">
                            <i class="fas fa-tasks text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Program Aktif</p>
                            <p class="text-2xl font-bold text-gray-800"><?= $programAktif; ?></p>
                        </div>
                    </div>
                    <div class="mt-2 text-xs text-gray-600">
                        <?= $programSelesai ?> program selesai
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-center">
                        <div class="rounded-full bg-orange-100 p-3 mr-4">
                            <i class="fas fa-folder text-orange-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Berkas Tersimpan</p>
                            <p class="text-2xl font-bold text-gray-800"><?= $totalFiles; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Recent Programs -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Program Terbaru</h3>
                        <a href="pages/program-kerja.php" class="text-blue-600 text-sm hover:text-blue-800 flex items-center">
                            Lihat semua <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    <div class="space-y-4">
                        <?php if ($recentPrograms->num_rows > 0): ?>
                            <?php while ($program = $recentPrograms->fetch_assoc()): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($program['nama_program']) ?></p>
                                        <p class="text-xs text-gray-500"><?= date("d M Y", strtotime($program['tanggal_pelaksanaan'])) ?></p>
                                    </div>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?= $program['status'] == 'Selesai' ? 'bg-green-100 text-green-700' : 
                                           ($program['status'] == 'Sedang Berjalan' ? 'bg-blue-100 text-blue-700' : 'bg-yellow-100 text-yellow-700') ?>">
                                        <?= htmlspecialchars($program['status']) ?>
                                    </span>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-gray-500 text-sm text-center py-4">Belum ada program kerja</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Members -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Anggota Baru</h3>
                        <a href="pages/data-anggota.php" class="text-blue-600 text-sm hover:text-blue-800 flex items-center">
                            Lihat semua <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    <div class="space-y-4">
                        <?php if ($recentMembers->num_rows > 0): ?>
                            <?php while ($member = $recentMembers->fetch_assoc()): ?>
                                <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                                    <div class="rounded-full bg-blue-100 p-2 mr-3">
                                        <i class="fas fa-user text-blue-600"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($member['nama']) ?></p>
                                        <p class="text-xs text-gray-500">Bergabung <?= date("d M Y", strtotime($member['tanggal_bergabung'])) ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-gray-500 text-sm text-center py-4">Belum ada anggota</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Aksi Cepat</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="pages/manajemen-kas.php" class="quick-action p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors text-center group">
                        <i class="fas fa-money-bill-wave text-blue-600 text-2xl mb-2"></i>
                        <p class="font-medium text-gray-800">Kelola Kas</p>
                        <p class="text-xs text-gray-500">Lihat pembayaran</p>
                    </a>
                    <a href="pages/proker/tambah-program.php" class="quick-action p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors text-center group">
                        <i class="fas fa-tasks text-green-600 text-2xl mb-2"></i>
                        <p class="font-medium text-gray-800">Program Kerja</p>
                        <p class="text-xs text-gray-500">Buat program baru</p>
                    </a>
                    <a href="pages/anggota/tambah-anggota.php" class="quick-action p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors text-center group">
                        <i class="fas fa-users text-purple-600 text-2xl mb-2"></i>
                        <p class="font-medium text-gray-800">Data Anggota</p>
                        <p class="text-xs text-gray-500">Tambah anggota</p>
                    </a>
                    <a href="pages/manajemen-berkas.php" class="quick-action p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors text-center group">
                        <i class="fas fa-folder text-orange-600 text-2xl mb-2"></i>
                        <p class="font-medium text-gray-800">Berkas</p>
                        <p class="text-xs text-gray-500">Upload dokumen</p>
                    </a>
                </div>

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

// === Animasi Fade-in pada Scroll ===
const elements = document.querySelectorAll('.fade-in');
const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('opacity-100', 'translate-y-0');
        }
    });
}, { threshold: 0.1 });

elements.forEach(el => {
    el.classList.add('opacity-0', 'translate-y-6', 'transition-all', 'duration-700', 'ease-out');
    observer.observe(el);
});

// === Efek Bounce hanya pada Aksi Cepat ===
const quickActions = document.querySelectorAll('.quick-action');
quickActions.forEach(btn => {
    btn.classList.add('transition-transform', 'duration-300', 'ease-in-out');
    btn.addEventListener('mouseenter', () => {
        btn.classList.add('scale-[1.08]', 'shadow-lg');
    });
    btn.addEventListener('mouseleave', () => {
        btn.classList.remove('scale-[1.08]', 'shadow-lg');
    });
});

// === Loading Fade In ===
window.addEventListener('load', () => {
    document.body.style.opacity = 0;
    document.body.classList.add('transition-opacity', 'duration-700');
    setTimeout(() => document.body.style.opacity = 1, 100);
});


</script>

</body>
</html>