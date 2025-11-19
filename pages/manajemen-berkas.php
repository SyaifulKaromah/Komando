<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.html");
    exit;
}

include '../koneksi.php';

// Handle search and filter functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

// Handle success/error messages
$upload_message = '';
$message_type = '';
if (isset($_GET['success'])) {
    $upload_message = 'Berkas berhasil diunggah!';
    $message_type = 'success';
} elseif (isset($_GET['error'])) {
    $errors = [
        'no_file' => 'Tidak ada file yang dipilih.',
        'invalid_type' => 'Tipe file tidak diizinkan.',
        'file_too_large' => 'Ukuran file terlalu besar (maksimal 10MB).',
        'upload_failed' => 'Gagal mengunggah file.',
        'database_error' => 'Terjadi kesalahan database.',
        'upload_error' => 'Error saat upload file.'
    ];
    $upload_message = $errors[$_GET['error']] ?? 'Terjadi kesalahan saat upload.';
    $message_type = 'error';
}

// Proses hapus file dengan prepared statement
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    // Get file info first
    $stmt = $conn->prepare("SELECT * FROM files WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $row = $result->fetch_assoc()) {
        $filePath = __DIR__ . '/../' . $row['filepath'];

        // Hapus file dari folder jika ada
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Hapus data dari database dengan prepared statement
        $delete_stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
        $delete_stmt->bind_param("i", $id);
        $delete_stmt->execute();

        // Redirect agar URL bersih dari ?hapus=
        header("Location: manajemen-berkas.php");
        exit;
    } else {
        echo "<script>alert('File tidak ditemukan!');</script>";
    }
}

// Build query with filters
$query = "SELECT * FROM files WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $query .= " AND (filename LIKE ? OR category LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term]);
    $types .= "ss";
}

if (!empty($category_filter)) {
    $query .= " AND category = ?";
    $params[] = $category_filter;
    $types .= "s";
}

$query .= " ORDER BY upload_date DESC";

// Prepare and execute statement
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$files = $stmt->get_result();

// Get file statistics
$total_files = $files->num_rows;

// Count total file size
$total_size = 0;
$files_temp = $files;
while ($row = $files_temp->fetch_assoc()) {
    $total_size += $row['size_kb'];
}
$files->data_seek(0); // Reset pointer

