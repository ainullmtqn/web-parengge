<?php
session_start();
include 'koneksi.php'; 

// Fungsi untuk mengirim respons JSON dan menghentikan script
function send_json_response($conn, $status, $message) {
    // Pastikan koneksi ditutup sebelum mengirim output
    if ($conn && $conn->ping()) {
        $conn->close();
    }
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'message' => $message]);
    exit();
}

// 1. Proteksi Halaman (Hanya Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    send_json_response(null, 'error', 'Akses ditolak');
}

// 2. Ambil data JSON yang dikirim oleh JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id_hasil_lelang'])) {
    send_json_response($conn, 'error', 'Data tidak lengkap');
}

$id_hasil_lelang = (int)$data['id_hasil_lelang'];

// 3. Siapkan query UPDATE (Set is_archived = 1)
$sql = "UPDATE hasil_lelang SET is_archived = 1 WHERE id_hasil_lelang = ?";
$stmt = $conn->prepare($sql);

if ($stmt) {
    try {
        $stmt->bind_param("i", $id_hasil_lelang);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            send_json_response($conn, 'success', 'Rekap berhasil diarsipkan');
        } else {
            send_json_response($conn, 'info', 'Rekap sudah diarsipkan atau tidak ditemukan');
        }
        $stmt->close();
    } catch (Exception $e) {
        if ($stmt) $stmt->close();
        send_json_response($conn, 'error', 'Gagal update database: ' . $e->getMessage());
    }
} else {
    send_json_response($conn, 'error', 'Gagal menyiapkan statement');
}
?>