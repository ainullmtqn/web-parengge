<?php
session_start();
include 'includes/koneksi.php';

// PROTEKSI HALAMAN (USER ONLY)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user' || !isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit();
}
$id_user_login = $_SESSION['id_user'];

// PROSES TAMBAH PENGELUARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $tanggal = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'];
    $sumber_dana = $_POST['sumber_dana'];
    $jumlah = $_POST['jumlah'];
    
    // Hilangkan format Rp atau titik
    $jumlah = preg_replace('/[^0-9]/', '', $jumlah);

    if (!empty($tanggal) && !empty($keterangan) && !empty($sumber_dana) && !empty($jumlah)) {
        $stmt = $conn->prepare("INSERT INTO pengeluaran (id_user, tanggal, keterangan, sumber_dana, jumlah) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isssi", $id_user_login, $tanggal, $keterangan, $sumber_dana, $jumlah);
        if ($stmt->execute()) {
            header("Location: pengeluaran_user.php?status=success_add");
            exit();
        } else {
            header("Location: pengeluaran_user.php?status=error_add");
            exit();
        }
    }
}

// PROSES HAPUS PENGELUARAN
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM pengeluaran WHERE id_pengeluaran = ? AND id_user = ?");
    $stmt->bind_param("ii", $delete_id, $id_user_login);
    if ($stmt->execute()) {
        header("Location: pengeluaran_user.php?status=success_delete");
        exit();
    } else {
        header("Location: pengeluaran_user.php?status=error_delete");
        exit();
    }
}

// FILTER TANGGAL
$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-d', strtotime('-7 days'));
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');

// AMBIL DATA
$query = "SELECT pengeluaran.*, kapal.plat_kapal, kapal.nama_kapten 
          FROM pengeluaran 
          LEFT JOIN kapal ON pengeluaran.sumber_dana = kapal.id_kapal 
          WHERE pengeluaran.id_user = ? AND pengeluaran.tanggal BETWEEN ? AND ? 
          ORDER BY pengeluaran.tanggal DESC, pengeluaran.id_pengeluaran DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("iss", $id_user_login, $tanggal_mulai, $tanggal_selesai);
$stmt->execute();
$result = $stmt->get_result();

// Fetch Kapal for Dropdown
$kapal_query = "SELECT id_kapal, plat_kapal, nama_kapten FROM kapal";
$kapal_result = $conn->query($kapal_query);
$kapal_options = "";
while($k = $kapal_result->fetch_assoc()) {
    $kapal_options .= "<option value='".$k['id_kapal']."'>".htmlspecialchars($k['plat_kapal'] . " - " . $k['nama_kapten'])."</option>";
}

