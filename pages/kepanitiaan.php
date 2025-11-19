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

// Build query with filters for programs
$program_query = "SELECT id, nama_program, deskripsi, tanggal_pelaksanaan, status FROM program_kerja WHERE 1=1";
$program_params = [];
$program_types = "";

if (!empty($search)) {
    $program_query .= " AND (nama_program LIKE ? OR deskripsi LIKE ?)";
    $search_term = "%$search%";
    $program_params = array_merge($program_params, [$search_term, $search_term]);
    $program_types .= "ss";
}

if (!empty($status_filter) && in_array($status_filter, ['Direncanakan', 'Sedang Berjalan', 'Selesai'])) {
    $program_query .= " AND status = ?";
    $program_params[] = $status_filter;
    $program_types .= "s";
}

$program_query .= " ORDER BY tanggal_pelaksanaan DESC";

// Prepare and execute program statement
$program_stmt = $conn->prepare($program_query);
if (!empty($program_params)) {
    $program_stmt->bind_param($program_types, ...$program_params);
}
$program_stmt->execute();
$programs = $program_stmt->get_result();

// Get committee data
$committee_query = "
    SELECT k.id, k.id_program, k.posisi, a.nama AS nama_anggota, p.nama_program
    FROM kepanitiaan k
    JOIN anggota a ON k.id_anggota = a.id
    JOIN program_kerja p ON k.id_program = p.id
    ORDER BY p.id, a.nama
";
$committee_result = $conn->query($committee_query);

// Kelompokkan panitia berdasarkan program
$panitia_per_program = [];
while ($row = $committee_result->fetch_assoc()) {
    $panitia_per_program[$row['id_program']][] = $row;
}

// Count statistics
$total_programs = $programs->num_rows;
$programs_with_committees = count($panitia_per_program);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kepanitiaan - Komando</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../assets/images/logo-light.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">

