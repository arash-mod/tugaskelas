<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';

$user_id = $_SESSION['user_id'];
$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "DELETE FROM transaksi WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);

header("Location: index.php?pesan=Transaksi berhasil dihapus");
exit;