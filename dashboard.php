<?php
require 'includes/cek_login.php';
require 'config/koneksi.php';

$user_id = $_SESSION['user_id'];

// Fungsi bantu: jalankan query dengan 1 parameter user_id
function ambil($conn, $sql, $user_id) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

// 1. Ringkasan bulan ini
$ringkas = ambil($conn, "
    SELECT
      COALESCE(SUM(CASE WHEN k.jenis='pemasukan' THEN t.jumlah END), 0) AS masuk,
      COALESCE(SUM(CASE WHEN k.jenis='pengeluaran' THEN t.jumlah END), 0) AS keluar
    FROM transaksi t JOIN kategori k ON t.kategori_id = k.id
    WHERE t.user_id = ?
      AND MONTH(t.tanggal) = MONTH(CURDATE())
      AND YEAR(t.tanggal) = YEAR(CURDATE())", $user_id)[0];
$masuk  = $ringkas['masuk'];
$keluar = $ringkas['keluar'];

// 2. Data 6 bulan terakhir
$rows = ambil($conn, "
    SELECT DATE_FORMAT(t.tanggal, '%Y-%m') AS bulan,
      SUM(CASE WHEN k.jenis='pemasukan' THEN t.jumlah ELSE 0 END) AS masuk,
      SUM(CASE WHEN k.jenis='pengeluaran' THEN t.jumlah ELSE 0 END) AS keluar
    FROM transaksi t JOIN kategori k ON t.kategori_id = k.id
    WHERE t.user_id = ?
      AND t.tanggal >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
    GROUP BY bulan", $user_id);

$nama_bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$data_bulan = [];
foreach ($rows as $r) {
    $data_bulan[$r['bulan']] = $r;
}

$label = $grafik_masuk = $grafik_keluar = [];
for ($i = 5; $i >= 0; $i--) {
    $ts  = strtotime("first day of -$i month");
    $key = date('Y-m', $ts);
    $label[]         = $nama_bulan[(int) date('n', $ts) - 1] . ' ' . date('y', $ts);
    $grafik_masuk[]  = (float) ($data_bulan[$key]['masuk'] ?? 0);
    $grafik_keluar[] = (float) ($data_bulan[$key]['keluar'] ?? 0);
}

// 3. Pengeluaran per kategori bulan ini
$per_kat = ambil($conn, "
    SELECT k.nama_kategori, SUM(t.jumlah) AS total
    FROM transaksi t JOIN kategori k ON t.kategori_id = k.id
    WHERE t.user_id = ? AND k.jenis = 'pengeluaran'
      AND MONTH(t.tanggal) = MONTH(CURDATE())
      AND YEAR(t.tanggal) = YEAR(CURDATE())
    GROUP BY k.id, k.nama_kategori", $user_id);
$kat_label = array_column($per_kat, 'nama_kategori');
$kat_total = array_map('floatval', array_column($per_kat, 'total'));

// 4. Lima transaksi terbaru
$terbaru = ambil($conn, "
    SELECT t.tanggal, t.keterangan, t.jumlah, k.nama_kategori, k.jenis
    FROM transaksi t JOIN kategori k ON t.kategori_id = k.id
    WHERE t.user_id = ?
    ORDER BY t.tanggal DESC, t.id DESC LIMIT 5", $user_id);

include 'includes/header.php';
?>

<h3>Dashboard</h3>
<p>Selamat datang, <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Pengguna') ?></strong>!
   Ringkasan bulan <?= $nama_bulan[(int) date('n') - 1] . ' ' . date('Y') ?>:</p>

<div class="row mb-4">
    <div class="col-md-4 mb-2">
        <div class="card border-success"><div class="card-body">
            <div class="text-muted">Pemasukan</div>
            <h4 class="text-pemasukan">Rp <?= number_format($masuk, 0, ',', '.') ?></h4>
        </div></div>
    </div>
    <div class="col-md-4 mb-2">
        <div class="card border-danger"><div class="card-body">
            <div class="text-muted">Pengeluaran</div>
            <h4 class="text-pengeluaran">Rp <?= number_format($keluar, 0, ',', '.') ?></h4>
        </div></div>
    </div>
    <div class="col-md-4 mb-2">
        <div class="card border-dark"><div class="card-body">
            <div class="text-muted">Saldo</div>
            <h4>Rp <?= number_format($masuk - $keluar, 0, ',', '.') ?></h4>
        </div></div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-7 mb-3">
        <div class="card"><div class="card-body">
            <h6>Pemasukan vs Pengeluaran (6 bulan terakhir)</h6>
            <canvas id="grafikBulanan" height="140"></canvas>
        </div></div>
    </div>
    <div class="col-md-5 mb-3">
        <div class="card"><div class="card-body">
            <h6>Pengeluaran per Kategori (bulan ini)</h6>
            <?php if (count($kat_total) === 0): ?>
                <p class="text-muted mt-3">Belum ada pengeluaran bulan ini.</p>
            <?php else: ?>
                <canvas id="grafikKategori"></canvas>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center">
    <h5>5 Transaksi Terbaru</h5>
    <a href="transaksi/index.php" class="btn btn-sm btn-outline-dark">Lihat semua</a>
</div>
<table class="table table-bordered bg-white mt-2">
    <thead class="table-dark">
        <tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Jumlah</th></tr>
    </thead>
    <tbody>
        <?php if (count($terbaru) === 0): ?>
            <tr><td colspan="4" class="text-center text-muted">Belum ada transaksi.</td></tr>
        <?php endif; ?>
        <?php foreach ($terbaru as $t): ?>
        <tr>
            <td><?= date('d-m-Y', strtotime($t['tanggal'])) ?></td>
            <td><?= htmlspecialchars($t['nama_kategori']) ?></td>
            <td><?= htmlspecialchars($t['keterangan']) ?></td>
            <td class="<?= $t['jenis'] === 'pemasukan' ? 'text-pemasukan' : 'text-pengeluaran' ?>">
                <?= $t['jenis'] === 'pemasukan' ? '+' : '-' ?> Rp <?= number_format($t['jumlah'], 0, ',', '.') ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const rupiah = v => 'Rp ' + Number(v).toLocaleString('id-ID');

new Chart(document.getElementById('grafikBulanan'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($label) ?>,
        datasets: [
            { label: 'Pemasukan',   data: <?= json_encode($grafik_masuk) ?>,  backgroundColor: '#198754' },
            { label: 'Pengeluaran', data: <?= json_encode($grafik_keluar) ?>, backgroundColor: '#dc3545' }
        ]
    },
    options: {
        plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + rupiah(c.parsed.y) } } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => rupiah(v) } } }
    }
});

const elKat = document.getElementById('grafikKategori');
if (elKat) {
    new Chart(elKat, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($kat_label) ?>,
            datasets: [{ data: <?= json_encode($kat_total) ?> }]
        },
        options: {
            plugins: { tooltip: { callbacks: { label: c => c.label + ': ' + rupiah(c.parsed) } } }
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>