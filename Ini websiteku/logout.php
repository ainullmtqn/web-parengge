<?php
session_start();

// Hapus semua data session
session_unset();

// Hancurkan session
session_destroy();

// Kembalikan ke halaman login
header('Location: index.php');
exit();
?>