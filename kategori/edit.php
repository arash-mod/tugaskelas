<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM kategori WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$kategori = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$kategori) {
    header("Location: index.php?error=Data tidak ditemukan");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_kategori']);
    $jenis = $_POST['jenis'];

    if ($nama === "" || !in_array($jenis, ['pemasukan', 'pengeluaran'])) {
        $error = "Nama kategori dan jenis wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori = ?, jenis = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $nama, $jenis, $id);
        mysqli_stmt_execute($stmt);
        header("Location: index.php?pesan=Kategori berhasil diubah");
        exit;
    }
}

include '../includes/header.php';
?>

<h3>Edit Kategori</h3>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" class="col-md-6">
    <div class="mb-3">
        <label class="form-label">Nama Kategori</label>
        <input type="text" name="nama_kategori" class="form-control"
               value="<?= htmlspecialchars($kategori['nama_kategori']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Jenis</label>
        <select name="jenis" class="form-select" required>
            <option value="pemasukan" <?= $kategori['jenis'] === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
            <option value="pengeluaran" <?= $kategori['jenis'] === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
        </select>
    </div>
    <button type="submit" class="btn btn-dark">Update</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
</form>

<?php include '../includes/footer.php'; ?>