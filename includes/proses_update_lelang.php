<?php
session_start();
include 'koneksi.php'; // Asumsi $conn ada di sini

// Proteksi Halaman
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'user')) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
    exit();
}

// 1. Ambil data dari form edit
$id_lelang = (int)$_POST['id_lelang'];
$nama_pembeli = trim($_POST['pembeli']);
$harga_jual = (float)$_POST['harga_jual'];
$gabus = (int)$_POST['gabus'];
$tanggal_asal = $_POST['tanggal_asal']; // Untuk redirect

// Validasi
if (empty($nama_pembeli) || empty($id_lelang)) {
    die("Nama pembeli tidak boleh kosong. <a href='javascript:history.back()'>Kembali</a>");
}

// 2. Hitung total baru
$total_baru = $harga_jual * $gabus;

// 3. Lakukan "Upsert" pada Pembeli
$stmt_pembeli_cek = $conn->prepare("SELECT id_pembeli FROM pembeli WHERE nama = ?");
$stmt_pembeli_cek->bind_param("s", $nama_pembeli);
$stmt_pembeli_cek->execute();
$result_pembeli = $stmt_pembeli_cek->get_result();

if ($result_pembeli->num_rows > 0) {
    $id_pembeli = $result_pembeli->fetch_assoc()['id_pembeli'];
} else {
    // Jika pembeli belum ada, buat baru
    $stmt_pembeli_ins = $conn->prepare("INSERT INTO pembeli (nama) VALUES (?)");
    $stmt_pembeli_ins->bind_param("s", $nama_pembeli);
    $stmt_pembeli_ins->execute();
    $id_pembeli = $conn->insert_id;
    $stmt_pembeli_ins->close();
}
$stmt_pembeli_cek->close();

// 4. Jalankan Query UPDATE pada tabel 'lelang'
$stmt_update = $conn->prepare("UPDATE lelang 
                               SET id_pembeli = ?, 
                                   harga_lelang = ?, 
                                   jumlah_gabus = ?, 
                                   total = ? 
                               WHERE id_lelang = ?");
$stmt_update->bind_param("ididi", $id_pembeli, $harga_jual, $gabus, $total_baru, $id_lelang);
$stmt_update->execute();

// 5. Tutup koneksi dan redirect
$stmt_update->close();
$conn->close();

// Kembalikan ke halaman filter dengan tanggal yang benar
header("Location: ../index.php?status=updated&tanggal=" . $tanggal_asal);
exit();
?>