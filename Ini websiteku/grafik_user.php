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
                    kapal.nama_kapten,
                    kapal_ongkir.nama_kapal as nama_kapal_ongkir,
                    rg.jumlah_gabus AS total_gabus_tercatat 
                 FROM lelang 
                 JOIN kapal ON lelang.id_kapal = kapal.id_kapal
                 JOIN kapal_ongkir ON lelang.id_ongkir = kapal_ongkir.id_ongkir 
                 LEFT JOIN rekap_gabus rg ON lelang.tanggal = rg.tanggal 
                                         AND lelang.id_kapal = rg.id_kapal 
                                         AND lelang.id_ongkir = rg.id_ongkir
                 WHERE lelang.tanggal BETWEEN ? AND ? 
                   AND lelang.id_user = ?
                 GROUP BY lelang.id_lelang 
                 ORDER BY 
                    lelang.tanggal ASC";
                  
$stmt_lelang = $conn->prepare($query_lelang);
$stmt_lelang->bind_param("ssi", $tanggal_mulai, $tanggal_selesai, $id_user_login); 
$stmt_lelang->execute();
$hasil_lelang = $stmt_lelang->get_result();

// 4. LOGIKA PENGELOMPOKAN DATA (GROUPING)
$grouped_data = []; 
while ($row = $hasil_lelang->fetch_assoc()) {
    $tanggal = $row['tanggal'];
    $kapten = $row['nama_kapten'];
    $ongkir = $row['nama_kapal_ongkir'];
    if (!isset($grouped_data[$tanggal])) $grouped_data[$tanggal] = [];
    if (!isset($grouped_data[$tanggal][$kapten])) $grouped_data[$tanggal][$kapten] = [];
    if (!isset($grouped_data[$tanggal][$kapten][$ongkir])) {
        $jumlah_gabus_grup = $row['total_gabus_tercatat'] ?? 0; 
        $grouped_data[$tanggal][$kapten][$ongkir] = [
            'subtotal' => 0,
            'jumlah_gabus' => $jumlah_gabus_grup
        ];
    }
    $grouped_data[$tanggal][$kapten][$ongkir]['subtotal'] += $row['total'];
}

// 5. LOGIKA DATA UNTUK GRAFIK USER (PER HARI)
$chart_data_user = [];
foreach ($grouped_data as $tanggal_grup => $kapten_groups) {
    $daily_kotor = 0;
    $daily_gabus = 0;
    $gabus_dicatat = false;
    foreach ($kapten_groups as $kapten_nama => $ongkir_groups) {
        foreach ($ongkir_groups as $ongkir_nama => $data) {
            $daily_kotor += $data['subtotal'];
            if ($data['jumlah_gabus'] > 0 && !$gabus_dicatat) {
                 $daily_gabus += $data['jumlah_gabus'];
                 $gabus_dicatat = true;
            }
        }
    }
    $chart_data_user[date('d M', strtotime($tanggal_grup))] = [
        'kotor' => $daily_kotor,
        'gabus' => $daily_gabus
    ];
}
$chart_labels_user = json_encode(array_keys($chart_data_user));
$chart_data_kotor_user = json_encode(array_column($chart_data_user, 'kotor'));
$chart_data_gabus_user = json_encode(array_column($chart_data_user, 'gabus'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Grafik Laporan Saya</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.2"> 
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    </head>
<body>
<div class="container">
    
    <header class="dashboard-header">
        <div class="header-user">
            <?php echo htmlspecialchars($_SESSION['username']); ?>: Grafik Harian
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
            <a href="user_dashboard.php" class="btn-submit" style="background-color: var(--primary-color);">
                &larr; Kembali ke Laporan
            </a>
        </div>
    </header>
    <div class="card">
        <div class="container-grafik">
            <canvas id="userChart"></canvas>
        </div>
    </div>
</div>

<script>
    const ctxUser = document.getElementById('userChart');
    new Chart(ctxUser, {
        type: 'bar',
        data: {
            labels: <?php echo $chart_labels_user; ?>,
            datasets: [
            {
                label: 'Total Kotor (Rp)',
                data: <?php echo $chart_data_kotor_user; ?>,
                backgroundColor: 'rgba(42, 157, 143, 0.6)', // Warna success
                borderColor: 'rgba(42, 157, 143, 1)',
                borderWidth: 1,
                yAxisID: 'y_kotor' 
            },
            {
                label: 'Total Gabus',
                data: <?php echo $chart_data_gabus_user; ?>,
                backgroundColor: 'rgba(74, 85, 104, 0.6)', // Warna primary
                borderColor: 'rgba(74, 85, 104, 1)',
                borderWidth: 1,
                yAxisID: 'y_gabus' 
            }]
        },
        options: {
            scales: {
                y_kotor: { 
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                },
                y_gabus: { 
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    grid: {
                        drawOnChartArea: false 
                    },
                    ticks: {
                        callback: function(value) {
                            return value + ' Gabus';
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
                                if (context.dataset.yAxisID === 'y_kotor') {
                                    label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                } else {
                                    label += context.parsed.y + ' Gabus';
                                }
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