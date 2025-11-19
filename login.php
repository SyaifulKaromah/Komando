<?php
session_start();
include 'koneksi.php';

$email    = $_POST['email'];
$password = $_POST['password'];

$result = $conn->query("SELECT * FROM users WHERE email='$email'");

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    if (password_verify($password, $row['password'])) {
        // simpan data ke session
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['name']    = $row['name'];
        $_SESSION['email']   = $row['email'];

        // redirect ke dashboard
        header("Location: dashboard.php");
        exit;
    } else {
        echo "Password salah! <a href='index.html'>Coba lagi</a>";
    }
} else {
    echo "Email tidak ditemukan! <a href='index.html'>Coba lagi</a>";
}
?>
