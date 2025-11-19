<?php
include 'koneksi.php';

$name     = $_POST['name'];
$email    = $_POST['email'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

// Cek apakah email sudah terdaftar
$cek = $conn->query("SELECT * FROM users WHERE email='$email'");
if ($cek->num_rows > 0) {
    echo "Email sudah terdaftar!";
    exit;
}

// Simpan ke database
$sql = "INSERT INTO users (name, email, password) VALUES ('$name', '$email', '$password')";
if ($conn->query($sql) === TRUE) {
    echo "Registrasi berhasil! <a href='index.html'>Login sekarang</a>";
} else {
    echo "Error: " . $conn->error;
}
?>
