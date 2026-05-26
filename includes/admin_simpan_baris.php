<?php
session_start();
include 'koneksi.php';

// 1. VALIDASI & KEAMANAN
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin' || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: ../index.php');
    exit();
}

// 2. AMBIL DATA DARI FORM
$id_user = $_POST['id_user'];
$id_kapal = (int)$_POST['id_kapal'];
$id_ongkir = (int)$_POST['id_ongkir'];
$tanggal = $_POST['tanggal'];

$nama_pembeli = trim($_POST['pembeli']);
$harga_jual = (float)$_POST['harga_jual'];
$gabus_per_pembeli = (int)$_POST['gabus'];

if (empty($nama_pembeli) || $id_kapal == 0 || $id_ongkir == 0) {
     die("Data tidak lengkap. <a href='../admin_dashboard.php'>Kembali</a>");
}

$conn->begin_transaction();
try {

    // --- 3. Proses "Upsert" Pembeli ---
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

    // --- 4. SIMPAN DATA TRANSAKSI (KE TABEL LELANG) ---
    $total_row = $harga_jual * $gabus_per_pembeli;
    
    $stmt_lelang = $conn->prepare("INSERT INTO lelang (id_user, id_kapal, id_pembeli, id_ongkir, tanggal, harga_lelang, jumlah_gabus, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt_lelang === false) {
         throw new Exception("Gagal menyiapkan statement lelang: ". $conn->error);
    }
    
    $stmt_lelang->bind_param("iiiisdid", $id_user, $id_kapal, $id_pembeli, $id_ongkir, $tanggal, $harga_jual, $gabus_per_pembeli, $total_row);
    $stmt_lelang->execute();
    
    $conn->commit();
    $stmt_lelang->close();
    $conn->close();

    // Kembalikan ke dashboard (filternya akan otomatis menyesuaikan)
    header("Location: ../admin_dashboard.php?status=baris_sukses");
    exit();

} catch (mysqli_sql_exception $exception) {
    $conn->rollback();
    $conn->close();
    die("Penyimpanan data gagal. Error: " . $exception->getMessage() . " <a href='../admin_dashboard.php'>Kembali</a>");
}
?>