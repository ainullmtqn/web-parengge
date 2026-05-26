<?php
session_start();
include 'koneksi.php'; // Pastikan $conn ada di sini

// 1. Proteksi Halaman (Hanya Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// 2. Pastikan ini adalah request POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 3. Ambil semua data dari Form
    $tanggal            = $_POST['tanggal'];
    $nama_kapten        = $_POST['nama_kapten'];
    $nama_kapal_ongkir  = $_POST['nama_kapal_ongkir'];
    $biaya_tambahan     = (float)$_POST['biaya_tambahan'];
    $biaya_gabus        = (float)$_POST['biaya_gabus'];
    $total_bersih       = (float)$_POST['total_bersih'];

    // 4. Siapkan query SQL (INSERT... ON DUPLICATE KEY UPDATE...)
    // Ini akan INSERT jika baru, atau UPDATE jika data rekap sudah ada
    // HANYA BERFUNGSI JIKA LANGKAH 1 (UNIQUE KEY) SUDAH DIJALANKAN
    $sql = "INSERT INTO hasil_lelang 
                (tanggal, nama_kapten, nama_kapal_ongkir, biaya_tambahan, biaya_gabus, total_bersih) 
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                biaya_tambahan = VALUES(biaya_tambahan),
                biaya_gabus = VALUES(biaya_gabus),
                total_bersih = VALUES(total_bersih)";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Error saat menyiapkan statement: " . $conn->error);
    }

    // 5. Bind parameter (s = string, d = double/angka)
    $stmt->bind_param("sssddd", 
        $tanggal, 
        $nama_kapten, 
        $nama_kapal_ongkir, 
        $biaya_tambahan, 
        $biaya_gabus, 
        $total_bersih
    );

    // 6. Eksekusi dan kembali ke dashboard
    if ($stmt->execute()) {
        header('Location: ../admin_dashboard.php?status=sukses_simpan');
    } else {
        header('Location: ../admin_dashboard.php?status=gagal_simpan&error=' . urlencode($stmt->error));
    }
    
    $stmt->close();
    $conn->close();

} else {
    // Jika bukan request POST, tendang balik
    header('Location: ../admin_dashboard.php');
    exit();
}
?>