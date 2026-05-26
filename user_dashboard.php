<?php
session_start();
include 'includes/koneksi.php'; // Asumsi $conn ada di sini

// 1. PROTEKSI HALAMAN (USER ONLY)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user' || !isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit();
}
$id_user_login = $_SESSION['id_user'];

// 2. LOGIKA FILTER (RENTANG TANGGAL)
$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-d', strtotime('-7 days'));
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');

// 3. SQL (HANYA AMBIL DATA MILIK USER INI)
$query_lelang = "SELECT 
                    lelang.*, 
                    pembeli.nama as nama_pembeli, 
                    kapal.nama_kapten,
                    kapal_ongkir.nama_kapal as nama_kapal_ongkir,
                    rg.jumlah_gabus AS total_gabus_tercatat 
                 FROM lelang 
                 JOIN pembeli ON lelang.id_pembeli = pembeli.id_pembeli
                 JOIN kapal ON lelang.id_kapal = kapal.id_kapal
                 JOIN kapal_ongkir ON lelang.id_ongkir = kapal_ongkir.id_ongkir 
                 LEFT JOIN rekap_gabus rg ON lelang.tanggal = rg.tanggal 
                                         AND lelang.id_kapal = rg.id_kapal 
                                         AND lelang.id_ongkir = rg.id_ongkir
                 WHERE lelang.tanggal BETWEEN ? AND ? 
                   AND lelang.id_user = ?
                 GROUP BY lelang.id_lelang 
                 ORDER BY 
                    lelang.tanggal ASC,
                    kapal.nama_kapten ASC, 
                    kapal_ongkir.nama_kapal ASC";
                  
$stmt_lelang = $conn->prepare($query_lelang);
$stmt_lelang->bind_param("ssi", $tanggal_mulai, $tanggal_selesai, $id_user_login); 
$stmt_lelang->execute();
$hasil_lelang = $stmt_lelang->get_result();

