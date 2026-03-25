<?php
session_start();
$conn = new mysqli("localhost", "root", "", "db_pinjam");

$step = 1; 
$loans_found = [];
$nama_input = "";

// --- TAHAP 1: CARI PINJAMAN BERDASARKAN NAMA ---
if (isset($_POST['cari_nama'])) {
    $nama_input = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $sql = "SELECT l.*, a.nama_barang 
            FROM loans l 
            JOIN assets a ON l.asset_id = a.id 
            WHERE LOWER(l.nama_peminjam) = LOWER('$nama_input') 
            AND l.status='approved'";
            
    $cek = $conn->query($sql);
    
    if ($cek && $cek->num_rows > 0) {
        while($row = $cek->fetch_assoc()){
            $loans_found[] = $row;
        }
        $step = 2; 
    } else {
        echo "<script>alert('Nama tidak ditemukan atau tidak memiliki pinjaman aktif.'); window.location='form_kembali.php';</script>";
        exit();
    }
}

// --- TAHAP 2: PROSES KIRIM KE ADMIN (VALIDASI PHP) ---
if (isset($_POST['submit_kembali'])) {
    $id_loan     = mysqli_real_escape_string($conn, $_POST['id_loan']);
    $jml_kembali = intval($_POST['jml_kembali']);
    $jml_awal    = intval($_POST['jml_awal']); 

    // VALIDASI SERVER: Cek apakah input sama dengan data di database
    if ($jml_kembali !== $jml_awal) {
        echo "<script>alert('GAGAL! Jumlah yang Anda masukkan ($jml_kembali) tidak sesuai dengan jumlah yang Anda pinjam ($jml_awal). Pengembalian harus utuh.'); window.history.back();</script>";
        exit();
    }

    // Proses Upload
    $target_dir = "uploads/";
    if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    
    $foto_name = time() . "_kembali_" . $_FILES['bukti']['name'];
    $target_file = $target_dir . $foto_name;

    if (move_uploaded_file($_FILES['bukti']['tmp_name'], $target_file)) {
        $conn->query("UPDATE loans SET status = 'returning', bukti_kembali = '$foto_name', jumlah_kembali = '$jml_kembali' WHERE id = '$id_loan'");
        echo "<script>alert('Laporan terkirim! Admin akan memverifikasi barang Anda.'); window.location='index.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Pengembalian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; }
        .card { border-radius: 12px; border: none; }
        .header-cyan { background: #00bcd4; color: white; border-radius: 12px 12px 0 0; padding: 15px; }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="header-cyan text-center">
                    <h5 class="mb-0">Form Pengembalian Barang</h5>
                </div>
                <div class="card-body p-4">

                    <?php if ($step == 1): ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Nama Peminjam</label>
                            <input type="text" name="nama" class="form-control" placeholder="Input nama sesuai saat meminjam" required>
                        </div>
                        <button type="submit" name="cari_nama" class="btn btn-info w-100 text-white fw-bold">Cek Pinjaman</button>
                    </form>

                    <?php else: ?>
                    <form method="POST" enctype="multipart/form-data" id="mainForm">
                        <p class="small text-muted">Ditemukan pinjaman untuk <b><?= htmlspecialchars($nama_input) ?></b></p>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Pilih Barang</label>
                            <select name="id_loan" id="pilihBarang" class="form-select" onchange="setInfo()" required>
                                <option value="">-- Pilih Barang --</option>
                                <?php foreach ($loans_found as $l): ?>
                                    <option value="<?= $l['id'] ?>" data-qty="<?= $l['jumlah'] ?>">
                                        <?= $l['nama_barang'] ?> (<?= $l['jumlah'] ?> Unit)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Jumlah Unit yang Dikembalikan</label>
                            <input type="number" name="jml_kembali" id="inputUser" class="form-control" placeholder="Masukkan jumlah unit" required>
                            <input type="hidden" name="jml_awal" id="inputAwal">
                            <div id="msg" class="form-text"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Upload Foto Bukti</label>
                            <input type="file" name="bukti" class="form-control" accept="image/*" required>
                        </div>

                        <button type="submit" name="submit_kembali" class="btn btn-success w-100 fw-bold">Kirim Pengembalian</button>
                        <a href="form_kembali.php" class="btn btn-link btn-sm w-100 mt-2 text-decoration-none text-muted">Bukan nama saya?</a>
                    </form>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Fungsi untuk mengambil data qty barang yang dipilih
function setInfo() {
    const select = document.getElementById("pilihBarang");
    const option = select.options[select.selectedIndex];
    const qty = option.getAttribute("data-qty");
    
    const inputAwal = document.getElementById("inputAwal");
    const msg = document.getElementById("msg");

    if (qty) {
        inputAwal.value = qty;
        
    } else {
        msg.innerHTML = "";
    }
}

// VALIDASI JAVASCRIPT: Mencegah form dikirim jika angka tidak pas
document.getElementById("mainForm")?.addEventListener("submit", function(e) {
    const userVal = parseInt(document.getElementById("inputUser").value);
    const dbVal   = parseInt(document.getElementById("inputAwal").value);

    if (userVal !== dbVal) {
        alert("PERINGATAN!\nJumlah yang Anda masukkan (" + userVal + ") tidak sesuai dengan jumlah pinjaman (" + dbVal + ").\n\nHarap masukkan jumlah yang benar.");
        e.preventDefault(); // Menghentikan pengiriman form
    }
});
</script>
<footer class="footer mt-auto py-3 bg-white shadow-sm border-top">
    <div class="container text-center">
        <span class="text-muted small">
            &copy; <?= date('Y'); ?> <strong>Inventory IT Ezzy</strong>. All Rights Reserved. 
            <br>
            <span class="text-secondary" style="font-size: 10px;">Developed by IT Team</span>
        </span>
    </div>
</footer>

<style>
    /* Menjamin footer tetap di bawah jika konten sedikit */
    html, body {
        height: 100%;
    }
    body {
        display: flex;
        flex-direction: column;
    }
    .footer {
        margin-top: auto; /* Mendorong footer ke paling bawah */
    }
    /* Khusus untuk halaman admin agar tidak tertutup sidebar */
    @media (min-width: 992px) {
        .main-content + .footer {
            margin-left: 240px; 
        }
    }
</style>
</body>
</html>