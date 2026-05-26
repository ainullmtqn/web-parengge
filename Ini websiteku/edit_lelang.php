<?php
session_start();
include 'includes/koneksi.php'; // Asumsi $conn ada di sini

// 1. PROTEKSI HALAMAN (Izinkan 'admin' ATAU 'user')
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'user')) {
    header('Location: index.php');
    exit();
}

// 2. ID LELANG WAJIB ADA
if (!isset($_GET['id'])) {
    // Jika tidak ada ID, kembalikan ke halaman default
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: lihat_data.php');
    }
    exit();
}

$id_lelang = (int)$_GET['id'];

// 3. LOGIKA URL KEMBALI (Batal)
$tanggal_asal = $_GET['tanggal'] ?? date("Y-m-d");
$return_to = $_GET['return_to'] ?? 'user'; // Ambil 'return_to' dari URL

$url_batal = "user_dashboard.php?tanggal=" . htmlspecialchars($tanggal_asal); // Default untuk user
$return_to_value = "user"; // Nilai untuk dikirim ke proses_update

if ($return_to == 'admin') {
    $url_batal = "admin_dashboard.php"; // Halaman kembali untuk admin
    // Anda bisa tambahkan filter tanggal di sini jika admin_dashboard.php menerimanya
    // cth: $url_batal = "admin_dashboard.php?mulai=...&selesai=...";
    $return_to_value = "admin";
}


// 4. Ambil data lama dari tabel 'lelang'
$stmt = $conn->prepare("SELECT lelang.*, p.nama as nama_pembeli 
                        FROM lelang
                        JOIN pembeli p ON lelang.id_pembeli = p.id_pembeli
                        WHERE lelang.id_lelang = ?");
$stmt->bind_param("i", $id_lelang);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Data tidak ditemukan.");
}

// 5. Ambil daftar pembeli untuk datalist
$pembeli_list = mysqli_query($conn, "SELECT nama FROM pembeli");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Data Lelang</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.2"> 
</head>
<body>
<div class="container" style="max-width: 600px;">
    
    <div class="card">
        <div class="card-header">
            <h2>Edit Data Lelang</h2>
            <p>Anda sedang mengedit data untuk ID: <?php echo $id_lelang; ?></p>
        </div>
        
        <form action="includes/proses_update_lelang.php" method="POST">
            <input type="hidden" name="id_lelang" value="<?php echo $id_lelang; ?>">
            
            <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($return_to_value); ?>">
            <input type="hidden" name="tanggal_asal" value="<?php echo htmlspecialchars($tanggal_asal); ?>">

            <div class="form-group">
                <label for="pembeli">Nama Pembeli:</label>
                <input list="list_pembeli" id="pembeli" name="pembeli" value="<?php echo htmlspecialchars($data['nama_pembeli']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="harga_jual">Harga Jual:</label>
                <input type="number" id="harga_jual" name="harga_jual" value="<?php echo $data['harga_lelang']; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="gabus">Jumlah Gabus:</label>
                <input type="number" id="gabus" name="gabus" value="<?php echo $data['jumlah_gabus']; ?>" required>
            </div>
            
            <div class="submit-container" style="display: flex; gap: 10px;">
                <a href="<?php echo $url_batal; ?>" class="btn-submit" style="background-color: var(--text-light); color: var(--text-dark); text-decoration: none; text-align: center;">Batal</a>
                <button type="submit" class="btn-submit">Update Data</button>
            </div>
        </form>
    </div>
</div>

<datalist id="list_pembeli">
    <?php while($p = $pembeli_list->fetch_assoc()): ?>
        <option value="<?php echo htmlspecialchars($p['nama']); ?>">
    <?php endwhile; ?>
</datalist>

</body>
</html>