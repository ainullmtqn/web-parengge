<?php
// (1) Mulai sesi dan koneksi
session_start();
include 'includes/koneksi.php'; // Asumsi $conn ada di sini

// (2) Tentukan rentang tanggal "Bulan Ini"
$bulan_ini_mulai = date('Y-m-01');
$bulan_ini_selesai = date('Y-m-t'); // 't' = hari terakhir di bulan ini

// (3) Siapkan array untuk menampung data papan informasi
$papan_informasi = [];

// [PERBAIKAN 1] Ambil plat_kapal dari database
$kapal_query = $conn->query("SELECT id_kapal, nama_kapten, plat_kapal FROM kapal ORDER BY nama_kapten ASC");
while ($kapal = $kapal_query->fetch_assoc()) {
    
    $papan_informasi[$kapal['id_kapal']] = [
        'nama_kapten' => $kapal['nama_kapten'],
        'plat_kapal' => $kapal['plat_kapal'],
        'jumlah_lelang_bulanan' => 0,
        'pendapatan_kotor_bulanan' => 0
    ];
}

// (4) Query 1: Menghitung JUMLAH LELANG (TRIPS) per kapten bulan ini
$sql_trips = "SELECT k.id_kapal, COUNT(h.id_hasil_lelang) as jumlah_trips
              FROM hasil_lelang h
              JOIN kapal k ON h.nama_kapten = k.nama_kapten
              WHERE h.tanggal BETWEEN ? AND ?
              AND h.is_archived = 0
              GROUP BY k.id_kapal";
$stmt_trips = $conn->prepare($sql_trips);
$stmt_trips->bind_param("ss", $bulan_ini_mulai, $bulan_ini_selesai);
$stmt_trips->execute();
$hasil_trips = $stmt_trips->get_result();
while ($row = $hasil_trips->fetch_assoc()) {
    if (isset($papan_informasi[$row['id_kapal']])) {
        $papan_informasi[$row['id_kapal']]['jumlah_lelang_bulanan'] = $row['jumlah_trips'];
    }
}
$stmt_trips->close();


// (5) Query 2: Menghitung TOTAL KOTOR per kapten bulan ini
$sql_kotor = "SELECT l.id_kapal, SUM(l.total) as total_kotor
              FROM lelang l
              WHERE l.tanggal BETWEEN ? AND ?
              GROUP BY l.id_kapal";
$stmt_kotor = $conn->prepare($sql_kotor);
$stmt_kotor->bind_param("ss", $bulan_ini_mulai, $bulan_ini_selesai);
$stmt_kotor->execute();
$hasil_kotor = $stmt_kotor->get_result();
while ($row = $hasil_kotor->fetch_assoc()) {
    if (isset($papan_informasi[$row['id_kapal']])) {
        $papan_informasi[$row['id_kapal']]['pendapatan_kotor_bulanan'] = $row['total_kotor'];
    }
}
$stmt_kotor->close();
$conn->close();

