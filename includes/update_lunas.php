<?php
session_start();
include 'koneksi.php'; // Pastikan $conn ada di sini

// 1. Proteksi: Hanya Admin ATAU User yang bisa
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'user')) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
    exit();
}

// 2. Ambil data JSON yang dikirim oleh JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['id_lelang']) && isset($data['lunas'])) {
    
    $id_lelang = (int)$data['id_lelang'];
    $status_lunas = $data['lunas'] ? 1 : 0; // Ubah true/false menjadi 1/0

    // 3. Siapkan query UPDATE
    $sql = "UPDATE lelang SET status_lunas = ? WHERE id_lelang = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("ii", $status_lunas, $id_lelang);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Status berhasil diperbarui']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'info', 'message' => 'Tidak ada perubahan']);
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