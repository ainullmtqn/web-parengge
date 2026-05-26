<?php
session_start();
include 'includes/koneksi.php'; // Asumsi $conn ada di sini

// Proteksi Halaman (Izinkan 'admin' ATAU 'user')
if (!isset($_SESSION['role']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'user')) {
    header('Location: index.php');
    exit();
}

$id_user_login = $_SESSION['id_user'] ?? 0; 
$kapal_list = mysqli_query($conn, "SELECT id_kapal, nama_kapten FROM kapal");
$ongkir_list = mysqli_query($conn, "SELECT nama_kapal FROM kapal_ongkir");
$pembeli_list = mysqli_query($conn, "SELECT nama FROM pembeli");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Data Lelang</title>
    <link rel="stylesheet" href="css/dashboard_style.css?v=7.2">
</head>
<body>
<div class="container">

    <header class="dashboard-header">
        <div class="header-user">
            <?php echo htmlspecialchars($_SESSION['username']); ?>
        </div>
        <div>
            <a href="user_dashboard.php" class="btn-edit" style="padding: 10px 15px;">&larr; Back to Dashboard</a>
        </div>
    </header>

    <form action="includes/proses_simpan.php" method="POST" enctype="multipart/form-data">
    
        <div class="card">
            <div class="card-header">
                <h2>Informasi Pengiriman (Input Data Baru)</h2>
                <p>Silakan masukkan data transaksi baru di bawah ini.</p>
            </div>
            <div class="form-meta-grid">
                
                <div class="form-group">
                    <label for="tanggal">Tanggal Entri</label>
                    <input type="date" id="tanggal" name="tanggal" value="<?php echo date("Y-m-d"); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="id_kapal">Nama Kapten (Kapal)</label>
                    <select id="id_kapal" name="id_kapal" required>
                        <option value="">-- Pilih Kapal --</option>
                        <?php while($k = $kapal_list->fetch_assoc()): ?>
                            <option value="<?php echo $k['id_kapal']; ?>"><?php echo htmlspecialchars($k['nama_kapten']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="kapal_ongkir">Kapal Ongkir</label>
                    <input list="list_ongkir" id="kapal_ongkir" name="kapal_ongkir" placeholder="Ketik baru atau pilih..." required>
                </div>

                <div class="form-group">
                    <label for="jumlah_gabus_total">(Info) Jumlah Gabus Total</label>
                    <input type="number" id="jumlah_gabus_total" name="jumlah_gabus_total" placeholder="cth: 150">
                </div>

                <div class="form-group">
                    <label for="foto_bukti">Upload Foto Bukti (Nota)</label>
                    <input type="file" id="foto_bukti" name="foto_bukti" accept="image/*" style="padding: 10px; border: 1px solid var(--border-color); border-radius: 6px;">
                </div>
                 </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Entri Data Lelang</h2>
            </div>
            <div class="table-wrapper">
                <table class="data-table" id="input-table">
                       <thead>
                            <tr>
                                <th class="col-aksi"><a href="#" class="btn-add" onclick="tambahBaris(event)">+</a></th>
                                <th>Pembeli</th>
                                <th>Harga Jual</th>
                                <th>Gabus</th>
                                <th>Jumlah</th>
                            </tr>
                       </thead>
                       <tbody id="lelang-body">
                           </tbody>
                       <tfoot>
                            <tr>
                                <td colspan="4" style="text-align:right;">Total</td>
                                <td id="total-keseluruhan" style="text-align:right;">Rp 0</td>
                            </tr>
                       </tfoot>
                </table>
            </div>
        </div>

        <div class="submit-container">
            <button type="submit" class="btn-submit">Simpan Semua Data</button>
        </div>
    </form>
    
    <a href="logout.php" class="logout-link">Logout</a>
</div>

<datalist id="list_ongkir">
    <?php mysqli_data_seek($ongkir_list, 0); ?>
    <?php while($o = $ongkir_list->fetch_assoc()): ?>
        <option value="<?php echo htmlspecialchars($o['nama_kapal']); ?>">
    <?php endwhile; ?>
</datalist>
<datalist id="list_pembeli">
    <?php mysqli_data_seek($pembeli_list, 0); ?>
    <?php while($p = $pembeli_list->fetch_assoc()): ?>
        <option value="<?php echo htmlspecialchars($p['nama']); ?>">
    <?php endwhile; ?>
</datalist>

<script>
    function tambahBaris(event) {
        if(event) event.preventDefault(); 
        var tbody = document.getElementById("lelang-body");
        var newRow = tbody.insertRow();
        newRow.innerHTML = `
            <td class="col-aksi"><span class="btn-delete" onclick="hapusBaris(this)">&#128465;</span></td>
            <td><input list="list_pembeli" name="pembeli[]" placeholder="Ketik baru atau pilih..." required></td>
            <td><input type="number" name="harga_jual[]" value="0" oninput="hitungBaris(this)" required></td>
            <td><input type="number" name="gabus[]" value="0" oninput="hitungBaris(this)" required></td>
            <td class="row-total">Rp 0</td>
        `;
    }
    function hapusBaris(button) {
        button.closest('tr').remove();
        hitungTotal();
    }
    function hitungBaris(input) {
        var tr = input.closest('tr');
        var hargaJual = tr.querySelector('input[name="harga_jual[]"]').value || 0;
        var gabus = tr.querySelector('input[name="gabus[]"]').value || 0;
        var jumlah = parseFloat(hargaJual) * parseFloat(gabus);
        tr.querySelector('.row-total').textContent = 'Rp ' + jumlah.toLocaleString('id-ID');
        hitungTotal();
    }
    function hitungTotal() {
        var rows = document.querySelectorAll("#lelang-body tr");
        var total = 0;
        rows.forEach(function(tr) {
            var hargaJual = tr.querySelector('input[name="harga_jual[]"]').value || 0;
            var gabus = tr.querySelector('input[name="gabus[]"]').value || 0;
            total += parseFloat(hargaJual) * parseFloat(gabus);
        });
        document.getElementById("total-keseluruhan").textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
    document.addEventListener("DOMContentLoaded", function() {
        tambahBaris(null); 
    });
</script>

</body>
</html>