// --- Fungsi Helper untuk Cek File ---
function get_image_path($plat_kapal) {
    // Bersihkan plat nomor (hilangkan spasi, dsb.)
    $clean_plat = strtoupper(preg_replace("/[^a-zA-Z0-9]/", "", $plat_kapal));
    // Path: [Folder PHP]/images/kapal/PLAT.png
    $path = 'images/kapal/' . $clean_plat . '.png'; 
    
    // Cek apakah file ada di folder
    if (file_exists($path)) {
        return $path;
    }
    return null;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Papan Informasi Kapal</title>
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">

    <style>
        :root {
             --primary-color: #4A5568;
             --success-color: #2A9D8F;
             --warning-color: #f39c12;
             --bg-light: #F7FAFC;
             
             --wood-frame: #5a4a3a;
             --wood-board: #3d3d3d;
             --board-text: #FFFFFF;
             --board-text-dim: #c5c5c5;
        }

        body {
             font-family: 'Roboto', sans-serif;
             background-color: var(--bg-light);
             color: var(--text-dark);
             margin: 0;
             padding: 10px;
             box-sizing: border-box;
        }
        
        .container {
             max-width: 1000px;
             margin: 20px auto;
             padding: 0;
        }

        /* Header Sederhana untuk Tamu */
        .dashboard-header {
             display: flex;
             flex-direction: column;
             justify-content: space-between;
             align-items: center;
             gap: 15px;
             background-color: var(--bg-white);
             padding: 20px;
             border-radius: 12px;
             box-shadow: 0 4px 12px rgba(45, 55, 72, 0.08);
             margin-bottom: 25px;
        }
        
        .header-user {
             font-size: 1.25rem;
             font-weight: 600;
             color: var(--text-dark); 
             text-align: center;
        }
        
        .header-actions .btn-submit {
             display: block;
             width: 100%;
             box-sizing: border-box;
             text-align: center;
             padding: 12px 20px;
             font-size: 1rem;
             font-weight: bold;
             background-color: var(--primary-color);
             color: white;
             border: none;
             border-radius: 6px;
             cursor: pointer;
             text-decoration: none;
             transition: background-color 0.2s;
        }
        .header-actions .btn-submit:hover {
            background-color: var(--text-dark);
        }

        /* Grid Papan Informasi */
        .info-board-grid {
            display: grid;
            grid-template-columns: 1fr; /* 1 kolom di HP */
            gap: 25px;
        }
        
        /* Tampilan Papan Informasi (seperti gambar) */
        .info-board-card {
            background-color: var(--wood-board);
            color: var(--board-text);
            border-radius: 15px;
            padding: 25px;
            border: 10px solid var(--wood-frame);
            box-shadow: 0 4px 12px rgba(45, 55, 72, 0.08), 0 5px 15px rgba(0,0,0,0.2) inset;
            text-align: center;
        }
        
        /* Style foto */
        .info-board-image {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto 15px auto;
            border: 4px solid var(--wood-frame);
            object-fit: cover;
            background-color: var(--wood-board);
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }
        
        /* [PERUBAHAN 4] Mengatur h3 & p */
        .info-board-card h3 {
            font-family: 'Oswald', 'Arial Black', sans-serif;
            margin: 0;
            font-size: 2.5rem; /* PLAT KAPAL - Ukuran HP */
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .info-board-card .kapten-nama {
            font-size: 1rem;
            color: var(--board-text-dim);
            margin: 5px 0 20px 0; /* Memberi jarak ke hr */
            font-weight: 500;
        }
        
        .info-board-card hr {
            border: 0;
            height: 2px;
            background-color: var(--wood-frame);
            opacity: 0.5;
            margin-bottom: 25px;
        }
        
        .info-board-body {
            display: grid;
            grid-template-columns: 1fr 1fr; /* 2 kolom stat di HP */
            gap: 25px;
            padding-top: 10px;
        }
        
        .info-stat .info-label {
            font-size: 0.9rem;
            color: var(--board-text-dim);
            text-transform: uppercase;
            font-weight: 500;
            display: block;
            margin-top: 5px;
        }
        
        .info-stat .info-value {
            font-family: 'Oswald', 'Arial Black', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            line-height: 1.2;
            margin: 0;
        }
        
        .info-stat .info-value.jumlah {
            color: var(--warning-color);
        }
        
        .info-stat .info-value.rupiah {
            color: var(--success-color);
        }

        /* Aturan untuk Desktop (Layar Lebar) */
        @media (min-width: 768px) {
            .dashboard-header {
                 flex-direction: row;
            }
            .header-user {
                 text-align: left;
            }
            .header-actions .btn-submit {
                 width: auto;
            }
            .info-board-grid {
                grid-template-columns: 1fr 1fr; /* 2 kolom di Desktop */
            }
            .info-board-card h3 {
                font-size: 3rem;
            }
            .info-board-body {
                grid-template-columns: 1fr 1fr;
            }
            .info-stat .info-value {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>
<div class="container">

    <header class="dashboard-header">
        <div class="header-user">
            Papan Informasi Kapal (Bulan Ini)
        </div>
        <div class="header-actions">
            <a href="index.php" class="btn-submit">
                Login Admin/User
            </a>
        </div>
    </header>

    <div class="info-board-grid">
        
        <?php $kapal_counter = 1; ?>
        <?php foreach ($papan_informasi as $data_kapal): 
            
            // Tentukan path gambar
            $image_path = get_image_path($data_kapal['plat_kapal']);
            // Tentukan placeholder awal (misal: huruf pertama dari plat)
            $placeholder_text = htmlspecialchars(strtoupper(substr($data_kapal['plat_kapal'], 0, 1) ?? 'K'));
        ?>
            
            <div class="info-board-card kapal-<?php echo $kapal_counter; ?>">
                
                <?php if ($image_path && file_exists($image_path)): ?>
                    <img src="<?php echo htmlspecialchars($image_path); ?>" 
                         alt="Foto Kapal <?php echo htmlspecialchars($data_kapal['plat_kapal']); ?>" 
                         class="info-board-image"
                         onerror="this.src='https://placehold.co/100x100/5a4a3a/FFFFFF?text=FOTO'">
                <?php else: ?>
                    <img src="http://localhost/parengge/image/kapal/<?php echo $placeholder_text; ?>" 
                         alt="Placeholder Kapal" 
                         class="info-board-image">
                <?php endif; ?>
                
                
                <h3>
                    <?php 
                    // Tampilkan Plat Kapal sebagai Judul Utama
                    echo htmlspecialchars($data_kapal['plat_kapal']);
                    ?>
                </h3>
                
                <p class="kapten-nama">
                    <?php 
                    // Tampilkan Nama Kapten sebagai Sub-judul
                    echo "Kapten: " . htmlspecialchars($data_kapal['nama_kapten']);
                    ?>
                </p>
                <hr>
                
                <div class="info-board-body">
                    <div class="info-stat">
                        <p class="info-value jumlah">
                            <?php echo $data_kapal['jumlah_lelang_bulanan']; ?>
                        </p>
                        <span class="info-label">ONGKIR BULAN INI</span>
                    </div>
                    <div class="info-stat">
                        <p class="info-value rupiah">
                            <?php echo 'Rp ' . number_format($data_kapal['pendapatan_kotor_bulanan'], 0, ',', '.'); ?>
                        </p>
                        <span class="info-label">PENDAPATAN KOTOR BULAN INI</span>
                    </div>
                </div>
            </div>
            
            <?php $kapal_counter++; ?>
        <?php endforeach; ?>
        
    </div>
    
</div>
</body>
</html>