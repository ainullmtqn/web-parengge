<?php
session_start();
include 'includes/koneksi.php'; // Asumsi $conn ada di sini

// 1. PROTEKSI HALAMAN (ADMIN ONLY)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: index.php');
    exit();
}

// 2. LOGIKA FILTER (MENGGUNAKAN SESSION)
if (isset($_GET['mulai'])) {
    $_SESSION['laporan_filters'] = [
        'mulai' => $_GET['mulai'],
        'selesai' => $_GET['selesai'],
        'id_kapal' => $_GET['id_kapal']
    ];
}
$tanggal_mulai = $_GET['mulai'] ?? $_SESSION['laporan_filters']['mulai'] ?? date('Y-m-01');
$tanggal_selesai = $_GET['selesai'] ?? $_SESSION['laporan_filters']['selesai'] ?? date('Y-m-d');
$id_kapal_terpilih = (int)($_GET['id_kapal'] ?? $_SESSION['laporan_filters']['id_kapal'] ?? 0);
$_SESSION['laporan_filters'] = [
    'mulai' => $tanggal_mulai,
    'selesai' => $tanggal_selesai,
    'id_kapal' => $id_kapal_terpilih
];

// 3. Ambil daftar kapten untuk dropdown
$kapal_list = $conn->query("SELECT id_kapal, nama_kapten FROM kapal ORDER BY nama_kapten ASC");

// 4. Inisialisasi variabel
$data_detail = [];
$jumlah_kotor = 0;
$biaya_op_tersimpan = 0;
$biaya_cap_tersimpan = 0;
$nama_kapten_terpilih = "";
$rekap_sudah_disimpan = false; 

