<?php
session_start();
include 'koneksi.php'; // Asumsi $conn ada di sini

// 1. Proteksi Halaman (Hanya Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin' || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: ../index.php');
    exit();
}

// 2. Ambil data dari Form
$id_kapal = (int)$_POST['id_kapal'];
$tanggal_mulai = $_POST['tanggal_mulai'];
$tanggal_selesai = $_POST['tanggal_selesai'];
$total_rekap_bulanan = (float)$_POST['total_rekap_bulanan']; // total bersih kotor
$biaya_oprasional = (float)$_POST['biaya_oprasional'];

// ▼▼▼ AMBIL DATA BARU DARI FORM ▼▼▼
$biaya_captain = (float)$_POST['biaya_captain']; // Bagian Kapten (50%)
$grand_total = (float)$_POST['grand_total'];   // Bagian Admin (50%)
// ▲▲▲ BATAS DATA BARU ▲▲▲

// Untuk redirect kembali ke filter yang benar
$filter_redirect_params = http_build_query([
    'mulai' => $tanggal_mulai,
    'selesai' => $tanggal_selesai,
    'id_kapal' => $id_kapal
]);

// 4. Mulai Transaksi Database
$conn->begin_transaction();

try {
    // --- Langkah A: Cek apakah rekap ini sudah ada ---
    $sql_cek = "SELECT id_rekap_bulanan FROM rekap_bulanan 
                WHERE id_kapal = ? AND tanggal_mulai = ? AND tanggal_selesai = ?";
    $stmt_cek = $conn->prepare($sql_cek);
    $stmt_cek->bind_param("iss", $id_kapal, $tanggal_mulai, $tanggal_selesai);
    $stmt_cek->execute();
    $hasil_cek = $stmt_cek->get_result();

    if ($hasil_cek->num_rows > 0) {
        // --- SUDAH ADA: Lakukan UPDATE ---
        $id_rekap_bulanan = $hasil_cek->fetch_assoc()['id_rekap_bulanan'];
        
        $sql_update = "UPDATE rekap_bulanan SET 
                        total_rekap_bulanan = ?, 
                        biaya_oprasional = ?, 
                        biaya_captain = ?,  -- Diperbarui
                        grand_total = ? 
                       WHERE id_rekap_bulanan = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ddddi", 
            $total_rekap_bulanan, 
            $biaya_oprasional, 
            $biaya_captain,
            $grand_total, 
            $id_rekap_bulanan
        );
        $stmt_update->execute();
        $stmt_update->close();
        
    } else {
        // --- BELUM ADA: Lakukan INSERT ---
        $sql_insert = "INSERT INTO rekap_bulanan 
                        (id_kapal, tanggal_mulai, tanggal_selesai, total_rekap_bulanan, biaya_oprasional, biaya_captain, grand_total) 
                       VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("issdddd", // Diperbarui
            $id_kapal, $tanggal_mulai, $tanggal_selesai,
            $total_rekap_bulanan, $biaya_oprasional, $biaya_captain, $grand_total
        );
        $stmt_insert->execute();
        $id_rekap_bulanan = $conn->insert_id;
        $stmt_insert->close();
    }
    $stmt_cek->close();

    // --- Langkah B: "Cap" (Stamp) semua data hasil_lelang ---
    $sql_stamp = "UPDATE hasil_lelang h
                  JOIN kapal k ON h.nama_kapten = k.nama_kapten
                  SET h.id_rekap_bulanan = ?
                  WHERE k.id_kapal = ? 
                    AND h.tanggal BETWEEN ? AND ?
                    AND h.id_rekap_bulanan IS NULL"; 
    
    $stmt_stamp = $conn->prepare($sql_stamp);
    $stmt_stamp->bind_param("iiss", $id_rekap_bulanan, $id_kapal, $tanggal_mulai, $tanggal_selesai);
    $stmt_stamp->execute();
    $stmt_stamp->close();

    // Jika semua berhasil, commit
    $conn->commit();
    
    // 5. Eksekusi dan kembali ke halaman laporan
    header('Location: ../laporan_bulanan.php?status=sukses&' . $filter_redirect_params);

} catch (mysqli_sql_exception $exception) {
    $conn->rollback(); // Batalkan semua jika ada error
    header('Location: ../laporan_bulanan.php?status=gagal&' . $filter_redirect_params . '&error=' . urlencode($exception->getMessage()));
}

$conn->close();
?>