<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_kategori']);
    $jenis = $_POST['jenis'];

    if ($nama === "" || !in_array($jenis, ['pemasukan', 'pengeluaran'])) {
        $error = "Nama kategori dan jenis wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori, jenis) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $nama, $jenis);
        mysqli_stmt_execute($stmt);
        header("Location: index.php?pesan=Kategori berhasil ditambahkan");
        exit;
    }
}

include '../includes/header.php';
?>

<h3>Tambah Kategori</h3>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" class="col-md-6">
    <div class="mb-3">
        <label class="form-label">Nama Kategori</label>
        <input type="text" name="nama_kategori" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Jenis</label>
        <select name="jenis" class="form-select" required>
            <option value="">-- Pilih Jenis --</option>
            <option value="pemasukan">Pemasukan</option>
            <option value="pengeluaran">Pengeluaran</option>
        </select>
    </div>
    <button type="submit" class="btn btn-dark">Simpan</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
</form>

<?php include '../includes/footer.php'; ?>