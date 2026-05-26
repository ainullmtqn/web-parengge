<?php
session_start();
include 'koneksi.php'; // Asumsi $conn ada di sini

// 1. VALIDASI & KEAMANAN
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'user')) {
    die("Akses dilarang. Sesi Anda tidak valid. Silakan login ulang.");
}
if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['pembeli'])) {
    header('Location: ../input.php');
    exit();
}
if (empty($_POST['id_kapal']) || empty($_POST['tanggal'])) {
    die("Data input tidak lengkap (Kapal atau Tanggal tidak boleh kosong). <a href='input.php'>Kembali</a>");
}

// 2. AMBIL DATA DARI FORM
$id_user = $_SESSION['id_user'] ?? 0; // Pastikan ada ID user
$id_kapal = $_POST['id_kapal'];
$kapal_ongkir_nama = trim($_POST['kapal_ongkir']);
$tanggal = $_POST['tanggal'];
$jumlah_gabus_total = (int)($_POST['jumlah_gabus_total'] ?? 0);

$pembeli_array = $_POST['pembeli'];
$harga_jual_array = $_POST['harga_jual'];
$gabus_array = $_POST['gabus'];

// ▼▼▼ 3. LOGIKA UPLOAD FOTO (BARU) ▼▼▼
$foto_bukti_path = NULL; // Default NULL jika tidak ada foto
if (isset($_FILES['foto_bukti']) && $_FILES['foto_bukti']['error'] == 0) {
    $target_dir = "uploads/"; // Folder yang Anda buat
    
    // Buat nama file unik untuk menghindari tumpang tindih
    $file_extension = pathinfo($_FILES["foto_bukti"]["name"], PATHINFO_EXTENSION);
    $nama_file_unik = uniqid() . '_' . time() . '.' . $file_extension;
    $target_file = $target_dir . $nama_file_unik;

    // Cek tipe gambar (opsional tapi disarankan)
    $check = getimagesize($_FILES["foto_bukti"]["tmp_name"]);
    if($check !== false) {
        // Pindahkan file
        if (move_uploaded_file($_FILES["foto_bukti"]["tmp_name"], $target_file)) {
            $foto_bukti_path = $target_file; // Simpan path-nya
        } else {
            // Gagal upload
            die("Maaf, terjadi error saat meng-upload file Anda. <a href='../input.php'>Kembali</a>");
        }
    } else {
        // Bukan gambar
        die("File yang di-upload bukan gambar. <a href='../input.php'>Kembali</a>");
    }
}
// ▲▲▲ BATAS LOGIKA UPLOAD FOTO ▲▲▲


// 4. PROSES "UPSERT" DATA MASTER
$conn->begin_transaction();
try {
    
    // --- Proses Kapal Ongkir ---
    $stmt_ongkir_cek = $conn->prepare("SELECT id_ongkir FROM kapal_ongkir WHERE nama_kapal = ?");
    $stmt_ongkir_cek->bind_param("s", $kapal_ongkir_nama);
    $stmt_ongkir_cek->execute();
    $result_ongkir = $stmt_ongkir_cek->get_result();
    if ($result_ongkir->num_rows > 0) {
        $id_ongkir = $result_ongkir->fetch_assoc()['id_ongkir'];
    } else {
        $stmt_ongkir_ins = $conn->prepare("INSERT INTO kapal_ongkir (nama_kapal) VALUES (?)");
        $stmt_ongkir_ins->bind_param("s", $kapal_ongkir_nama);
        $stmt_ongkir_ins->execute();
        $id_ongkir = $conn->insert_id; 
        $stmt_ongkir_ins->close();
    }
    $stmt_ongkir_cek->close();

    // 5. SIMPAN DATA TRANSAKSI (KE TABEL LELANG)
    $stmt_lelang = $conn->prepare("INSERT INTO lelang (id_user, id_kapal, id_pembeli, id_ongkir, tanggal, harga_lelang, jumlah_gabus, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt_lelang === false) {
         throw new Exception("Gagal menyiapkan statement lelang: " . $conn->error);
    }

    foreach ($pembeli_array as $index => $nama_pembeli) {
        $nama_pembeli = trim($nama_pembeli);
        $harga_jual = (float)$harga_jual_array[$index];
        $gabus_per_pembeli = (int)$gabus_array[$index];
        
        if (empty($nama_pembeli)) { continue; }
        
        $total_row = $harga_jual * $gabus_per_pembeli;

        // --- Proses "Upsert" Pembeli ---
        $stmt_pembeli_cek = $conn->prepare("SELECT id_pembeli FROM pembeli WHERE nama = ?");
        $stmt_pembeli_cek->bind_param("s", $nama_pembeli);
        $stmt_pembeli_cek->execute();
        $result_pembeli = $stmt_pembeli_cek->get_result();
        
        if ($result_pembeli->num_rows > 0) {
            $id_pembeli = $result_pembeli->fetch_assoc()['id_pembeli'];
        } else {
            $stmt_pembeli_ins = $conn->prepare("INSERT INTO pembeli (nama) VALUES (?)");
            $stmt_pembeli_ins->bind_param("s", $nama_pembeli);
            $stmt_pembeli_ins->execute();
            $id_pembeli = $conn->insert_id;
            $stmt_pembeli_ins->close();
        }
        $stmt_pembeli_cek->close();

        // --- Eksekusi Insert ke Tabel Lelang ---
        $stmt_lelang->bind_param("iiiisdid", $id_user, $id_kapal, $id_pembeli, $id_ongkir, $tanggal, $harga_jual, $gabus_per_pembeli, $total_row);
        $stmt_lelang->execute();
    }
    $stmt_lelang->close();

    // --- 6. SIMPAN REKAP GABUS TOTAL (DIPERBARUI) ---
    // (Simpan HANYA jika ada total gabus ATAU ada foto)
    if ($jumlah_gabus_total > 0 || $foto_bukti_path !== NULL) {
        
        $sql_gabus = "INSERT INTO rekap_gabus (tanggal, id_kapal, id_ongkir, jumlah_gabus, foto_bukti) 
                      VALUES (?, ?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE 
                      jumlah_gabus = VALUES(jumlah_gabus),
                      foto_bukti = VALUES(foto_bukti)"; // Update foto juga
                      
        $stmt_gabus = $conn->prepare($sql_gabus);
        if ($stmt_gabus === false) {
            throw new Exception("Gagal menyiapkan statement rekap_gabus: " . $conn->error);
        }
        
        // s = string (path foto), i = integer
        $stmt_gabus->bind_param("siiis", $tanggal, $id_kapal, $id_ongkir, $jumlah_gabus_total, $foto_bukti_path);
        $stmt_gabus->execute();
        $stmt_gabus->close();
    }

    $conn->commit();
    $conn->close();

    // Kembalikan ke halaman laporan (user_dashboard.php)
    header("Location: ../user_dashboard.php?status=success&tanggal=" . $tanggal);
    exit();

} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    // Jika upload file berhasil tapi SQL gagal, hapus file yg ter-upload
    if ($foto_bukti_path !== NULL && file_exists($foto_bukti_path)) {
        unlink($foto_bukti_path);
    }
    $conn->close();
    die("Penyimpanan data gagal. Error: " . $exception->getMessage() . " <a href='../input.php'>Kembali</a>");
}
?>