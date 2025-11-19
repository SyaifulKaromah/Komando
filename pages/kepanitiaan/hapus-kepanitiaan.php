<?php
include '../../koneksi.php';
$id = $_GET['id'] ?? null;
if ($id) {
    $conn->query("DELETE FROM kepanitiaan WHERE id = $id");
}
header("Location: ../kepanitiaan.php");
exit;
