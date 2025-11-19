<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.html");
    exit;
}
include '../../koneksi.php';

$id = $_GET['id'];

$conn->query("DELETE FROM aturan_kas WHERE id=$id");

header("Location: atur-iuran.php?deleted=1");
exit;
?>
