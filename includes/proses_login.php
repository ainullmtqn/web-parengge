<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: ../index.php');
    exit();
}

$username = $_POST['username'];
$password = $_POST['password'];

// PERBAIKAN: Ambil 'id_user' dari database
$stmt = $conn->prepare("SELECT id_user, password, role FROM user WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    if (password_verify($password, $user['password'])) {
        
        // PERBAIKAN: Simpan 'id_user' ke Sesi
        $_SESSION['id_user'] = $user['id_user']; 
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $user['role'];
        
        if ($user['role'] == 'admin') {
            header('Location: ../admin_dashboard.php');
        } else {
            header('Location: ../user_dashboard.php');
        }
        exit();
        
    } else {
        header('Location: ../index.php?error=1');
        exit();
    }
} else {
    header('Location: ../index.php?error=1');
    exit();
}
$stmt->close();
mysqli_close($conn);
?>