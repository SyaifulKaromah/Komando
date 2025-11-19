<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}

include '../../koneksi.php';
$uploader = $_SESSION['username'] ?? 'Admin';

// Directory setup - FIXED PATH
$uploadDirRel = 'uploads/';
$uploadDirFs  = __DIR__ . '/../../' . $uploadDirRel; // Fixed path

if (!is_dir($uploadDirFs)) {
    mkdir($uploadDirFs, 0755, true);
}

if (!isset($_FILES['file'])) {
    header("Location: ../manajemen-berkas.php?error=no_file");
    exit;
}

$file = $_FILES['file'];
$category = $_POST['category'] ?? 'Lainnya';

if ($file['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar'];

    if (!in_array($ext, $allowed)) {
        header("Location: ../manajemen-berkas.php?error=invalid_type");
        exit;
    }

    // Validate file size (max 10MB)
    $maxSize = 10 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        header("Location: ../manajemen-berkas.php?error=file_too_large");
        exit;
    }

    $safeName = preg_replace('/[^A-Za-z0-9\-_\.]/', '_', basename($file['name']));
    $uniqueName = time() . '_' . $safeName;
    $relativePath = $uploadDirRel . $uniqueName;
    $absolutePath = $uploadDirFs . $uniqueName;

    if (move_uploaded_file($file['tmp_name'], $absolutePath)) {
        $sizeKB = round($file['size'] / 1024, 2);
        
        // Prepare and execute SQL statement
        $stmt = $conn->prepare("INSERT INTO files (filename, filepath, category, size_kb, uploaded_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssds", $safeName, $relativePath, $category, $sizeKB, $uploader);
        
        if ($stmt->execute()) {
            header("Location: ../manajemen-berkas.php?success=uploaded");
        } else {
            // Delete file if database insert fails
            unlink($absolutePath);
            header("Location: ../manajemen-berkas.php?error=database_error");
        }
        $stmt->close();
    } else {
        header("Location: ../manajemen-berkas.php?error=upload_failed");
    }
} else {
    header("Location: ../manajemen-berkas.php?error=upload_error");
}
exit;
?>