<!-- Header -->
<header class="bg-white shadow-lg border-b-4 border-blue-500 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-2 sm:px-4 lg:px-8">
        <div class="flex justify-between items-center py-3 md:py-4">
            <div class="flex items-center space-x-2 md:space-x-4">
                <button id="sidebarToggle" class="lg:hidden p-2 rounded-md text-gray-600 hover:bg-gray-100 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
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
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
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
                <a href="program-kerja.php" class="nav-item flex items-center px-4 py-3 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-700 transition-colors">
                    <i class="fas fa-tasks mr-3"></i>Program Kerja
                </a>
                <a href="kepanitiaan.php" class="nav-item flex items-center px-4 py-3 text-white bg-blue-600 rounded-lg transition-colors">
                    <i class="fas fa-user-friends mr-3"></i>Kepanitiaan
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gradient-to-br from-blue-50 to-indigo-100 p-6">
            <div class="max-w-9xl mx-auto">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h2 class="text-3xl font-bold text-gray-800">Daftar Kepanitiaan</h2>
                        <p class="text-gray-600">Kelola struktur kepanitiaan untuk setiap program kerja</p>
                    </div>
                    <a href="kepanitiaan/tambah-kepanitiaan.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
                        <i class="fas fa-user-plus mr-2"></i>Buat Kepanitiaan Baru
                    </a>
                </div>

                <!-- Stats Cards - Removed Total Anggota Panitia -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="bg-white rounded-lg shadow p-4 flex items-center">
                        <div class="rounded-full bg-blue-100 p-3 mr-4">
                            <i class="fas fa-tasks text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Total Program</p>
                            <p class="text-2xl font-bold text-gray-800"><?= $total_programs ?></p>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-4 flex items-center">
                        <div class="rounded-full bg-green-100 p-3 mr-4">
                            <i class="fas fa-user-friends text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Program dengan Panitia</p>
                            <p class="text-2xl font-bold text-gray-800"><?= $programs_with_committees ?></p>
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
                            <a href="kepanitiaan.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 flex items-center">
                                <i class="fas fa-redo mr-2"></i>Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Accordion Section -->
                <div class="space-y-6">
                    <?php if ($programs->num_rows > 0): ?>
                        <?php while ($p = $programs->fetch_assoc()): ?>
                            <div class="bg-white rounded-xl shadow-lg border border-gray-50 overflow-hidden hover:shadow-xl transition-all duration-300">
                                <div class="flex justify-between items-center bg-white-50 px-6 py-4 cursor-pointer" onclick="toggleAccordion('program<?= $p['id']; ?>')">
                                    <div class="flex-1">
                                        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                            <div>
                                                <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($p['nama_program']); ?></h3>
                                                <p class="text-sm text-gray-600 mt-1"><?= htmlspecialchars($p['deskripsi']); ?></p>
                                            </div>
                                            <div class="flex items-center space-x-4 mt-2 md:mt-0">
                                                <span class="px-3 py-1 text-xs font-semibold rounded-full 
                                                    <?= $p['status'] == 'Selesai' ? 'bg-green-100 text-green-700' : 
                                                       ($p['status'] == 'Sedang Berjalan' ? 'bg-blue-100 text-blue-700' : 'bg-yellow-100 text-yellow-700') ?>">
                                                    <?= htmlspecialchars($p['status']); ?>
                                                </span>
                                                <span class="text-sm text-gray-500">
                                                    <?= date("d M Y", strtotime($p['tanggal_pelaksanaan'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <svg id="icon-program<?= $p['id']; ?>" class="w-6 h-6 text-gray-600 transform transition-transform ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>

                                <div id="program<?= $p['id']; ?>" class="hidden border-t bg-white">
                                    <div class="p-6">
                                        <div class="flex justify-between items-center mb-4">
                                            <h4 class="font-semibold text-gray-800">Anggota Kepanitiaan</h4>
                                            <span class="text-sm text-gray-500">
                                                <?= isset($panitia_per_program[$p['id']]) ? count($panitia_per_program[$p['id']]) : 0 ?> anggota
                                            </span>
                                        </div>
                                        
                                        <?php if (!empty($panitia_per_program[$p['id']])): ?>
                                            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                                <?php foreach ($panitia_per_program[$p['id']] as $panitia): ?>
                                                    <div class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition-all"> <!-- Changed to white background -->
                                                        <div class="flex items-start justify-between">
                                                            <div class="flex-1">
                                                                <h4 class="font-semibold text-gray-800 mb-1"><?= htmlspecialchars($panitia['nama_anggota']); ?></h4>
                                                                <span class="inline-block px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full mb-2">
                                                                    <?= htmlspecialchars($panitia['posisi']); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div class="flex space-x-2 text-sm mt-3">
                                                            <a href="kepanitiaan/edit-kepanitiaan.php?id=<?= $panitia['id']; ?>" class="flex-1 text-center px-3 py-2 bg-yellow-100 text-yellow-700 rounded-lg hover:bg-yellow-200 transition-colors flex items-center justify-center">
                                                                <i class="fas fa-edit mr-1"></i> Edit
                                                            </a>
                                                            <a href="kepanitiaan/hapus-kepanitiaan.php?id=<?= $panitia['id']; ?>" 
                                                               onclick="return confirmDelete('<?= htmlspecialchars(addslashes($panitia['nama_anggota'])) ?>', '<?= htmlspecialchars(addslashes($p['nama_program'])) ?>')" 
                                                               class="flex-1 text-center px-3 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors flex items-center justify-center">
                                                                <i class="fas fa-trash mr-1"></i> Hapus
                                                            </a>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-center py-8 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
                                                <i class="fas fa-user-friends text-gray-300 text-4xl mb-3"></i>
                                                <p class="text-gray-500 text-sm mb-4">Belum ada anggota kepanitiaan</p>
                                                <a href="kepanitiaan/tambah-kepanitiaan.php?program_id=<?= $p['id'] ?>" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 inline-flex items-center text-sm">
                                                    <i class="fas fa-plus mr-2"></i>Tambah Anggota
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <!-- Empty State -->
                        <div class="bg-white rounded-xl shadow-md p-12 text-center">
                            <div class="max-w-md mx-auto">
                                <i class="fas fa-user-friends text-gray-300 text-6xl mb-4"></i>
                                <h3 class="text-xl font-medium text-gray-700 mb-2">Tidak ada program kerja ditemukan</h3>
                                <p class="text-gray-500 mb-6">Coba ubah filter pencarian atau buat program kerja baru</p>
                                <a href="../program-kerja.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 inline-flex items-center">
                                    <i class="fas fa-plus mr-2"></i>Buat Program Kerja
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function toggleAccordion(id) {
    const section = document.getElementById(id);
    const icon = document.getElementById('icon-' + id);
    section.classList.toggle('hidden');
    icon.classList.toggle('rotate-180');
}

// Enhanced delete confirmation
function confirmDelete(memberName, programName) {
    return confirm(`Apakah Anda yakin ingin menghapus "${memberName}" dari kepanitiaan "${programName}"? Tindakan ini tidak dapat dibatalkan.`);
}

// Sidebar toggle for mobile
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');

    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebar.classList.remove('-translate-x-full'));
    if (sidebarClose) sidebarClose.addEventListener('click', () => sidebar.classList.add('-translate-x-full'));
});
</script>

</body>
</html>