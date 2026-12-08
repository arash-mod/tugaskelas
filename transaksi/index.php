<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';
include '../includes/header.php';

$user_id     = $_SESSION['user_id'];
$dari        = $_GET['dari'] ?? '';
$sampai      = $_GET['sampai'] ?? '';
$jenis       = $_GET['jenis'] ?? '';
$kategori_id = (int) ($_GET['kategori_id'] ?? 0);
$cari        = trim($_GET['cari'] ?? '');

// Susun query secara dinamis sesuai filter
$sql = "SELECT t.*, k.nama_kategori, k.jenis
        FROM transaksi t
        JOIN kategori k ON t.kategori_id = k.id
        WHERE t.user_id = ?";
$tipe  = "i";
$param = [$user_id];

if ($dari !== '') {
    $sql .= " AND t.tanggal >= ?";
    $tipe .= "s";
    $param[] = $dari;
}
if ($sampai !== '') {
    $sql .= " AND t.tanggal <= ?";
    $tipe .= "s";
    $param[] = $sampai;
}
if (in_array($jenis, ['pemasukan', 'pengeluaran'])) {
    $sql .= " AND k.jenis = ?";
    $tipe .= "s";
    $param[] = $jenis;
}
if ($kategori_id > 0) {
    $sql .= " AND t.kategori_id = ?";
    $tipe .= "i";
    $param[] = $kategori_id;
}
if ($cari !== '') {
    $sql .= " AND t.keterangan LIKE ?";
    $tipe .= "s";
    $param[] = "%" . $cari . "%";
}
$sql .= " ORDER BY t.tanggal DESC, t.id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $tipe, ...$param);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Hitung total
$total_masuk = 0;
$total_keluar = 0;
foreach ($data as $d) {
    if ($d['jenis'] === 'pemasukan') {
        $total_masuk += $d['jumlah'];
    } else {
        $total_keluar += $d['jumlah'];
    }
}

$daftar_kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY jenis, nama_kategori");
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Data Transaksi</h3>
    <a href="tambah.php" class="btn btn-dark">+ Tambah Transaksi</a>
</div>

<?php if (isset($_GET['pesan'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['pesan']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<!-- Form filter -->
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-2">
        <input type="date" name="dari" class="form-control" value="<?= htmlspecialchars($dari) ?>" title="Dari tanggal">
    </div>
    <div class="col-md-2">
        <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($sampai) ?>" title="Sampai tanggal">
    </div>
    <div class="col-md-2">
        <select name="jenis" class="form-select">
            <option value="">Semua Jenis</option>
            <option value="pemasukan" <?= $jenis === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
            <option value="pengeluaran" <?= $jenis === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="kategori_id" class="form-select">
            <option value="0">Semua Kategori</option>
            <?php while ($k = mysqli_fetch_assoc($daftar_kategori)): ?>
                <option value="<?= $k['id'] ?>" <?= $kategori_id == $k['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($k['nama_kategori']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="col-md-3">
        <div class="input-group">
            <input type="text" name="cari" class="form-control" placeholder="Cari keterangan..."
                   value="<?= htmlspecialchars($cari) ?>">
            <button class="btn btn-dark" type="submit">Cari</button>
            <a href="index.php" class="btn btn-secondary">Reset</a>
        </div>
    </div>
</form>

<!-- Ringkasan -->
<div class="row mb-3">
    <div class="col-md-4">
        <div class="card"><div class="card-body py-2">
            Pemasukan: <span class="text-pemasukan">Rp <?= number_format($total_masuk, 0, ',', '.') ?></span>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body py-2">
            Pengeluaran: <span class="text-pengeluaran">Rp <?= number_format($total_keluar, 0, ',', '.') ?></span>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body py-2">
            Saldo: <strong>Rp <?= number_format($total_masuk - $total_keluar, 0, ',', '.') ?></strong>
        </div></div>
    </div>
</div>

<table class="table table-bordered table-hover bg-white">
    <thead class="table-dark">
        <tr>
            <th width="50">No</th>
            <th width="120">Tanggal</th>
            <th>Kategori</th>
            <th>Keterangan</th>
            <th width="160">Jumlah</th>
            <th width="150">Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($data) === 0): ?>
            <tr><td colspan="6" class="text-center text-muted">Belum ada transaksi.</td></tr>
        <?php endif; ?>
        <?php $no = 1; foreach ($data as $row): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
            <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
            <td><?= htmlspecialchars($row['keterangan']) ?></td>
            <td class="<?= $row['jenis'] === 'pemasukan' ? 'text-pemasukan' : 'text-pengeluaran' ?>">
                <?= $row['jenis'] === 'pemasukan' ? '+' : '-' ?>
                Rp <?= number_format($row['jumlah'], 0, ',', '.') ?>
            </td>
            <td>
                <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('Yakin hapus transaksi ini?')">Hapus</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include '../includes/footer.php'; ?>