<?php
$c = mysqli_connect('localhost','root','','databases'); 
$tables = ['hasil_lelang','kapal','kapal_ongkir','lelang','pembeli','pengeluaran','rekap_bulanan','rekap_gabus','user'];
foreach($tables as $t) {
    echo "TABLE: $t\n";
    $r = mysqli_query($c, "DESCRIBE $t"); 
    while($row = mysqli_fetch_assoc($r)) {
        echo "  " . $row['Field'] . " - " . $row['Type'] . "\n";
    }
}
?>
