<?php
session_start();
include 'koneksi.php'; // Pastikan $conn ada di sini

// 1. Proteksi Halaman (Hanya Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
    exit();
}

// 2. Ambil data JSON yang dikirim oleh JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['id_hasil_lelang'])) {
    
    $id_hasil_lelang = (int)$data['id_hasil_lelang'];

    // 3. Siapkan query UPDATE (Set is_archived = 0 untuk mengembalikan)
    $sql = "UPDATE hasil_lelang SET is_archived = 0 WHERE id_hasil_lelang = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $id_hasil_lelang);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Rekap berhasil diaktifkan kembali']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Rekap tidak ditemukan']);
        }
        $stmt->close();
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Gagal menyiapkan statement']);
    }
    
    $conn->close();

} else {
    // Jika data yang dikirim tidak lengkap
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']);
}
?>