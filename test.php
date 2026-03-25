<?php
session_start();
$_SESSION['tes'] = "Session Berhasil Jalan!";
echo "Session telah diset. <a href='test2.php'>Klik di sini untuk cek</a>";
?>