<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}
include '../../koneksi.php';

$id = $_GET['id'];
$anggota_id = $_GET['anggota_id'];

$conn->query("DELETE FROM pembayaran_kas WHERE id=$id");

header("Location: detail-kas.php?id=$anggota_id&deleted=1");
exit;
?>
