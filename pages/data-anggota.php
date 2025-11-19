<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit;
}

include '../koneksi.php';
// Anggota baru bulan ini
$anggotaBaru = $conn->query("SELECT COUNT(*) AS baru FROM anggota WHERE MONTH(tanggal_bergabung) = MONTH(CURRENT_DATE()) AND YEAR(tanggal_bergabung) = YEAR(CURRENT_DATE())")->fetch_assoc()['baru'] ?? 0;

// Handle search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$jabatan_filter = isset($_GET['jabatan']) ? $_GET['jabatan'] : '';

// Build query with filters
$query = "SELECT * FROM anggota WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (nama LIKE ? OR email LIKE ? OR nim LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

if (!empty($jabatan_filter)) {
    $query .= " AND jabatan = ?";
    $params[] = $jabatan_filter;
    $types .= "s";
}

$query .= " ORDER BY tanggal_bergabung DESC";

// Prepare and execute statement
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get unique positions for filter dropdown
$jabatan_query = "SELECT DISTINCT jabatan FROM anggota WHERE jabatan IS NOT NULL AND jabatan != '' ORDER BY jabatan";
$jabatan_result = $conn->query($jabatan_query);
$jabatan_list = [];
while ($row = $jabatan_result->fetch_assoc()) {
    $jabatan_list[] = $row['jabatan'];
}

// Count total members for stats
$count_query = "SELECT COUNT(*) as total FROM anggota";
$count_result = $conn->query($count_query);
$total_members = $count_result->fetch_assoc()['total'];

// Count active members (assuming active if joined in last year)
$active_query = "SELECT COUNT(*) as active FROM anggota WHERE tanggal_bergabung >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
$active_result = $conn->query($active_query);
$active_members = $active_result->fetch_assoc()['active'];

// Count committee members (example: members with specific positions)
$committee_query = "SELECT COUNT(*) as committee FROM anggota WHERE jabatan IN ('Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara')";
$committee_result = $conn->query($committee_query);
$committee_members = $committee_result->fetch_assoc()['committee'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komando - Data Anggota</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../assets/images/logo-light.png">
    <link rel="stylesheet" href="../assets/css/style.css">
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
                <a href="manajemen-kas.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-money-bill-wave mr-3"></i>Manajemen Kas
                </a>
                <a href="manajemen-berkas.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-folder mr-3"></i>Manajemen Berkas
                </a>
                <a href="data-anggota.php" class="nav-item flex items-center px-4 py-3 text-white bg-blue-600 rounded-lg transition-colors">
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
    <div class="flex-1 flex flex-col overflow-hidden">
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gradient-to-br from-blue-50 to-indigo-100 p-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                <div>
                    <h2 class="text-3xl font-bold text-gray-800">Data Anggota</h2>
                    <p class="text-gray-600">Kelola informasi anggota organisasi</p>
                </div>
                <a href="anggota/tambah-anggota.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center">
                    <i class="fas fa-user-plus mr-2"></i>Tambah Anggota
                </a>
            </div>

            <!-- Stats Cards - Without Pertumbuhan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-blue-100 p-3 mr-4">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Anggota</p>
                        <p class="text-2xl font-bold text-gray-800"><?= $total_members ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-green-100 p-3 mr-4">
                        <i class="fas fa-user-plus text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Anggota Baru</p>
                        <p class="text-2xl font-bold text-gray-800">+<?= $anggotaBaru ?></p>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-4 mb-6">
                <form method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Cari anggota berdasarkan nama, email, atau NIM..." 
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    <div>
                        <select name="jabatan" class="w-full md:w-48 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua Jabatan</option>
                            <?php foreach($jabatan_list as $jabatan): ?>
                                <option value="<?= htmlspecialchars($jabatan) ?>" <?= $jabatan_filter == $jabatan ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($jabatan) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                        <a href="data-anggota.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 flex items-center">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Members Table -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 md:mb-0">Daftar Anggota</h3>
                    <div class="text-sm text-gray-600">
                        Menampilkan <?= $result->num_rows ?> dari <?= $total_members ?> anggota
                    </div>
                </div>
                
                <?php if ($result->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-600">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                            <tr>
                                <th class="px-6 py-3">Nama Lengkap</th>
                                <th class="px-6 py-3">NIM/ID</th>
                                <th class="px-6 py-3">Jabatan</th>
                                <th class="px-6 py-3">Tanggal Bergabung</th>
                                <th class="px-6 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr class="bg-white border-b hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                    <div class="flex items-center space-x-3">
                                        <img class="w-10 h-10 rounded-full" src="<?= htmlspecialchars($row['avatar']) ?>" alt="Avatar <?= htmlspecialchars($row['nama']) ?>" onerror="this.src='../assets/images/avatars/ava-light.png'">
                                        <div>
                                            <p class="font-semibold"><?= htmlspecialchars($row['nama']) ?></p>
                                            <p class="text-xs text-gray-500"><?= htmlspecialchars($row['email']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4"><?= htmlspecialchars($row['nim']) ?></td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                        <?= htmlspecialchars($row['jabatan']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4"><?= date("d M Y", strtotime($row['tanggal_bergabung'])) ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center space-x-3">
                                        <a href="anggota/edit-anggota.php?id=<?= $row['id'] ?>" class="text-green-600 hover:text-green-800" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="anggota/hapus-anggota.php?id=<?= $row['id'] ?>" 
                                           onclick="return confirmDelete('<?= htmlspecialchars(addslashes($row['nama'])) ?>')" 
                                           class="text-red-600 hover:text-red-800" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-12">
                    <i class="fas fa-users text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-medium text-gray-700 mb-2">Tidak ada anggota ditemukan</h3>
                    <p class="text-gray-500 mb-6">Coba ubah filter pencarian atau tambahkan anggota baru</p>
                    <a href="anggota/tambah-anggota.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 inline-flex items-center">
                        <i class="fas fa-user-plus mr-2"></i>Tambah Anggota
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
// Enhanced delete confirmation
function confirmDelete(memberName) {
    return confirm(`Apakah Anda yakin ingin menghapus anggota "${memberName}"? Tindakan ini tidak dapat dibatalkan.`);
}

// Toggle sidebar for mobile
document.getElementById('sidebarToggle').addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('-translate-x-full');
});

document.getElementById('sidebarClose').addEventListener('click', function() {
    document.getElementById('sidebar').classList.add('-translate-x-full');
});

// Add search functionality to the existing search input
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[placeholder*="Cari anggota"]');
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

<script src="../assets/js/dashboard.js"></script>
</body>
</html>