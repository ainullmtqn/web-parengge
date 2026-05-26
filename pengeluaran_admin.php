<?php
session_start();
include 'includes/koneksi.php';

// PROTEKSI HALAMAN (ADMIN ONLY)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: index.php');
    exit();
}

// PROSES HAPUS PENGELUARAN OLEH ADMIN
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM pengeluaran WHERE id_pengeluaran = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        header("Location: pengeluaran_admin.php?status=success_delete");
        exit();
    } else {
        header("Location: pengeluaran_admin.php?status=error_delete");
        exit();
    }
}

// FILTER TANGGAL
$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-d', strtotime('-7 days'));
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');

// AMBIL DATA SEMUA PENGELUARAN (JOIN DENGAN USER)
$query = "SELECT pengeluaran.*, user.username, kapal.plat_kapal, kapal.nama_kapten 
          FROM pengeluaran 
          JOIN user ON pengeluaran.id_user = user.id_user 
          LEFT JOIN kapal ON pengeluaran.sumber_dana = kapal.id_kapal
          WHERE pengeluaran.tanggal BETWEEN ? AND ? 
          ORDER BY pengeluaran.tanggal DESC, pengeluaran.id_pengeluaran DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $tanggal_mulai, $tanggal_selesai);
$stmt->execute();
$result = $stmt->get_result();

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
    <title>Admin Dashboard - Semua Pengeluaran</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=8.0">
</head>
<body>
<div class="container">
    <header class="dashboard-header">
        <div class="header-user">
            ADMIN: <?php echo htmlspecialchars($_SESSION['username']); ?> (Semua Pengeluaran)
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
            <a href="admin_dashboard.php" class="btn-edit" style="background-color: var(--text-dark); padding: 10px 15px;">
                &larr; Back To Dashboard
            </a>
        </div>
    </header>

    <!-- Notifikasi -->
    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] == 'success_delete'): ?>
            <div class="card" style="background-color: #d4edda; color: #155724; border-color: #c3e6cb; padding: 15px; margin-bottom: 20px;">Berhasil menghapus pengeluaran.</div>
        <?php elseif (strpos($_GET['status'], 'error') !== false): ?>
            <div class="card" style="background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; padding: 15px; margin-bottom: 20px;">Terjadi kesalahan. Silakan coba lagi.</div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Tabel Data Pengeluaran -->
    <div class="card">
        <div class="card-header">
            <div class="header-info">
                <h2>Riwayat Semua Pengeluaran</h2>
                <p>Data pengeluaran dari seluruh user.</p>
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
                        <th style="width: 150px;">User</th>
                        <th>Keterangan</th>
                        <th style="width: 150px;">Sumber Dana</th>
                        <th style="text-align: right; width: 200px;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pengeluaran_list as $row): ?>
                        <tr>
                            <td style="text-align: center;">
                                <a href="pengeluaran_admin.php?delete_id=<?php echo $row['id_pengeluaran']; ?>" class="btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus pengeluaran ini?')">&times;</a>
                            </td>
                            <td><?php echo date("d F Y", strtotime($row['tanggal'])); ?></td>
                            <td style="font-weight: bold; color: var(--primary-color);"><?php echo htmlspecialchars($row['username']); ?></td>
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
            <h2 style="color: var(--bg-white); margin: 0;">Total Keseluruhan Pengeluaran</h2>
            <span style="font-size: 1.8rem; font-weight: bold;">
                Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?>
            </span>
        </div>
    </div>

    <a href="logout.php" class="logout-link">Logout</a>
</div>
</body>
</html>