$total_pengeluaran = 0;
$pengeluaran_list = [];
while ($row = $result->fetch_assoc()) {
    $pengeluaran_list[] = $row;
    $total_pengeluaran += $row['jumlah'];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard User - Pengeluaran</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=8.0">
</head>
<body>
<div class="container">
    <header class="dashboard-header">
        <div class="header-user">
            <?php echo htmlspecialchars($_SESSION['username']); ?> (Catatan Pengeluaran)
        </div>

        <form class="header-filter" method="GET" action="">
            <div class="filter-row">
                <label for="mulai">Dari Tanggal:</label>
                <input type="date" id="mulai" name="mulai" value="<?php echo htmlspecialchars($tanggal_mulai); ?>">
            </div>
            <div class="filter-row">
                <label for="selesai">Sampai Tanggal:</label>
                <input type="date" id="selesai" name="selesai" value="<?php echo htmlspecialchars($tanggal_selesai); ?>">
                <button type="submit">Filter</button>
            </div>
        </form>

        <div class="header-actions" style="display: flex; gap: 10px;">
            <a href="user_dashboard.php" class="btn-edit" style="background-color: var(--text-dark); padding: 10px 15px;">
                &larr; Back To Dashboard
            </a>
        </div>
    </header>

    <!-- Notifikasi -->
    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] == 'success_add'): ?>
            <div class="card" style="background-color: #d4edda; color: #155724; border-color: #c3e6cb; padding: 15px; margin-bottom: 20px;">Berhasil menambahkan pengeluaran.</div>
        <?php elseif ($_GET['status'] == 'success_delete'): ?>
            <div class="card" style="background-color: #d4edda; color: #155724; border-color: #c3e6cb; padding: 15px; margin-bottom: 20px;">Berhasil menghapus pengeluaran.</div>
        <?php elseif (strpos($_GET['status'], 'error') !== false): ?>
            <div class="card" style="background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; padding: 15px; margin-bottom: 20px;">Terjadi kesalahan. Silakan coba lagi.</div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Form Tambah Pengeluaran -->
    <div class="card">
        <div class="card-header">
            <div class="header-info">
                <h2>Tambah Pengeluaran Baru</h2>
            </div>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="form-meta-grid" style="margin-bottom: 20px;">
                <div class="form-group">
                    <label>Tanggal</label>
                    <input type="date" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" placeholder="Contoh: Beli bensin, bayar makan, dll" required>
                </div>
                <div class="form-group">
                    <label>Sumber Dana (Kapal)</label>
                    <select name="sumber_dana" required style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                        <?php echo $kapal_options; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah (Rp)</label>
                    <input type="text" id="input-jumlah" name="jumlah" placeholder="0" required oninput="formatRupiahInput(this)">
                </div>
            </div>
            <div style="text-align: right;">
                <button type="submit" class="btn-submit">Simpan Pengeluaran</button>
            </div>
        </form>
    </div>

    <!-- Tabel Data Pengeluaran -->
    <div class="card">
        <div class="card-header">
            <div class="header-info">
                <h2>Riwayat Pengeluaran Saya</h2>
            </div>
        </div>
        
        <?php if (empty($pengeluaran_list)): ?>
            <p style="text-align: center; color: #888; padding: 20px;">Belum ada data pengeluaran pada rentang tanggal ini.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">Aksi</th>
                        <th style="width: 150px;">Tanggal</th>
                        <th>Keterangan</th>
                        <th style="width: 150px;">Sumber Dana</th>
                        <th style="text-align: right; width: 200px;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pengeluaran_list as $row): ?>
                        <tr>
                            <td style="text-align: center;">
                                <a href="pengeluaran_user.php?delete_id=<?php echo $row['id_pengeluaran']; ?>" class="btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus pengeluaran ini?')">&times;</a>
                            </td>
                            <td><?php echo date("d F Y", strtotime($row['tanggal'])); ?></td>
                            <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                            <td style="text-transform: capitalize;"><?php echo htmlspecialchars($row['plat_kapal'] ? $row['plat_kapal'] . ' - ' . $row['nama_kapten'] : 'Tidak Diketahui'); ?></td>
                            <td style="text-align: right;">Rp <?php echo number_format($row['jumlah'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Total Pengeluaran -->
    <div class="card" style="background-color: var(--danger-color); color: var(--bg-white);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h2 style="color: var(--bg-white); margin: 0;">Total Pengeluaran</h2>
            <span style="font-size: 1.8rem; font-weight: bold;">
                Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?>
            </span>
        </div>
    </div>

    <a href="logout.php" class="logout-link">Logout</a>
</div>

<script>
function formatRupiahInput(visibleInput) {
    var nilaiMentah = visibleInput.value.replace(/[^0-9]/g, ''); 
    var number_string = nilaiMentah;
    var sisa = number_string.length % 3;
    var rupiah = number_string.substr(0, sisa);
    var ribuan = number_string.substr(sisa).match(/\d{3}/g);
    if (ribuan) {
        var separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }
    visibleInput.value = (rupiah === '') ? '' : rupiah;
}
</script>
</body>
</html>