// 5. JIKA KAPAL SUDAH DIPILIH, AMBIL DATANYA
if ($id_kapal_terpilih > 0) {
    
    // Query 2 (Dijalankan dulu): Cek apakah rekap SUDAH ADA
    $id_rekap_tersimpan = 0;
    $sql_rekap = "SELECT id_rekap_bulanan, total_rekap_bulanan, biaya_oprasional, biaya_captain 
                  FROM rekap_bulanan
                  WHERE tanggal_mulai = ? AND tanggal_selesai = ? AND id_kapal = ?";
    $stmt_rekap = $conn->prepare($sql_rekap);
    $stmt_rekap->bind_param("ssi", $tanggal_mulai, $tanggal_selesai, $id_kapal_terpilih);
    $stmt_rekap->execute();
    $hasil_rekap = $stmt_rekap->get_result();
    
    if ($hasil_rekap->num_rows > 0) {
        $rekap_sudah_disimpan = true;
        $row_rekap = $hasil_rekap->fetch_assoc();
        $id_rekap_tersimpan = $row_rekap['id_rekap_bulanan'];
        // Ambil data finansial yang TERSIMPAN
        $jumlah_kotor = (float)$row_rekap['total_rekap_bulanan']; 
        $biaya_op_tersimpan = (float)$row_rekap['biaya_oprasional']; 
        $biaya_cap_tersimpan = (float)$row_rekap['biaya_captain'];
        
        $sql_detail = "SELECT tanggal, nama_kapal_ongkir, total_bersih 
                       FROM hasil_lelang 
                       WHERE id_rekap_bulanan = ? 
                       ORDER BY tanggal ASC";
        $stmt_detail = $conn->prepare($sql_detail);
        $stmt_detail->bind_param("i", $id_rekap_tersimpan);

    } else {
        $rekap_sudah_disimpan = false;
        
        $sql_detail = "SELECT 
                            h.tanggal, 
                            h.nama_kapal_ongkir,
                            h.total_bersih
                       FROM hasil_lelang h
                       JOIN kapal k ON h.nama_kapten = k.nama_kapten
                       WHERE 
                           h.tanggal BETWEEN ? AND ?
                           AND k.id_kapal = ?
                           AND h.id_rekap_bulanan IS NULL 
                       ORDER BY h.tanggal ASC";
        $stmt_detail = $conn->prepare($sql_detail);
        $stmt_detail->bind_param("ssi", $tanggal_mulai, $tanggal_selesai, $id_kapal_terpilih);
    }
    
    $stmt_detail->execute();
    $hasil_detail = $stmt_detail->get_result();
    
    $jumlah_kotor_terhitung = 0;
    while ($row = $hasil_detail->fetch_assoc()) {
        $data_detail[] = $row;
        // Hanya hitung jika report belum tersimpan
        if (!$rekap_sudah_disimpan) {
            $jumlah_kotor += $row['total_bersih'];
        }
    }
    
    $stmt_detail->close();
    $stmt_rekap->close();
    
    $nama_kapten_terpilih = $conn->query("SELECT nama_kapten FROM kapal WHERE id_kapal = $id_kapal_terpilih")->fetch_assoc()['nama_kapten'];
    
    $periode_string = "Periode: " . date('M Y', strtotime($tanggal_selesai));
    
    // Buat nama file PNG
    $filename_png = "laporan_bulanan_" . preg_replace("/[^a-zA-Z0-9]+/", "", $nama_kapten_terpilih) . ".png";
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekap Bulanan</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.2"> 
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/litepicker/dist/css/litepicker.css"/>
    <script src="https://cdn.jsdelivr.net/npm/litepicker/dist/litepicker.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>


    <style>
        /* --- Style Filter Header Baru (Flexbox) --- */
        .header-filter {
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex-grow: 1;
            margin: 0 20px;
        }
        .filter-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .header-filter label {
            width: 150px;
            text-align: right;
            font-weight: 500;
            color: var(--text-dark);
            margin-right: 0;
        }
        .header-filter input[type="text"] {
            flex-grow: 0;
            width: 220px;
            padding: 8px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            box-sizing: border-box;
            background-color: var(--bg-white);
        }
        
        .header-filter select {
            flex-grow: 0;
            width: 220px;
            padding: 8px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            box-sizing: border-box;
            background-color: var(--bg-white);
        }
        .header-filter button[type="submit"] {
            padding: 8px 15px;
            font-size: 0.9rem;
            font-weight: bold;
            background-color: #f0f0f0;
            border: 1px solid var(--border-color);
            color: var(--text-dark);
            cursor: pointer;
        }
        .header-filter button[type="submit"]:hover {
            background-color: #e0e0e0;
        }
        #datepicker {
            text-align: center; cursor: pointer;
        }

        /* --- Style Halaman Lainnya (Tetap Sama) --- */
        .final-profit { color: var(--success-color); font-weight: bold; font-size: 1.1rem; }
        .summary-container { width: 100%; max-width: 450px; margin-top: 20px; margin-left: auto; margin-right: 0; display: flex; flex-direction: column; gap: 15px; }
        .summary-row { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; }
        .summary-label { font-weight: bold; color: var(--text-light); font-size: 1.1rem; }
        .summary-value { font-weight: bold; font-size: 1.1rem; text-align: right; display: flex; align-items: center; justify-content: flex-end; }
        .summary-total-row { border-top: 2px solid var(--text-dark); border-bottom: none; padding-top: 15px; }
        .summary-split-row { border-top: 2px solid var(--text-dark); border-bottom: none; padding-top: 15px; }
        .summary-total { color: var(--success-color); font-size: 1.2rem !important; }
        .summary-split { color: var(--success-color); font-size: 1.2rem !important; }
        .summary-button-row { border-bottom: none; }
        .summary-button-row .btn-submit { width: 100%; }
        .biaya-input-cell { display: flex; justify-content: flex-end; align-items: center; padding-right: 5px; }
        .biaya-input-cell span { color: var(--danger-color); font-weight: bold; font-size: 1rem; margin-right: 5px; }
        input.biaya-input { width: 160px; font-weight: bold; font-size: 1.2rem; color: var(--danger-color); text-align: right; border: none; background-color: transparent; border-bottom: 2px dashed var(--border-color); padding: 10px 5px; transition: all 0.2s ease; -moz-appearance: textfield; }
        input.biaya-input::-webkit-outer-spin-button, input.biaya-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        input.biaya-input:focus { outline: none; border-bottom: 2px solid var(--danger-color); background-color: #f8f9fa; }
    </style>
    </head>
<body>
<div class="container">
    <header class="dashboard-header">
        <div class="header-user">
            Rekap Bulanan
        </div>
        
        <form class="header-filter" method="GET" action="">
            <input type="hidden" name="mulai" id="filter_mulai" value="<?php echo htmlspecialchars($tanggal_mulai); ?>">
            <input type="hidden" name="selesai" id="filter_selesai" value="<?php echo htmlspecialchars($tanggal_selesai); ?>">

            <div class="filter-row">
                <label for="datepicker">Pilih Tanggal:</label>
                <input type="text" id="datepicker">
            </div>
            
            <div class="filter-row">
                <label for="id_kapal">Pilih Kapten:</label>
                <select name="id_kapal" id="id_kapal" required>
                    <option value="">-- Pilih Kapten --</option>
                    <?php mysqli_data_seek($kapal_list, 0); ?>
                    <?php while($kapal = $kapal_list->fetch_assoc()): ?>
                        <option value="<?php echo $kapal['id_kapal']; ?>" <?php echo ($id_kapal_terpilih == $kapal['id_kapal']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($kapal['nama_kapten']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit">Filter</button>
            </div>
        </form>
        <div class="header-actions">
            <a href="admin_dashboard.php" class="btn-submit" style="background-color: var(--primary-color);">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </header>

    <?php if (isset($_GET['status']) && $_GET['status'] == 'sukses'): ?>
        <div class="card" style="background-color: #d4edda; color: #155724;">Rekap bulanan berhasil disimpan/diperbarui!</div>
    <?php endif; ?>

    <?php if ($id_kapal_terpilih > 0): ?>
        
        <div class="card" id="laporan-card">
            <div class="card-header" style="border: none;">
                <h2>Kapten: <?php echo htmlspecialchars($nama_kapten_terpilih); ?></h2>
                
                <div style="text-align: right;">
                    <h3 style="color: var(--text-light); margin-bottom: 10px;">
                        <?php echo $periode_string; ?>
                    </h3>
                    <button type="button" 
                       class="btn-edit" 
                       style="background-color: var(--primary-color);"
                       onclick="downloadCardAsPNG('laporan-card', '<?php echo $filename_png; ?>', this)">
                        Download PNG
                    </button>
                </div>
                
            </div>
            
            <hr style="border: 0; height: 1px; background: #e0e0e0; margin-top: 0;">

            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kapal Ongkir</th>
                            <th style="text-align:right;">Hasil Bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data_detail)): ?>
                            <tr><td colspan="3" style="text-align: center;">Tidak ada data yang tersedia untuk direkap.</td></tr>
                        <?php else: ?>
                            <?php foreach ($data_detail as $data): ?>
                                <tr>
                                    <td><?php echo date("d M Y", strtotime($data['tanggal'])); ?></td>
                                    <td><?php echo htmlspecialchars($data['nama_kapal_ongkir']); ?></td>
                                    <td style="text-align:right;">Rp <?php echo number_format($data['total_bersih'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <hr style="border-top: 2px solid var(--primary-color); margin-top: 20px;">
            
            <form action="includes/simpan_rekap_bulanan.php" method="POST" style="display: flex; justify-content: flex-end;">
                <input type="hidden" name="id_kapal" value="<?php echo $id_kapal_terpilih; ?>">
                <input type="hidden" name="tanggal_mulai" value="<?php echo htmlspecialchars($tanggal_mulai); ?>">
                <input type="hidden" name="tanggal_selesai" value="<?php echo htmlspecialchars($tanggal_selesai); ?>">
                <input type="hidden" id="jumlah-kotor-hidden" name="total_rekap_bulanan" value="<?php echo $jumlah_kotor; ?>">
                <input type="hidden" name="biaya_captain" id="biaya-captain-hidden" value="<?php echo (float)$biaya_cap_tersimpan; ?>">
                <input type="hidden" name="grand_total" id="laba-final-hidden" value="">

                <div class="summary-container">
                    <div class="summary-row">
                        <span class="summary-label">
                            Jumlah Kotor (<?php echo count($data_detail); ?>x)
                        </span>
                        <span class="summary-value" id="jumlah-kotor-display">Rp <?php echo number_format($jumlah_kotor, 0, ',', '.'); ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Biaya Operasional</span>
                        <span class="summary-value biaya-input-cell"> 
                            <span>Rp</span>
                            <input type="hidden" 
                                   id="biaya-op-hidden" 
                                   name="biaya_oprasional"
                                   value="<?php echo (float)$biaya_op_tersimpan; ?>">
                            <input type="text" 
                                   id="biaya-op-visible" 
                                   class="biaya-input"
                                   oninput="formatInput(this, 'biaya-op-hidden')"
                                   placeholder="0"
                                   >
                        </span>
                    </div>
                    
                    <div class="summary-row summary-split-row">
                        <span class="summary-label">Laba Siap Bagi</span>
                        <span class="summary-value" id="laba-siap-bagi-display" style="font-size: 1.1rem; font-weight: bold;">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Pendapatan Captain (50%)</span>
                        <span class="summary-value summary-split" id="captain-share-display">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Pendapatan Admin (50%)</span>
                        <span class="summary-value summary-split" id="admin-share-display">Rp 0</span>
                    </div>
                    
                    <div class="summary-row summary-button-row">
                        <span class="summary-label"></span>
                        <span class="summary-value">
                            <button type="submit" class="btn-submit" style="background-color: var(--success-color);">
                                Simpan / Update Biaya
                            </button>
                        </span>
                    </div>
                    
                </div>
            </form>
            
        </div>
    <?php else: ?>
        <div class="card">
            <p style="text-align: center; font-size: 1.1rem; color: var(--text-light);">Silakan pilih rentang tanggal dan kapten untuk melihat laporan.</p>
        </div>
    <?php endif; ?>
    
    <a href="logout.php" class="logout-link">Logout</a>
</div>

<script>
    // --- Fungsi Download PNG ---
    function downloadCardAsPNG(cardId, filename, button) {
        var elementToCapture = document.getElementById(cardId);
        
        var originalButtonText = button.innerHTML;
        button.innerHTML = 'Memproses...';
        button.disabled = true;

        var footerButton = elementToCapture.querySelector('.summary-button-row');
        if (footerButton) footerButton.style.display = 'none';

        html2canvas(elementToCapture, {
            useCORS: true, 
            scale: 2
        }).then(function(canvas) {
            var link = document.createElement('a');
            link.href = canvas.toDataURL('image/png');
            link.download = filename;
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            if (footerButton) footerButton.style.display = 'flex'; 
            button.innerHTML = originalButtonText;
            button.disabled = false;
        }).catch(function(error) {
            console.error('Oops, ada yang salah!', error);
            alert('Gagal membuat gambar. Cek console log.');
            if (footerButton) footerButton.style.display = 'flex';
            button.innerHTML = originalButtonText;
            button.disabled = false;
        });
    }

    // --- Fungsi formatRupiah untuk menangani angka NEGATIF ---
    function formatRupiah(angka) {
        var number_string = String(angka).replace(/[^0-9-]/g, ''); // Izinkan tanda minus
        var prefix = '';
        
        if (number_string.startsWith('-')) {
            prefix = '-Rp ';
            number_string = number_string.substring(1); // Hapus tanda minus untuk pemformatan
        } else {
            prefix = 'Rp ';
        }

        if (number_string === '' || number_string === '0') return 'Rp 0';
        
        var sisa = number_string.length % 3;
        var rupiah = number_string.substr(0, sisa);
        var ribuan = number_string.substr(sisa).match(/\d{3}/g);
        if (ribuan) {
            var separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        return prefix + rupiah;
    }
    
    function formatInput(visibleInput, hiddenInputId) {
        var nilaiMentah = visibleInput.value.replace(/[^0-9]/g, ''); 
        var hiddenInput = document.getElementById(hiddenInputId);
        hiddenInput.value = nilaiMentah === '' ? '0' : nilaiMentah; 
        
        var number_string = nilaiMentah;
        var sisa = number_string.length % 3;
        var rupiah = number_string.substr(0, sisa);
        var ribuan = number_string.substr(sisa).match(/\d{3}/g);
        if (ribuan) {
            var separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        visibleInput.value = (rupiah === '') ? '0' : rupiah;

        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        if (document.getElementById('jumlah-kotor-hidden')) {
            const jumlahKotor = parseFloat(document.getElementById('jumlah-kotor-hidden').value) || 0;
            const biayaOp = parseFloat(document.getElementById('biaya-op-hidden').value) || 0;
            
            const labaSiapBagi = jumlahKotor - biayaOp;
            const captainShare = labaSiapBagi / 2;
            const adminShare = labaSiapBagi / 2;

            document.getElementById('laba-siap-bagi-display').textContent = formatRupiah(labaSiapBagi);
            document.getElementById('captain-share-display').textContent = formatRupiah(captainShare);
            document.getElementById('admin-share-display').textContent = formatRupiah(adminShare);
            
            document.getElementById('biaya-captain-hidden').value = captainShare;
            document.getElementById('laba-final-hidden').value = adminShare; 
        }
    }
    
    document.addEventListener("DOMContentLoaded", function() {
        var hiddenOp = document.getElementById('biaya-op-hidden');
        var visibleOp = document.getElementById('biaya-op-visible');
        
        var hiddenCap = document.getElementById('biaya-captain-hidden');
        
        if(visibleOp) {
            var nilaiOp = parseFloat(hiddenOp.value).toFixed(0);
            
            visibleOp.value = formatRupiah(nilaiOp).replace('Rp ', '');
            hiddenOp.value = nilaiOp;
            
            var nilaiCap = parseFloat(hiddenCap.value).toFixed(0);
            hiddenCap.value = nilaiCap;

            calculateGrandTotal();
        }
        
        var picker = new Litepicker({
            element: document.getElementById('datepicker'),
            singleMode: false,
            allowRepick: true,
            format: 'DD MMM YYYY',
            delimiter: ' - ',
            startDate: new Date('<?php echo $tanggal_mulai; ?>'), 
            endDate: new Date('<?php echo $tanggal_selesai; ?>'),
            
            onSelect: function(date1, date2) {
                var tglMulai = date1.format('YYYY-MM-DD');
                var tglSelesai = date2.format('YYYY-MM-DD');
                
                document.getElementById('filter_mulai').value = tglMulai;
                document.getElementById('filter_selesai').value = tglSelesai;
            }
        });
    });
</script>

</body>
</html>