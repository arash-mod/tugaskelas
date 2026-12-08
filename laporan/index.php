<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';

$user_id = $_SESSION['user_id'];

// Bulan yang dipilih, format YYYY-MM (default: bulan ini)
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('Y-m');
}
$awal  = $bulan . '-01';
$akhir = date('Y-m-t', strtotime($awal));

$nama_bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$judul_bulan = $nama_bulan[(int) date('n', strtotime($awal)) - 1] . ' ' . date('Y', strtotime($awal));

// Ambil semua transaksi pada bulan tersebut
$stmt = mysqli_prepare($conn, "
    SELECT t.tanggal, t.keterangan, t.jumlah, k.nama_kategori, k.jenis
    FROM transaksi t
    JOIN kategori k ON t.kategori_id = k.id
    WHERE t.user_id = ? AND t.tanggal BETWEEN ? AND ?
    ORDER BY t.tanggal ASC, t.id ASC");
mysqli_stmt_bind_param($stmt, "iss", $user_id, $awal, $akhir);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Hitung total dan rincian per kategori
$total_masuk = 0;
$total_keluar = 0;
$rincian = ['pemasukan' => [], 'pengeluaran' => []];

foreach ($data as $d) {
    if ($d['jenis'] === 'pemasukan') {
        $total_masuk += $d['jumlah'];
    } else {
        $total_keluar += $d['jumlah'];
    }
    $nama = $d['nama_kategori'];
    $rincian[$d['jenis']][$nama] = ($rincian[$d['jenis']][$nama] ?? 0) + $d['jumlah'];
}
arsort($rincian['pemasukan']);
arsort($rincian['pengeluaran']);
$saldo = $total_masuk - $total_keluar;

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h3>Laporan Bulanan</h3>
    <button onclick="window.print()" class="btn btn-dark">🖨️ Cetak / Simpan PDF</button>
</div>

<form method="GET" class="row g-2 mb-4 no-print">
    <div class="col-md-3">
        <input type="month" name="bulan" class="form-control" value="<?= htmlspecialchars($bulan) ?>" required>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-outline-dark">Tampilkan</button>
    </div>
</form>

<div class="laporan">
    <div class="text-center mb-4">
        <h4 class="mb-0">LAPORAN KEUANGAN KAFE</h4>
        <div>Periode: <?= $judul_bulan ?></div>
        <small class="text-muted">Dicetak oleh <?= htmlspecialchars($_SESSION['nama'] ?? '') ?> pada <?= date('d-m-Y') ?></small>
    </div>

    <!-- Ringkasan -->
    <table class="table table-bordered bg-white mb-4">
        <tr>
            <th width="50%">Total Pemasukan</th>
            <td class="text-end text-pemasukan">Rp <?= number_format($total_masuk, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <th>Total Pengeluaran</th>
            <td class="text-end text-pengeluaran">Rp <?= number_format($total_keluar, 0, ',', '.') ?></td>
        </tr>
        <tr class="table-light">
            <th>Saldo (Laba / Rugi)</th>
            <td class="text-end fw-bold <?= $saldo >= 0 ? 'text-pemasukan' : 'text-pengeluaran' ?>">
                Rp <?= number_format($saldo, 0, ',', '.') ?>
            </td>
        </tr>
    </table>

    <!-- Rincian per kategori -->
    <div class="row mb-4">
        <?php foreach (['pemasukan' => 'Pemasukan per Kategori', 'pengeluaran' => 'Pengeluaran per Kategori'] as $j => $judul): ?>
        <div class="col-md-6 mb-3">
            <h6><?= $judul ?></h6>
            <table class="table table-sm table-bordered bg-white">
                <?php if (count($rincian[$j]) === 0): ?>
                    <tr><td class="text-muted text-center">Tidak ada data.</td></tr>
                <?php endif; ?>
                <?php foreach ($rincian[$j] as $nama => $total): ?>
                <tr>
                    <td><?= htmlspecialchars($nama) ?></td>
                    <td class="text-end">Rp <?= number_format($total, 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Rincian transaksi -->
    <h6>Rincian Transaksi</h6>
    <table class="table table-bordered table-sm bg-white">
        <thead class="table-dark">
            <tr>
                <th width="50">No</th>
                <th width="110">Tanggal</th>
                <th>Kategori</th>
                <th>Keterangan</th>
                <th width="150" class="text-end">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($data) === 0): ?>
                <tr><td colspan="5" class="text-center text-muted">Tidak ada transaksi pada bulan ini.</td></tr>
            <?php endif; ?>
            <?php $no = 1; foreach ($data as $row): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                <td><?= htmlspecialchars($row['keterangan']) ?></td>
                <td class="text-end <?= $row['jenis'] === 'pemasukan' ? 'text-pemasukan' : 'text-pengeluaran' ?>">
                    <?= $row['jenis'] === 'pemasukan' ? '+' : '-' ?> Rp <?= number_format($row['jumlah'], 0, ',', '.') ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>