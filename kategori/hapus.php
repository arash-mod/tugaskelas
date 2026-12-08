<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';

$id = (int) ($_GET['id'] ?? 0);

// Cek apakah kategori masih dipakai transaksi
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM transaksi WHERE kategori_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$cek = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($cek['total'] > 0) {
    header("Location: index.php?error=Kategori tidak bisa dihapus karena masih dipakai transaksi");
    exit;
}

$stmt = mysqli_prepare($conn, "DELETE FROM kategori WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

header("Location: index.php?pesan=Kategori berhasil dihapus");
exit;