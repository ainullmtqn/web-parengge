<?php
session_start();
include 'includes/koneksi.php';

// Memeriksa apakah user sudah login
if (!isset($_SESSION['role'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Halaman Hasil View</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.2"> 
    <style>
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background-color: var(--bg-white); }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: var(--primary-color); color: white; }
        .lunas { color: green; font-weight: bold; }
        .belum-lunas { color: red; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <header class="dashboard-header" style="margin-bottom: 20px;">
        <h2>Halaman View - Detail Lelang (Dari Database VIEW)</h2>
        <a href="admin_dashboard.php" class="btn-edit" style="background-color: var(--text-dark);">Kembali ke Dashboard</a>
    </header>

    <div class="card">
        <p>Halaman ini mengambil data dari view <strong>v_detail_lelang</strong> yang ada di database.</p>
        <table>
            <thead>
                <tr>
                    <th>ID Lelang</th>
                    <th>Tanggal</th>
                    <th>Nama Kapten</th>
                    <th>Nama Pembeli</th>
                    <th>Harga Lelang</th>
                    <th>Jumlah Gabus</th>
                    <th>Total</th>
                    <th>Status Lunas</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Mengambil data dari VIEW v_detail_lelang
                $query = "SELECT * FROM v_detail_lelang ORDER BY tanggal DESC LIMIT 50";
                $result = mysqli_query($conn, $query);

                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $status = $row['status_lunas'] == 1 ? '<span class="lunas">Lunas</span>' : '<span class="belum-lunas">Belum</span>';
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['id_lelang']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['tanggal']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['nama_kapten']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['nama_pembeli']) . "</td>";
                        echo "<td>Rp " . number_format($row['harga_lelang'], 0, ',', '.') . "</td>";
                        echo "<td>" . htmlspecialchars($row['jumlah_gabus']) . "</td>";
                        echo "<td>Rp " . number_format($row['total'], 0, ',', '.') . "</td>";
                        echo "<td>" . $status . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' style='text-align:center;'>Tidak ada data view</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
