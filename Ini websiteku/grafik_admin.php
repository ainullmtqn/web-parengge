<?php
session_start();
include 'includes/koneksi.php'; // Asumsi $conn ada di sini

// 1. PROTEKSI HALAMAN (ADMIN ONLY)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: index.php');
    exit();
}

// 2. LOGIKA FILTER (RENTANG TANGGAL)
$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-d', strtotime('-7 days'));
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');


// 3. AMBIL DATA REKAP YANG SUDAH DISIMPAN
$rekap_tersimpan = [];
$query_rekap = $conn->prepare("SELECT * FROM hasil_lelang WHERE tanggal BETWEEN ? AND ?"); 
$query_rekap->bind_param("ss", $tanggal_mulai, $tanggal_selesai);
$query_rekap->execute();
$hasil_rekap = $query_rekap->get_result();
while ($rekap = $hasil_rekap->fetch_assoc()) {
    $kunci = $rekap['tanggal'] . '|' . $rekap['nama_kapten'] . '|' . $rekap['nama_kapal_ongkir'];
    $rekap_tersimpan[$kunci] = $rekap;
}
$query_rekap->close();


// 4. SQL (Mengambil semua data lelang)
$query_lelang = "SELECT 
                    lelang.*, kapal.nama_kapten, kapal_ongkir.nama_kapal as nama_kapal_ongkir
                 FROM lelang 
                 JOIN kapal ON lelang.id_kapal = kapal.id_kapal
                 JOIN kapal_ongkir ON lelang.id_ongkir = kapal_ongkir.id_ongkir 
                 WHERE lelang.tanggal BETWEEN ? AND ?";
                  
$stmt_lelang = $conn->prepare($query_lelang);
$stmt_lelang->bind_param("ss", $tanggal_mulai, $tanggal_selesai);
$stmt_lelang->execute();
$hasil_lelang = $stmt_lelang->get_result();

// 5. LOGIKA PENGELOMPOKAN DATA (GROUPING)
$grouped_data = []; 
while ($row = $hasil_lelang->fetch_assoc()) {
    $tanggal = $row['tanggal'];
    $kapten = $row['nama_kapten'];
    $ongkir = $row['nama_kapal_ongkir'];
    if (!isset($grouped_data[$tanggal])) $grouped_data[$tanggal] = [];
    if (!isset($grouped_data[$tanggal][$kapten])) $grouped_data[$tanggal][$kapten] = [];
    if (!isset($grouped_data[$tanggal][$kapten][$ongkir])) {
        $kunci_rekap = $tanggal . '|' . $kapten . '|' . $ongkir;
        $biaya_tambahan_tersimpan = 0; $biaya_gabus_tersimpan = 0;
        $is_archived = 0;
        if (isset($rekap_tersimpan[$kunci_rekap])) {
            $data_rekap = $rekap_tersimpan[$kunci_rekap];
            $biaya_tambahan_tersimpan = $data_rekap['biaya_tambahan'];
            $biaya_gabus_tersimpan = $data_rekap['biaya_gabus'];
            $is_archived = $data_rekap['is_archived'];
        }
        $grouped_data[$tanggal][$kapten][$ongkir] = [
            'subtotal' => 0,
            'biaya_tambahan' => $biaya_tambahan_tersimpan,
            'biaya_gabus' => $biaya_gabus_tersimpan,
            'is_archived' => $is_archived
        ];
    }
    $grouped_data[$tanggal][$kapten][$ongkir]['subtotal'] += $row['total'];
}

// 6. LOGIKA DATA UNTUK GRAFIK ADMIN (LABA BERSIH PER KAPTEN)
$laba_per_kapten = [];
foreach ($grouped_data as $tanggal_grup => $kapten_groups) {
    foreach ($kapten_groups as $kapten_nama => $ongkir_groups) {
        foreach ($ongkir_groups as $ongkir_nama => $data) {
            if ($data['is_archived'] == 0) { 
                $laba_bersih_grup = $data['subtotal'] - $data['biaya_tambahan'] - $data['biaya_gabus'];
                if (!isset($laba_per_kapten[$kapten_nama])) {
                    $laba_per_kapten[$kapten_nama] = 0;
                }
                $laba_per_kapten[$kapten_nama] += $laba_bersih_grup;
            }
        }
    }
}
$chart_labels_admin = json_encode(array_keys($laba_per_kapten));
$chart_data_laba_admin = json_encode(array_values($laba_per_kapten));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Grafik Laba Admin</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.3"> 
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    </head>
<body>
<div class="container">
    
    <header class="dashboard-header">
        <div class="header-user">
            ADMIN: Grafik 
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

        <div class="header-actions">
            <a href="admin_dashboard.php" class="btn-submit" style="background-color: var(--primary-color);">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </header>
    <div class="card">
        <div class="container-grafik">
            <canvas id="adminChart"></canvas>
        </div>
    </div>
    
</div>

<script>
    const ctxAdmin = document.getElementById('adminChart');
    new Chart(ctxAdmin, {
        type: 'bar',
        data: {
            labels: <?php echo $chart_labels_admin; ?>,
            datasets: [{
                label: 'Total Laba Bersih',
                data: <?php echo $chart_data_laba_admin; ?>,
                backgroundColor: 'rgba(74, 85, 104, 0.6)', // Warna primary
                borderColor: 'rgba(74, 85, 104, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value, index, values) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) { label += ': '; }
                            if (context.parsed.y !== null) {
                                label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                            return label;
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>