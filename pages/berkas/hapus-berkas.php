<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo "unauthorized";
    exit;
}

include '../../koneksi.php';

if (!empty($_POST['id'])) {
    $id = intval($_POST['id']);
    $result = $conn->query("SELECT * FROM files WHERE id = $id");
    if ($result && $row = $result->fetch_assoc()) {
        $filePath = __DIR__ . '/../' . $row['filepath'];

        // Hapus file dari folder jika ada
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Hapus dari database
        $conn->query("DELETE FROM files WHERE id = $id");

        echo "ok";
    } else {
        echo "notfound";
    }
} else {
    echo "invalid";
}
