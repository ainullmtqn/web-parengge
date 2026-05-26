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


// 3. AMBIL DATA REKAP YANG SUDAH DISIMPAN (UNTUK BIAYA PERMANEN)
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
                    lelang.*, 
                    pembeli.nama as nama_pembeli, 
                    kapal.nama_kapten,
                    kapal_ongkir.nama_kapal as nama_kapal_ongkir,
                    lelang.id_kapal, lelang.id_ongkir, 
                    rg.jumlah_gabus AS total_gabus_tercatat 
                 FROM lelang 
                 JOIN pembeli ON lelang.id_pembeli = pembeli.id_pembeli
                 JOIN kapal ON lelang.id_kapal = kapal.id_kapal
                 JOIN kapal_ongkir ON lelang.id_ongkir = kapal_ongkir.id_ongkir 
                 LEFT JOIN rekap_gabus rg ON lelang.tanggal = rg.tanggal 
                                         AND lelang.id_kapal = rg.id_kapal 
                                         AND lelang.id_ongkir = rg.id_ongkir
                 WHERE lelang.tanggal BETWEEN ? AND ?
                 GROUP BY lelang.id_lelang 
                 ORDER BY 
                    lelang.tanggal ASC,
                    kapal.nama_kapten ASC, 
                    kapal_ongkir.nama_kapal ASC";
                  
$stmt_lelang = $conn->prepare($query_lelang);
$stmt_lelang->bind_param("ss", $tanggal_mulai, $tanggal_selesai);
$stmt_lelang->execute();
$hasil_lelang = $stmt_lelang->get_result();

// 5. LOGIKA PENGELOMPOKAN DATA (GROUPING)
$grouped_data = []; 
$table_counter = 0; // Inisialisasi di sini agar JS bisa membacanya
while ($row = $hasil_lelang->fetch_assoc()) {
    $tanggal = $row['tanggal']; $kapten = $row['nama_kapten']; $ongkir = $row['nama_kapal_ongkir'];
    if (!isset($grouped_data[$tanggal])) $grouped_data[$tanggal] = [];
    if (!isset($grouped_data[$tanggal][$kapten])) $grouped_data[$tanggal][$kapten] = [];
    if (!isset($grouped_data[$tanggal][$kapten][$ongkir])) {
        $jumlah_gabus_grup = $row['total_gabus_tercatat'] ?? 0;
        $id_kapal_grup = $row['id_kapal']; $id_ongkir_grup = $row['id_ongkir'];
        $kunci_rekap = $tanggal . '|' . $kapten . '|' . $ongkir;
        $biaya_tambahan_tersimpan = 0; $biaya_gabus_tersimpan = 0;
        $rekap_id = 0; $is_archived = 0;
        if (isset($rekap_tersimpan[$kunci_rekap])) {
            $data_rekap = $rekap_tersimpan[$kunci_rekap];
            $biaya_tambahan_tersimpan = $data_rekap['biaya_tambahan'];
            $biaya_gabus_tersimpan = $data_rekap['biaya_gabus'];
            $rekap_id = $data_rekap['id_hasil_lelang']; $is_archived = $data_rekap['is_archived'];
        }
        $grouped_data[$tanggal][$kapten][$ongkir] = [
            'rows' => [], 'subtotal' => 0, 'jumlah_gabus' => $jumlah_gabus_grup,
            'id_kapal' => $id_kapal_grup, 'id_ongkir' => $id_ongkir_grup,
            'biaya_tambahan' => $biaya_tambahan_tersimpan, 'biaya_gabus' => $biaya_gabus_tersimpan,
            'rekap_id' => $rekap_id, 'is_archived' => $is_archived
        ];
    }
    $grouped_data[$tanggal][$kapten][$ongkir]['rows'][] = $row;
    $grouped_data[$tanggal][$kapten][$ongkir]['subtotal'] += $row['total'];
}