// Get unique categories for filter dropdown
$categories_query = "SELECT DISTINCT category FROM files WHERE category IS NOT NULL ORDER BY category";
$categories_result = $conn->query($categories_query);
$category_list = [];
while ($row = $categories_result->fetch_assoc()) {
    $category_list[] = $row['category'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Komando - Manajemen Berkas</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/png" href="../assets/images/logo-light.png" />
    <link rel="stylesheet" href="../assets/css/style.css" />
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
                <a href="manajemen-berkas.php" class="nav-item flex items-center px-4 py-3 text-white bg-blue-600 rounded-lg transition-colors">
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

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Main Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gradient-to-br from-blue-50 to-indigo-100 p-6">
            <div class="max-w-9xl mx-auto">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                    <div>
                        <h2 class="text-3xl font-bold text-gray-800 mb-2">Manajemen Berkas</h2>
                        <p class="text-gray-600">Kelola dokumen dan berkas organisasi Anda</p>
                    </div>
                </div>

                <!-- Upload Message -->
                <?php if ($upload_message): ?>
                <div class="mb-6 p-4 rounded-lg <?= $message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <div class="flex items-center">
                        <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
                        <?= $upload_message ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-white rounded-lg shadow p-4 flex items-center">
                        <div class="rounded-full bg-blue-100 p-3 mr-4">
                            <i class="fas fa-file text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Total Berkas</p>
                            <p class="text-2xl font-bold text-gray-800"><?= $total_files ?></p>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-4 flex items-center">
                        <div class="rounded-full bg-green-100 p-3 mr-4">
                            <i class="fas fa-hdd text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Total Ukuran</p>
                            <p class="text-2xl font-bold text-gray-800"><?= number_format($total_size / 1024, 1) ?> MB</p>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-4 flex items-center">
                        <div class="rounded-full bg-purple-100 p-3 mr-4">
                            <i class="fas fa-folder text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Kategori</p>
                            <p class="text-2xl font-bold text-gray-800"><?= count($category_list) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter Section -->
                <div class="bg-white rounded-xl shadow-md p-4 mb-6">
                    <form method="GET" class="flex flex-col md:flex-row gap-4">
                        <div class="flex-1">
                            <div class="relative">
                                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                       placeholder="Cari berkas..." 
                                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                            </div>
                        </div>
                        <div>
                            <select name="category" class="w-full md:w-48 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Semua Kategori</option>
                                <?php foreach($category_list as $category): ?>
                                    <option value="<?= htmlspecialchars($category) ?>" <?= $category_filter == $category ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($category) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center">
                                <i class="fas fa-filter mr-2"></i>Filter
                            </button>
                            <a href="manajemen-berkas.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 flex items-center">
                                <i class="fas fa-redo mr-2"></i>Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Upload Form -->
                <div class="bg-white rounded-xl shadow-md p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Unggah Berkas Baru</h3>
                    <form id="uploadForm" enctype="multipart/form-data" action="berkas/upload-handler.php" method="POST">
                        <!-- Grid untuk menyejajarkan input dan tombol -->
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            
                            <!-- Kolom Input File -->
                            <div class="md:col-span-2">
                                <label for="file-input" class="block text-sm font-medium text-gray-700 mb-2">Pilih File</label>
                                <input id="file-input" type="file" name="file" required 
                                    class="block w-full text-sm text-gray-500 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none
                                        file:border-0 file:bg-gray-100 file:hover:bg-gray-200 
                                        file:text-gray-700 file:font-semibold file:py-2 file:px-4 file:mr-4"
                                    accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar">
                            </div>

                            <!-- Kolom Kategori -->
                            <div class="md:col-span-2">
                                <label for="category-select" class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                                <select id="category-select" name="category" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="Program Kerja">Program Kerja</option>
                                    <option value="Dokumen Resmi">Dokumen Resmi</option>
                                    <option value="Laporan">Laporan</option>
                                    <option value="Dokumentasi">Dokumentasi</option>
                                    <option value="Presentasi">Presentasi</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>

                            <!-- Kolom Tombol Upload -->
                            <div class="md:col-span-1 flex items-end">
                                <button type="submit" class="w-full px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                                    <i class="fas fa-upload mr-2"></i>Upload
                                </button>
                            </div>
                        </div>

                        <!-- Baris terpisah untuk teks deskripsi (agar tidak mengganggu alignment) -->
                        <div class="grid grid-cols-1 md:grid-cols-5">
                            <div class="md:col-span-2">
                                <p class="text-xs text-gray-500 mt-1">Maksimal 10MB. Format: PDF, DOC, DOCX, JPG, PNG, XLS, PPT, TXT, ZIP, RAR</p>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- File List -->
                <?php if ($files->num_rows > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php while ($row = $files->fetch_assoc()):
                        $ext = strtolower(pathinfo($row['filename'], PATHINFO_EXTENSION));
                        $icon = match($ext) {
                            'pdf' => 'fas fa-file-pdf text-red-500',
                            'doc', 'docx' => 'fas fa-file-word text-blue-500',
                            'xls', 'xlsx' => 'fas fa-file-excel text-green-500',
                            'ppt', 'pptx' => 'fas fa-file-powerpoint text-orange-500',
                            'jpg','jpeg','png','gif','bmp' => 'fas fa-file-image text-purple-500',
                            'zip','rar','7z' => 'fas fa-file-archive text-yellow-500',
                            'txt' => 'fas fa-file-alt text-gray-500',
                            default => 'fas fa-file text-gray-500'
                        };
                        $href = '../' . $row['filepath'];
                    ?>
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md transition p-5 flex flex-col justify-between h-full">
                        <div class="flex-1">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center space-x-3">
                                    <i class="<?= $icon ?> text-2xl"></i>
                                    <div>
                                        <h4 class="font-semibold text-gray-800 text-sm leading-tight"><?= htmlspecialchars($row['filename']) ?></h4>
                                        <span class="inline-block px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full mt-1">
                                            <?= htmlspecialchars($row['category']) ?>
                                        </span>
                                    </div>
                                </div>
                                <a href="?hapus=<?= $row['id'] ?>" 
                                   onclick="return confirmDelete('<?= htmlspecialchars(addslashes($row['filename'])) ?>')" 
                                   class="text-gray-400 hover:text-red-600 transition-colors" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        <div class="mt-4 text-xs text-gray-500 space-y-2 border-t pt-3">
                            <div class="flex justify-between">
                                <span>Ukuran:</span>
                                <span class="font-medium"><?= $row['size_kb'] ?> KB</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Uploader:</span>
                                <span class="font-medium"><?= htmlspecialchars($row['uploaded_by']) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span>Tanggal:</span>
                                <span class="font-medium"><?= date("d M Y", strtotime($row['upload_date'])) ?></span>
                            </div>
                            <div class="flex space-x-2 mt-3">
                                <a href="<?= $href ?>" download class="flex-1 text-center px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm flex items-center justify-center">
                                    <i class="fas fa-download mr-1"></i> Unduh
                                </a>
                                <a href="<?= $href ?>" target="_blank" class="flex-1 text-center px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm flex items-center justify-center">
                                    <i class="fas fa-external-link-alt mr-1"></i> Buka
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <!-- Empty State -->
                <div class="bg-white rounded-xl shadow-md p-12 text-center">
                    <div class="max-w-md mx-auto">
                        <i class="fas fa-folder-open text-gray-300 text-6xl mb-4"></i>
                        <h3 class="text-xl font-medium text-gray-700 mb-2">Tidak ada berkas ditemukan</h3>
                        <p class="text-gray-500 mb-6">Unggah berkas pertama Anda untuk memulai</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    // Enhanced delete confirmation
    function confirmDelete(fileName) {
        return confirm(`Apakah Anda yakin ingin menghapus berkas "${fileName}"? Tindakan ini tidak dapat dibatalkan.`);
    }

    // Toggle sidebar for mobile
    document.getElementById('sidebarToggle').addEventListener('click', function() {
        document.getElementById('sidebar').classList.remove('-translate-x-full');
    });

    document.getElementById('sidebarClose').addEventListener('click', function() {
        document.getElementById('sidebar').classList.add('-translate-x-full');
    });

    // Add search functionality
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.querySelector('input[placeholder="Cari berkas..."]');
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

    // File size validation
    document.getElementById('uploadForm').addEventListener('submit', function(e) {
        const fileInput = this.querySelector('input[type="file"]');
        const file = fileInput.files[0];
        
        if (file) {
            const maxSize = 10 * 1024 * 1024; // 10MB
            if (file.size > maxSize) {
                e.preventDefault();
                alert('Ukuran file terlalu besar. Maksimal 10MB.');
                return false;
            }
        }
    });
    </script>
</body>
</html>