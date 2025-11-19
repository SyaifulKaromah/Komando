<?php
include '../../koneksi.php';
$id = intval($_GET['id']);
$conn->query("DELETE FROM program_kerja WHERE id = $id");
header("Location: ../program-kerja.php");
exit;
?>
