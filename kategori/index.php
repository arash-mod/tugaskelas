<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';
include '../includes/header.php';

$result = mysqli_query($conn, "SELECT * FROM kategori ORDER BY jenis, nama_kategori");
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Data Kategori</h3>
    <a href="tambah.php" class="btn btn-dark">+ Tambah Kategori</a>
</div>

<?php if (isset($_GET['pesan'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET['pesan']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
<?php endif; ?>

<table class="table table-bordered table-hover bg-white">
    <thead class="table-dark">
        <tr>
            <th width="50">No</th>
            <th>Nama Kategori</th>
            <th width="150">Jenis</th>
            <th width="180">Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
            <td>
                <?php if ($row['jenis'] === 'pemasukan'): ?>
                    <span class="badge bg-success">Pemasukan</span>
                <?php else: ?>
                    <span class="badge bg-danger">Pengeluaran</span>
                <?php endif; ?>
            </td>
            <td>
                <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="hapus.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('Yakin hapus kategori ini?')">Hapus</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php include '../includes/footer.php'; ?>