<?php
session_start();
include 'koneksi.php';

// Proteksi Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Ambil ID dari URL
$tanggal = $_GET['tanggal'] ?? '';
$id_kapal = (int)($_GET['id_kapal'] ?? 0);
$id_ongkir = (int)($_GET['id_ongkir'] ?? 0);

if (empty($tanggal) || $id_kapal == 0 || $id_ongkir == 0) {
    die("Data grup tidak lengkap. <a href='admin_dashboard.php'>Kembali</a>");
}

// Ambil data nama untuk ditampilkan
$kapten = $conn->query("SELECT nama_kapten FROM kapal WHERE id_kapal = $id_kapal")->fetch_assoc()['nama_kapten'] ?? 'N/A';
$ongkir = $conn->query("SELECT nama_kapal FROM kapal_ongkir WHERE id_ongkir = $id_ongkir")->fetch_assoc()['nama_kapal'] ?? 'N/A';
$pembeli_list = mysqli_query($conn, "SELECT nama FROM pembeli");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Baris Lelang</title>
    <link rel="stylesheet" href="../css/dashboard_style.css?v=5.4">
</head>
<body>
<div class="container" style="max-width: 800px;">
    
    <form action="admin_simpan_baris.php" method="POST">
        <div class="card">
            <div class="card-header">
                <h2>Tambah Baris Lelang Baru</h2>
            </div>
            <p>Anda menambahkan data untuk grup:</p>
            <ul>
                <li><strong>Tanggal:</strong> <?php echo htmlspecialchars($tanggal); ?></li>
                <li><strong>Kapten:</strong> <?php echo htmlspecialchars($kapten); ?></li>
                <li><strong>Kapal Ongkir:</strong> <?php echo htmlspecialchars($ongkir); ?></li>
            </ul>

            <input type="hidden" name="id_user" value="<?php echo $_SESSION['id_user']; ?>"> 
            <input type="hidden" name="tanggal" value="<?php echo htmlspecialchars($tanggal); ?>">
            <input type="hidden" name="id_kapal" value="<?php echo $id_kapal; ?>">
            <input type="hidden" name="id_ongkir" value="<?php echo $id_ongkir; ?>">

            <hr>
            
            <div class="form-meta-grid">
                <div class="form-group">
                    <label for="pembeli">Nama Pembeli</label>
                    <input list="list_pembeli" id="pembeli" name="pembeli" placeholder="Ketik baru atau pilih..." required>
                </div>
                <div class="form-group">
                    <label for="harga_jual">Harga Jual</label>
                    <input type="number" id="harga_jual" name="harga_jual" value="0" required>
                </div>
                 <div class="form-group">
                    <label for="gabus">Jumlah Gabus</label>
                    <input type="number" id="gabus" name="gabus" value="0" required>
                </div>
            </div>
        </div>

        <div class="submit-container" style="display: flex; justify-content: space-between;">
             <a href="../admin_dashboard.php" class="btn-submit" style="background-color: var(--text-light);">Batal</a>
            <button type="submit" class="btn-submit">Simpan Baris Baru</button>
        </div>
    </form>
</div>

<datalist id="list_pembeli">
    <?php mysqli_data_seek($pembeli_list, 0); ?>
    <?php while($p = $pembeli_list->fetch_assoc()): ?>
        <option value="<?php echo htmlspecialchars($p['nama']); ?>">
    <?php endwhile; ?>
</datalist>

</body>
</html>