// 6. LOGIKA LINK DINAMIS UNTUK REKAP BULANAN
$link_rekap_bulanan = "laporan_bulanan.php";
if (isset($_SESSION['laporan_filters'])) {
    $filters = $_SESSION['laporan_filters'];
    $link_rekap_bulanan = "laporan_bulanan.php?" . http_build_query($filters);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Laporan</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.2"> 
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    </head>
<body>
<div class="container">
    <header class="dashboard-header">
        <div class="header-user">
            ADMIN: <?php echo htmlspecialchars($_SESSION['username']); ?>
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
        <div class="header-actions" style="display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end;">
            <a href="grafik_admin.php" class="btn-edit" style="background-color: var(--text-dark); padding: 12px 15px;">
                Grafik
            </a>
            <a href="<?php echo $link_rekap_bulanan; ?>" class="btn-edit" style="background-color: #3498db; padding: 12px 20px;">
                Rekap Bulanan
            </a>
            <a href="laporan_arsip.php" class="btn-edit" style="background-color: #f39c12; padding: 12px 20px;">
                Arsip
            </a>
            <a href="pengeluaran_admin.php" class="btn-edit" style="background-color: var(--danger-color); padding: 12px 20px;">
                Pengeluaran User
            </a>
            <a href="input.php" class="btn-submit" style="background-color: var(--success-color);">
                + Input Data Baru
            </a>
        </div>
    </header>

    <?php if (isset($_GET['status'])): /* Notifikasi */ ?>
        <?php if ($_GET['status'] == 'sukses_simpan'): ?>
            <div class="card" style="background-color: #d4edda; color: #155724; border-color: #c3e6cb; padding: 15px; margin-bottom: 20px;">Rekap berhasil disimpan!</div>
        <?php elseif ($_GET['status'] == 'gagal_simpan'): ?>
            <div class="card" style="background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; padding: 15px; margin-bottom: 20px;">Gagal menyimpan: <?php echo htmlspecialchars($_GET['error'] ?? 'Unknown error'); ?></div>
        <?php elseif ($_GET['status'] == 'baris_sukses'): ?>
            <div class="card" style="background-color: #d4edda; color: #155724; border-color: #c3e6cb; padding: 15px; margin-bottom: 20px;">Baris baru berhasil ditambahkan!</div>
        <?php endif; ?>
    <?php endif; ?>
    
    <?php if (empty($grouped_data)): ?>
        <div class="card"><p style="text-align: center; color: #888;">Tidak ada data lelang pada rentang tanggal ini.</p></div>
    <?php else: ?>
        <?php 
        $grand_total = 0;
        ?>
        <?php foreach ($grouped_data as $tanggal_grup => $kapten_groups): ?>
            <?php foreach ($kapten_groups as $kapten_nama => $ongkir_groups): ?>
                <?php foreach ($ongkir_groups as $ongkir_nama => $data): ?>
                    <?php 
                    $table_counter++;
                    $total_bersih_grup = $data['subtotal'] - $data['biaya_tambahan'] - $data['biaya_gabus'];
                    if ($data['is_archived'] == 0) {
                        $grand_total += $total_bersih_grup;
                    }
                    $style_arsip = $data['is_archived'] == 1 ? 'display: none;' : '';
                    
                    // [PERBAIKAN KRITIS 1] ID Card harus menggunakan ID REKAP
                    $card_id = "card-rekap-{$data['rekap_id']}";
                    $filename_png = "laporan_" . $tanggal_grup . "_" . preg_replace("/[^a-zA-Z0-9]+/", "", $kapten_nama) . ".png";
                    ?>
                    
                    <form class="card" id="<?php echo $card_id; ?>" style="<?php echo $style_arsip; ?>" action="includes/simpan_rekap.php" method="POST">
                        <div class="card-header">
                            <div class="header-info">
                                <h2 style="color: var(--primary-color);">Kapten: <?php echo htmlspecialchars($kapten_nama); ?></h2>
                                <p>
                                    Kapal Ongkir: <?php echo htmlspecialchars($ongkir_nama); ?> | Total Gabus: <?php echo $data['jumlah_gabus']; ?>2460000
                                </p>
                            </div>
                            <div class="header-date" style="text-align: right;">
                                <span><?php echo date("d F Y", strtotime($tanggal_grup)); ?></span>
                                <br>
                                <a href="includes/admin_tambah_baris.php?tanggal=<?php echo $tanggal_grup; ?>&id_kapal=<?php echo $data['id_kapal']; ?>&id_ongkir=<?php echo $data['id_ongkir']; ?>" 
                                   class="btn-edit" style="background-color: var(--success-color); margin-top: 10px;">
                                    + Tambah Baris
                                </a>
                                <?php if ($data['rekap_id'] > 0): ?>
                                
                                <button type="button" 
                                   class="btn-edit" 
                                   style="background-color: var(--primary-color); margin-top: 5px;"
                                   onclick="downloadCardAsPNG('<?php echo $card_id; ?>', '<?php echo $filename_png; ?>', this)">
                                    Download PNG
                                </button>
                                
                                <button type="button" 
                                        class="btn-edit" 
                                        style="background-color: #f39c12; margin-top: 5px;" 
                                        onclick="archiveRekap(this, <?php echo $data['rekap_id']; ?>, <?php echo $total_bersih_grup; ?>)">
                                    Arsipkan
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <hr style="border: 0; height: 1px; background: #e0e0e0; margin: 0 0 20px 0;">
                        <input type="hidden" name="tanggal" value="<?php echo htmlspecialchars($tanggal_grup); ?>">
                        <input type="hidden" name="nama_kapten" value="<?php echo htmlspecialchars($kapten_nama); ?>">
                        <input type="hidden" name="nama_kapal_ongkir" value="<?php echo htmlspecialchars($ongkir_nama); ?>">
                        <input type="hidden" name="total_bersih" id="hidden_bersih-<?php echo $table_counter; ?>" value="<?php echo $data['subtotal']; ?>">
                        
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
                                            <a href="edit_lelang.php?id=<?php echo $row['id_lelang']; ?>&return_to=admin" class="btn-edit">Edit</a>
                                        </td>
                                        <td class="col-aksi-lunas">
                                            <input type="checkbox" class="lunas-checkbox" data-id="<?php echo $row['id_lelang']; ?>" onclick="updateLunas(this)" <?php echo ($row['status_lunas'] == 1) ? 'checked' : ''; ?>>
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
                                    <td style="text-align:right;" 
                                        id="subtotal-<?php echo $table_counter; ?>" 
                                        data-value="<?php echo $data['subtotal']; ?>">
                                        Rp <?php echo number_format($data['subtotal']); ?>
                                    </td>
                                </tr>
                                <tr class="biaya-row">
                                    <td></td>
                                    <td></td>
                                    <td colspan="3" class="biaya-label">Biaya Ongkir & Lelong:</td>
                                    <td class="biaya-input-cell"> 
                                        <span>Rp</span>
                                        <input type="hidden" 
                                               name="biaya_tambahan"
                                               id="biaya-hidden-<?php echo $table_counter; ?>" 
                                               value="<?php echo $data['biaya_tambahan']; ?>">
                                        <input type="text" 
                                               id="biaya-visible-<?php echo $table_counter; ?>" 
                                               class="biaya-input"
                                               oninput="formatInput(this, 'biaya-hidden-<?php echo $table_counter; ?>', <?php echo $table_counter; ?>)"
                                               placeholder="0">
                                    </td>
                                </tr>
                                <tr class="biaya-row" style="font-weight: bold; border-top: 1px dashed #ccc;">
                                    <td></td>
                                    <td></td>
                                    <td colspan="3" class="biaya-label">Subtotal:</td>
                                    <td style="text-align:right;" id="subtotal_setelah_biaya-<?php echo $table_counter; ?>">
                                        Rp <?php echo number_format($data['subtotal']); ?>
                                    </td>
                                </tr>
                                <tr class="biaya-row">
                                    <td></td>
                                    <td></td>
                                    <td colspan="3" class="biaya-label">Biaya Gabus:</td>
                                    <td class="biaya-input-cell">
                                        <span>Rp</span>
                                        <input type="hidden" 
                                               name="biaya_gabus"
                                               id="biaya_gabus-hidden-<?php echo $table_counter; ?>" 
                                               value="<?php echo $data['biaya_gabus']; ?>">
                                        <input type="text" 
                                               id="biaya_gabus-visible-<?php echo $table_counter; ?>" 
                                               class="biaya-input"
                                               oninput="formatInput(this, 'biaya_gabus-hidden-<?php echo $table_counter; ?>', <?php echo $table_counter; ?>)" 
                                               placeholder="0">
                                    </td>
                                </tr>
                                <tr class="netto-row">
                                    <td></td>
                                    <td></td>
                                    <td colspan="3" class="netto-label">Total Bersih:</td>
                                    <td style="text-align:right;" id="netto_akhir-<?php echo $table_counter; ?>">
                                        Rp <?php echo number_format($data['subtotal']); ?>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                        
                        <div style="text-align: right; padding-top: 20px; border-top: 1px solid #eee; margin-top: 20px;">
                            <button type="submit" class="btn-submit" style="background-color: var(--primary-color);">
                                Simpan Rekap Ini
                            </button>
                        </div>
                    </form>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="card" style="background-color: var(--text-dark); color: var(--bg-white);">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2 style="color: var(--bg-white); margin: 0;">Grand Total (Total Bersih)</h2>
                <span style="font-size: 1.8rem; font-weight: bold;" id="grand-total-display">
                    Rp <?php echo number_format($grand_total); ?>
                </span>
            </div>
        </div>
    <?php endif; ?>
    
    <a href="logout.php" class="logout-link">Logout</a>
</div>

<script>
    var jsGrandTotal = <?php echo $grand_total; ?>;

    // --- FUNGSI BARU UNTUK DOWNLOAD PNG ---
    function downloadCardAsPNG(cardId, filename, button) {
        var elementToCapture = document.getElementById(cardId);
        
        // Simpan teks asli & nonaktifkan tombol
        var originalButtonText = button.innerHTML;
        button.innerHTML = 'Memproses...';
        button.disabled = true;

        // [PERBAIKAN KRITIS 1] Tambahkan pengecekan null
        if (!elementToCapture) {
             console.error('Element to capture not found:', cardId);
             button.innerHTML = originalButtonText;
             button.disabled = false;
             return; 
        }

        html2canvas(elementToCapture, {
            useCORS: true, // Untuk jaga-jaga jika ada gambar eksternal
            scale: 2 // Meningkatkan resolusi gambar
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
            button.innerHTML = originalButtonText;
            button.disabled = false;
        }).catch(function(error) {
            console.error('Oops, sesuatu salah!', error);
            alert('Gagal membuat gambar. Cek console log.');
            button.innerHTML = originalButtonText;
            button.disabled = false;
        });
    }
    // --- AKHIR FUNGSI BARU ---


    function formatRupiah(angka) {
        var number_string = String(angka).replace(/[^0-9]/g, '');
        if (number_string === '' || number_string === '0') return '0';
        var sisa = number_string.length % 3;
        var rupiah = number_string.substr(0, sisa);
        var ribuan = number_string.substr(sisa).match(/\d{3}/g);
        if (ribuan) {
            var separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        return 'Rp ' + rupiah;
    }
    
    function formatInput(visibleInput, hiddenInputId, counterIndex) {
        var nilaiMentah = visibleInput.value.replace(/[^0-9]/g, ''); 
        var hiddenInput = document.getElementById(hiddenInputId);
        if(hiddenInput) {
            hiddenInput.value = nilaiMentah === '' ? '0' : nilaiMentah; 
        }
        
        var number_string = nilaiMentah;
        var sisa = number_string.length % 3;
        var rupiah = number_string.substr(0, sisa);
        var ribuan = number_string.substr(sisa).match(/\d{3}/g);
        if (ribuan) {
            var separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }
        visibleInput.value = (rupiah === '') ? '0' : rupiah;

        if(typeof counterIndex !== 'undefined') {
            setTimeout(function() {
                hitungNetto(counterIndex);
            }, 0);
        }
    }

    function hitungNetto(index) {
        var subtotalEl = document.getElementById('subtotal-' + index);
        if (!subtotalEl) return; 
        var subtotal = parseFloat(subtotalEl.dataset.value) || 0;
        
        var biayaEl = document.getElementById('biaya-hidden-' + index); 
        var biaya = biayaEl ? parseFloat(biayaEl.value) : 0; 
        
        var subtotal_baru = subtotal - biaya;
        var subtotalBaruEl = document.getElementById('subtotal_setelah_biaya-' + index);
        if (subtotalBaruEl) subtotalBaruEl.textContent = 'Rp ' + subtotal_baru.toLocaleString('id-ID');
        
        var biayaGabusEl = document.getElementById('biaya_gabus-hidden-' + index); 
        var biaya_gabus = biayaGabusEl ? parseFloat(biayaGabusEl.value) : 0;
        
        var netto_akhir = subtotal_baru - biaya_gabus;
        
        var nettoAkhirEl = document.getElementById('netto_akhir-' + index);
        if(nettoAkhirEl) nettoAkhirEl.textContent = 'Rp ' + netto_akhir.toLocaleString('id-ID');
        
        var hiddenBersihEl = document.getElementById('hidden_bersih-' + index);
        if(hiddenBersihEl) hiddenBersihEl.value = netto_akhir;
    }
    
    function updateLunas(checkbox) {
        var id_lelang = checkbox.dataset.id;
        var is_lunas = checkbox.checked;
        var row = document.getElementById('row-lelang-' + id_lelang);
        fetch('includes/update_lunas.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json','Accept': 'application/json'},
            body: JSON.stringify({id_lelang: id_lelang,lunas: is_lunas})
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                if (is_lunas) {row.classList.add('row-lunas');} 
                else {row.classList.remove('row-lunas');}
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
    
    function archiveRekap(button, rekap_id, totalBersihGrup) {
        if (!confirm('Anda yakin ingin mengarsipkan rekap ini? Rekap ini akan disembunyikan.')) {
            return;
        }
        button.disabled = true;
        button.innerHTML = 'Mengarsipkan...';
        fetch('includes/archive_rekap.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ id_hasil_lelang: rekap_id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                
                // [PERBAIKAN KRITIS] Pengecekan null ditambahkan
                const cardElement = document.getElementById('card-rekap-' + rekap_id);
                if (cardElement) {
                    cardElement.style.display = 'none'; // Sembunyikan elemen
                }
                
                jsGrandTotal = jsGrandTotal - totalBersihGrup;
                document.getElementById('grand-total-display').textContent = 'Rp ' + jsGrandTotal.toLocaleString('id-ID');
            } else {
                alert('Gagal mengarsipkan: ' + data.message);
                button.disabled = false;
                button.innerHTML = 'Arsipkan';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan. Periksa koneksi Anda.');
            button.disabled = false;
            button.innerHTML = 'Arsipkan';
        });
    }
    
    // --- FUNGSI DOMContentLoaded (DIKOREKSI) ---
    document.addEventListener("DOMContentLoaded", function() {
        
        // --- Bagian 1: Inisialisasi Hitung Netto (Dibuat lebih aman) ---
        var allTables = <?php echo $table_counter; ?>;
        for (var i = 1; i <= allTables; i++) {
            
            var hiddenBiaya = document.getElementById('biaya-hidden-' + i);
            var visibleBiaya = document.getElementById('biaya-visible-' + i);
            
            if(visibleBiaya && hiddenBiaya) { 
                var nilaiBiaya = parseFloat(hiddenBiaya.value).toFixed(0); 
                visibleBiaya.value = formatRupiah(nilaiBiaya).replace('Rp ', '');
                hiddenBiaya.value = nilaiBiaya; 

                var hiddenGabus = document.getElementById('biaya_gabus-hidden-' + i);
                var visibleGabus = document.getElementById('biaya_gabus-visible-' + i);

                if (visibleGabus && hiddenGabus) {
                    var nilaiGabus = parseFloat(hiddenGabus.value).toFixed(0);
                    visibleGabus.value = formatRupiah(nilaiGabus).replace('Rp ', '');
                    hiddenGabus.value = nilaiGabus;
                }

                if(document.getElementById('subtotal-' + i)) {
                     hitungNetto(i);
                }
            }
        }
        
    }); // --- AKHIR DARI DOMContentLoaded ---
</script>

</body>
</html>