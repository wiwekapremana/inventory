<?php
$conn = new mysqli("localhost", "root", "", "db_pinjam");

if (isset($_POST['submit_kembali'])) {
    $id = $_POST['id_loan'];
    $jml_kembali = $_POST['jml_kembali'];
    
    // Upload Foto Bukti
    $foto_name = time() . "_" . $_FILES['foto_kembali']['name'];
    move_uploaded_file($_FILES['foto_kembali']['tmp_name'], "uploads/" . $foto_name);

    // Update data di database
    // Status berubah jadi 'returning' agar Admin tahu ada barang masuk
    $query = "UPDATE loans SET 
                status = 'returning', 
                jumlah_kembali = '$jml_kembali', 
                bukti_kembali = '$foto_name' 
              WHERE id = '$id'";

    if ($conn->query($query)) {
        echo "<script>alert('Laporan pengembalian terkirim. Menunggu verifikasi Admin.'); window.location='index.php';</script>";
    }
}
?>