// 4. LOGIKA PENGELOMPOKAN DATA (GROUPING)
$grouped_data = []; 
$grand_total = 0;   
while ($row = $hasil_lelang->fetch_assoc()) {
    $tanggal = $row['tanggal'];
    $kapten = $row['nama_kapten'];
    $ongkir = $row['nama_kapal_ongkir'];
    if (!isset($grouped_data[$tanggal])) $grouped_data[$tanggal] = [];
    if (!isset($grouped_data[$tanggal][$kapten])) $grouped_data[$tanggal][$kapten] = [];
    if (!isset($grouped_data[$tanggal][$kapten][$ongkir])) {
        $jumlah_gabus_grup = $row['total_gabus_tercatat'] ?? 0; 
        $grouped_data[$tanggal][$kapten][$ongkir] = [
            'rows' => [], 
            'subtotal' => 0,
            'jumlah_gabus' => $jumlah_gabus_grup
        ];
    }
    $grouped_data[$tanggal][$kapten][$ongkir]['rows'][] = $row;
    $grouped_data[$tanggal][$kapten][$ongkir]['subtotal'] += $row['total'];
    $grand_total += $row['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard User - Laporan Saya</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.2"> 

    <!-- 
      ===============================================================
      [PERUBAHAN 1] Menambahkan library html2canvas
      ===============================================================
    -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <!-- =============================================================== -->

</head>
<body>
<div class="container">
    
    <header class="dashboard-header">
        <div class="header-user">
            <?php echo htmlspecialchars($_SESSION['username']); ?> (Laporan Saya)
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
            <a href="grafik_user.php" class="btn-edit" style="background-color: var(--text-dark); padding: 10px 15px;">
                Lihat Grafik
            </a>
            <a href="pengeluaran_user.php" class="btn-edit" style="background-color: var(--danger-color); padding: 10px 15px;">
                Pengeluaran
            </a>
            <a href="input.php" class="btn-edit" style="padding: 10px 15px;">
                Input Data Baru
            </a>
        </div>
    </header>
    <?php if (empty($grouped_data)): ?>
        <div class="card"><p style="text-align: center; color: #888;">Tidak ada data lelang pada rentang tanggal ini.</p></div>
    <?php else: ?>
        <?php $table_counter = 0; // [PERUBAHAN 2] Menambahkan counter ?>
        <?php foreach ($grouped_data as $tanggal_grup => $kapten_groups): ?>
            <?php foreach ($kapten_groups as $kapten_nama => $ongkir_groups): ?>
                <?php foreach ($ongkir_groups as $ongkir_nama => $data): ?>
                    <?php 
                    $table_counter++;
                    // Buat ID Card yang unik & nama file
                    $card_id = "card-user-{$table_counter}";
                    $filename_png = "laporan_user_" . $tanggal_grup . "_" . preg_replace("/[^a-zA-Z0-9]+/", "", $kapten_nama) . ".png";
                    ?>
                    
                    <!-- [PERUBAHAN 3] Menambahkan ID unik ke card -->
                    <div class="card" id="<?php echo $card_id; ?>">
                        <div class="card-header">
                            <div class="header-info">
                                <h2 style="color: var(--primary-color);">Kapten: <?php echo htmlspecialchars($kapten_nama); ?></h2>
                                <p>
                                    Kapal Ongkir: <?php echo htmlspecialchars($ongkir_nama); ?> | Total Gabus: <?php echo $data['jumlah_gabus']; ?>
                                </p>
                            </div>
                            <div class="header-date">
                                <span><?php echo date("d F Y", strtotime($tanggal_grup)); ?></span>
                                <br>
                                <!-- 
                                  ===============================================================
                                  [PERUBAHAN 4] Tombol Download PNG ditambahkan
                                  ===============================================================
                                -->
                                <button type="button" 
                                   class="btn-edit" 
                                   style="background-color: var(--primary-color); margin-top: 5px;"
                                   onclick="downloadCardAsPNG('<?php echo $card_id; ?>', '<?php echo $filename_png; ?>', this)">
                                    Download PNG
                                </button>
                                <!-- =============================================================== -->
                            </div>
                        </div>
                        
                        <hr style="border: 0; height: 1px; background: #e0e0e0; margin: 0 0 20px 0;">

                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="col-aksi-edit">Aksi</th>
                                    <th class="col-aksi-lunas">Lunas</th> 
                                    <th>Pembeli</th>
                                    <th style="text-align:right;">Harga Lelang</th>
                                    <th style="text-align:right;">Gabus</th>
                                    <th style="text-align:right;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data['rows'] as $row): ?>
                                    <?php $lunas_class = $row['status_lunas'] == 1 ? 'row-lunas' : ''; ?>
                                    <tr class="<?php echo $lunas_class; ?>" id="row-lelang-<?php echo $row['id_lelang']; ?>">
                                        
                                        <td class="col-aksi-edit">
                                            <a href="edit_lelang.php?id=<?php echo $row['id_lelang']; ?>&return_to=user" class="btn-edit">
                                                Edit
                                            </a>
                                        </td>
                                        
                                        <td class="col-aksi-lunas">
                                            <input type="checkbox"
                                                   class="lunas-checkbox"
                                                   data-id="<?php echo $row['id_lelang']; ?>"
                                                   onclick="updateLunas(this)"
                                                   <?php echo ($row['status_lunas'] == 1) ? 'checked' : ''; ?>>
                                        </td>

                                        <td><?php echo htmlspecialchars($row['nama_pembeli']); ?></td>
                                        <td style="text-align:right;"><?php echo number_format($row['harga_lelang']); ?></td>
                                        <td style="text-align:right;"><?php echo $row['jumlah_gabus']; ?></td>
                                        <td style="text-align:right;"><?php echo number_format($row['total']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="subtotal-row">
                                    <td></td>
                                    <td></td>
                                    <td colspan="3" class="subtotal-label">Total Kotor:</td>
                                    <td style="text-align:right;">
                                        Rp <?php echo number_format($data['subtotal']); ?>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="card" style="background-color: var(--text-dark); color: var(--bg-white);">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2 style="color: var(--bg-white); margin: 0;">Grand Total Saya</h2>
                <span style="font-size: 1.8rem; font-weight: bold;">
                    Rp <?php echo number_format($grand_total); ?>
                </span>
            </div>
        </div>
    <?php endif; ?>
    
    <a href="logout.php" class="logout-link">Logout</a>
</div>

<script>
    
    // --- [PERUBAHAN 5] FUNGSI BARU UNTUK DOWNLOAD PNG ---
    function downloadCardAsPNG(cardId, filename, button) {
        var elementToCapture = document.getElementById(cardId);
        
        // Simpan teks asli & nonaktifkan tombol
        var originalButtonText = button.innerHTML;
        button.innerHTML = 'Memproses...';
        button.disabled = true;

        // Sembunyikan tombol-tombol di header card agar tidak ikut ter-foto
        var headerButtons = elementToCapture.querySelector('.header-date');
        if (headerButtons) headerButtons.style.display = 'none';

        html2canvas(elementToCapture, {
            useCORS: true,
            scale: 2 // Meningkatkan resolusi gambar 2x lipat
        }).then(function(canvas) {
            // Buat link download
            var link = document.createElement('a');
            link.href = canvas.toDataURL('image/png');
            link.download = filename;
            
            // Klik link secara otomatis
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            // Kembalikan tombol ke keadaan semula
            if (headerButtons) headerButtons.style.display = 'block'; // Tampilkan lagi
            button.innerHTML = originalButtonText;
            button.disabled = false;
        }).catch(function(error) {
            console.error('Oops, ada yang salah!', error);
            alert('Gagal membuat gambar. Cek console log.');
            // Kembalikan tombol jika gagal
            if (headerButtons) headerButtons.style.display = 'block';
            button.innerHTML = originalButtonText;
            button.disabled = false;
        });
    }
    // --- AKHIR FUNGSI BARU ---


    // Fungsi untuk update status lunas
    function updateLunas(checkbox) {
        var id_lelang = checkbox.dataset.id;
        var is_lunas = checkbox.checked;
        var row = document.getElementById('row-lelang-' + id_lelang);

        fetch('includes/update_lunas.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                id_lelang: id_lelang,
                lunas: is_lunas
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                if (is_lunas) {
                    row.classList.add('row-lunas');
                } else {
                    row.classList.remove('row-lunas');
                }
            } else {
                alert('Gagal memperbarui status: ' + data.message);
                checkbox.checked = !is_lunas; 
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan. Periksa koneksi Anda.');
            checkbox.checked = !is_lunas;
        });
    }
</script>

</body>
</html>