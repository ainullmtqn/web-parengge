USE databases;
CREATE OR REPLACE VIEW v_detail_lelang AS 
SELECT 
    l.id_lelang, 
    l.tanggal, 
    k.nama_kapten, 
    p.nama AS nama_pembeli, 
    l.harga_lelang, 
    l.jumlah_gabus, 
    l.total, 
    l.status_lunas 
FROM lelang l 
JOIN kapal k ON l.id_kapal = k.id_kapal 
JOIN pembeli p ON l.id_pembeli = p.id_pembeli;
