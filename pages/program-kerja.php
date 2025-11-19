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

// Build query with filters
$query = "SELECT * FROM program_kerja WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (nama_program LIKE ? OR deskripsi LIKE ? OR penanggung_jawab LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

if (!empty($status_filter) && in_array($status_filter, ['Direncanakan', 'Sedang Berjalan', 'Selesai'])) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$query .= " ORDER BY tanggal_pelaksanaan DESC";

// Prepare and execute statement
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Count total programs for stats
$count_query = "SELECT status, COUNT(*) as count FROM program_kerja GROUP BY status";
$count_result = $conn->query($count_query);
$status_counts = [];
while ($row = $count_result->fetch_assoc()) {
    $status_counts[$row['status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komando - Program Kerja</title>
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
                <a href="data-anggota.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-users mr-3"></i>Data Anggota
                </a>
                <a href="program-kerja.php" class="nav-item flex items-center px-4 py-3 text-white bg-blue-600 rounded-lg transition-colors">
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
                    <h2 class="text-3xl font-bold text-gray-800">Program Kerja</h2>
                    <p class="text-gray-600">Kelola program kerja dan kegiatan organisasi</p>
                </div>
                <a href="proker/tambah-program.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center">
                    <i class="fas fa-plus mr-2"></i>Tambah Program
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-blue-100 p-3 mr-4">
                        <i class="fas fa-tasks text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Program</p>
                        <p class="text-2xl font-bold text-gray-800"><?= $result->num_rows ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-green-100 p-3 mr-4">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Selesai</p>
                        <p class="text-2xl font-bold text-gray-800"><?= $status_counts['Selesai'] ?? 0 ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 flex items-center">
                    <div class="rounded-full bg-blue-100 p-3 mr-4">
                        <i class="fas fa-clock text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Berjalan</p>
                        <p class="text-2xl font-bold text-gray-800"><?= ($status_counts['Sedang Berjalan'] ?? 0) + ($status_counts['Direncanakan'] ?? 0) ?></p>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-4 mb-6">
                <form method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Cari program kerja..." 
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    <div>
                        <select name="status" class="w-full md:w-48 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua Status</option>
                            <option value="Direncanakan" <?= $status_filter == 'Direncanakan' ? 'selected' : '' ?>>Direncanakan</option>
                            <option value="Sedang Berjalan" <?= $status_filter == 'Sedang Berjalan' ? 'selected' : '' ?>>Sedang Berjalan</option>
                            <option value="Selesai" <?= $status_filter == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center">
                            <i class="fas fa-filter mr-2"></i>Filter
                        </button>
                        <a href="program-kerja.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 flex items-center">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Programs Grid -->
            <?php if ($result->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                <?php while ($row = $result->fetch_assoc()): ?>
                <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition flex flex-col h-full">
                    <div class="flex-1">
                        <div class="flex justify-between items-start mb-3">
                            <h3 class="font-bold text-lg text-gray-800"><?= htmlspecialchars($row['nama_program']); ?></h3>
                            <?php
                            $warna = [
                                'Direncanakan' => 'bg-yellow-100 text-yellow-700',
                                'Sedang Berjalan' => 'bg-blue-100 text-blue-700',
                                'Selesai' => 'bg-green-100 text-green-700'
                            ][$row['status']];
                            ?>
                            <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $warna; ?>">
                                <?= htmlspecialchars($row['status']); ?>
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 mb-4"><?= htmlspecialchars($row['deskripsi']); ?></p>

                        <div class="mb-4">
                            <div class="flex justify-between mb-1">
                                <span class="text-sm text-gray-700">Progress</span>
                                <span class="text-sm font-medium text-blue-700"><?= $row['progress']; ?>%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                <div class="h-2.5 rounded-full bg-blue-600" style="width: <?= $row['progress']; ?>%"></div>
                            </div>
                        </div>

                        <div class="text-sm text-gray-500 space-y-1">
                            <p><strong>Penanggung Jawab:</strong> <?= htmlspecialchars($row['penanggung_jawab']); ?></p>
                            <p><strong>Tanggal Pelaksanaan:</strong> <?= date("d M Y", strtotime($row['tanggal_pelaksanaan'])); ?></p>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end space-x-2 pt-4 border-t border-gray-100">
                        <a href="proker/edit-program.php?id=<?= $row['id']; ?>" class="text-sm font-medium text-blue-600 hover:text-blue-800 flex items-center">
                            <i class="fas fa-edit mr-1"></i> Edit
                        </a>
                        <a href="proker/hapus-program.php?id=<?= $row['id']; ?>" 
                           onclick="return confirmDelete('<?= htmlspecialchars(addslashes($row['nama_program'])) ?>')" 
                           class="text-sm font-medium text-red-600 hover:text-red-800 flex items-center">
                            <i class="fas fa-trash mr-1"></i> Hapus
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <!-- Empty State -->
            <div class="bg-white rounded-xl shadow-md p-12 text-center">
                <div class="max-w-md mx-auto">
                    <i class="fas fa-tasks text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-medium text-gray-700 mb-2">Belum ada program kerja</h3>
                    <p class="text-gray-500 mb-6">Mulai dengan membuat program kerja pertama Anda</p>
                    <a href="proker/tambah-program.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 inline-flex items-center">
                        <i class="fas fa-plus mr-2"></i>Tambah Program
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
// Enhanced delete confirmation
function confirmDelete(programName) {
    return confirm(`Apakah Anda yakin ingin menghapus program "${programName}"? Tindakan ini tidak dapat dibatalkan.`);
}

// Toggle sidebar for mobile
document.getElementById('sidebarToggle').addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('-translate-x-full');
});

document.getElementById('sidebarClose').addEventListener('click', function() {
    document.getElementById('sidebar').classList.add('-translate-x-full');
});
</script>

<script src="../assets/js/dashboard.js"></script>
</body>
</html>