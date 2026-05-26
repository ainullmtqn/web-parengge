<?php
// includes/delete_group.php
session_start();
include 'koneksi.php';

header('Content-Type: application/json');

// 2. AMBIL DATA JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// 3. VALIDASI PARAMETER
$tanggal   = $data['tanggal'] ?? null;
$id_kapal  = $data['id_kapal'] ?? null;
$id_ongkir = $data['id_ongkir'] ?? null;
$rekap_id  = isset($data['id_hasil_lelang']) ? (int)$data['id_hasil_lelang'] : 0;

if (!$tanggal || !$id_kapal || !$id_ongkir) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap (ID/Tanggal hilang).']);
    exit();
}

// 4. PROSES HAPUS (TRANSAKSI)
$conn->begin_transaction();

try {
    // A. Hapus Data Lelang (Detail)
    $stmt1 = $conn->prepare("DELETE FROM lelang WHERE tanggal = ? AND id_kapal = ? AND id_ongkir = ?");
    $stmt1->bind_param("sii", $tanggal, $id_kapal, $id_ongkir);
    $stmt1->execute();
    $deleted_rows = $stmt1->affected_rows;
    $stmt1->close();

    // B. Hapus Data Gabus (Jika ada)
    $stmt2 = $conn->prepare("DELETE FROM rekap_gabus WHERE tanggal = ? AND id_kapal = ? AND id_ongkir = ?");
    $stmt2->bind_param("sii", $tanggal, $id_kapal, $id_ongkir);
    $stmt2->execute();
    $stmt2->close();

    // C. Hapus Data Rekap Utama (Jika ID Rekap Valid)
    if ($rekap_id > 0) {
        $stmt3 = $conn->prepare("DELETE FROM hasil_lelang WHERE id_hasil_lelang = ?");
        $stmt3->bind_param("i", $rekap_id);
        $stmt3->execute();
        $stmt3->close();
    }

    $conn->commit();

    echo json_encode([
        'status' => 'success', 
        'message' => "Data berhasil dihapus ($deleted_rows baris)."
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
}

$conn->close();
?>