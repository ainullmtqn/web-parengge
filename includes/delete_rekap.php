<?php
session_start();
include 'koneksi.php'; // Pastikan $conn ada di sini

// 1. Proteksi Halaman (Hanya Admin yang boleh menghapus)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak. Hanya Admin yang dapat menghapus data permanen.']);
    exit();
}

// 2. Ambil data JSON yang dikirim oleh JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['id_hasil_lelang'])) {
    
    $id_hasil_lelang = (int)$data['id_hasil_lelang'];
    $conn->begin_transaction(); // Mulai transaksi

    try {
        // --- Langkah 3: Ambil Kunci Grup (Menggunakan NAMA STRING) ---
        // Kita harus ambil nama karena tabel hasil_lelang menyimpan NAMA, bukan ID.
        $stmt_kunci = $conn->prepare("SELECT tanggal, nama_kapten, nama_kapal_ongkir FROM hasil_lelang WHERE id_hasil_lelang = ?");
        
        if ($stmt_kunci === false) {
             throw new Exception("Gagal menyiapkan statement kunci: " . $conn->error);
        }
        
        $stmt_kunci->bind_param("i", $id_hasil_lelang);
        $stmt_kunci->execute();
        $rekap_kunci = $stmt_kunci->get_result()->fetch_assoc();
        $stmt_kunci->close();
        
        if (!$rekap_kunci) {
             $conn->commit();
             header('Content-Type: application/json');
             echo json_encode(['status' => 'info', 'message' => 'Rekap sudah terhapus atau tidak ditemukan.']);
             $conn->close();
             exit();
        }

        $tanggal_grup = $rekap_kunci['tanggal'];
        $kapten_nama = $rekap_kunci['nama_kapten'];
        $ongkir_nama = $rekap_kunci['nama_kapal_ongkir'];


        // --- Langkah 3.5: Konversi NAMA menjadi ID (Diperlukan untuk tabel lelang & gabus) ---
        $stmt_ids = $conn->prepare("SELECT k.id_kapal, o.id_ongkir 
                                    FROM kapal k, kapal_ongkir o 
                                    WHERE k.nama_kapten = ? AND o.nama_kapal = ?");
        $stmt_ids->bind_param("ss", $kapten_nama, $ongkir_nama);
        $stmt_ids->execute();
        $id_kunci = $stmt_ids->get_result()->fetch_assoc();
        $stmt_ids->close();

        if (!$id_kunci) {
             throw new Exception("Gagal menemukan ID Kapal atau ID Ongkir yang sesuai.");
        }
        
        $id_kapal_grup = $id_kunci['id_kapal'];
        $id_ongkir_grup = $id_kunci['id_ongkir'];


        // --- Langkah 4: Hapus Data Detail (Tabel 'lelang' - menggunakan ID) ---
        $sql_delete_lelang = "DELETE FROM lelang 
                              WHERE tanggal = ? 
                                AND id_kapal = ? 
                                AND id_ongkir = ?";
        $stmt_lelang = $conn->prepare($sql_delete_lelang);
        if ($stmt_lelang === false) { throw new Exception("Gagal menyiapkan DELETE lelang: " . $conn->error); }
        
        $stmt_lelang->bind_param("sii", $tanggal_grup, $id_kapal_grup, $id_ongkir_grup);
        $stmt_lelang->execute();
        $stmt_lelang->close();

        
        // --- Langkah 5: Hapus Rekap Gabus (Tabel 'rekap_gabus' - menggunakan ID) ---
        $sql_delete_gabus = "DELETE FROM rekap_gabus 
                             WHERE tanggal = ? 
                               AND id_kapal = ? 
                               AND id_ongkir = ?";
        $stmt_gabus = $conn->prepare($sql_delete_gabus);
        if ($stmt_gabus === false) { throw new Exception("Gagal menyiapkan DELETE gabus: " . $conn->error); }

        $stmt_gabus->bind_param("sii", $tanggal_grup, $id_kapal_grup, $id_ongkir_grup);
        $stmt_gabus->execute();
        $stmt_gabus->close();


        // --- Langkah 6: Hapus Baris Rekap (Tabel 'hasil_lelang') ---
        $sql_delete_hasil = "DELETE FROM hasil_lelang WHERE id_hasil_lelang = ?";
        $stmt_hasil = $conn->prepare($sql_delete_hasil);
        if ($stmt_hasil === false) { throw new Exception("Gagal menyiapkan DELETE hasil: " . $conn->error); }
        
        $stmt_hasil->bind_param("i", $id_hasil_lelang);
        $stmt_hasil->execute();
        
        // Periksa apakah hasil_lelang benar-benar dihapus
        if ($stmt_hasil->affected_rows === 0) {
             throw new Exception("Baris rekap (hasil_lelang) gagal dihapus.");
        }
        $stmt_hasil->close();


        $conn->commit(); // Commit transaksi jika semua berhasil

        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Grup rekap, lelang, dan gabus berhasil dihapus permanen']);


    } catch (Exception $e) {
        $conn->rollback(); // Rollback jika ada error
        
        // Kirim error yang lebih detail ke frontend
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus data: ' . $e->getMessage()]);
    }
    
    $conn->close();

} else {
    // Jika data yang dikirim tidak lengkap
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Data ID rekap tidak lengkap']);
}
?>