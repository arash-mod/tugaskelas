<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base = "/keuangan-kafe";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Keuangan Kafe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $base ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= $base ?>/dashboard.php">☕ Morkopi</a>
        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="navbar-nav ms-auto align-items-center">
            <a class="nav-link" href="<?= $base ?>/dashboard.php">Dashboard</a>
            <a class="nav-link" href="<?= $base ?>/transaksi/index.php">Transaksi</a>
            <a class="nav-link" href="<?= $base ?>/kategori/index.php">Kategori</a>
            <a class="nav-link" href="<?= $base ?>/laporan/index.php">Laporan</a>
            <a class="btn btn-outline-light btn-sm ms-2" href="<?= $base ?>/auth/logout.php">Logout</a>
        </div>
        <?php endif; ?>
    </div>
</nav>
<div class="container mt-4">