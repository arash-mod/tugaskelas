<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';

$user_id = $_SESSION['user_id'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori_id = (int) $_POST['kategori_id'];
    $tanggal     = $_POST['tanggal'];
    $keterangan  = trim($_POST['keterangan']);
    $jumlah      = (float) $_POST['jumlah'];

    if ($kategori_id <= 0 || $tanggal === "" || $jumlah <= 0) {
        $error = "Kategori, tanggal, dan jumlah (lebih dari 0) wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO transaksi (user_id, kategori_id, tanggal, keterangan, jumlah) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iissd", $user_id, $kategori_id, $tanggal, $keterangan, $jumlah);
        mysqli_stmt_execute($stmt);
        header("Location: index.php?pesan=Transaksi berhasil ditambahkan");
        exit;
    }
}

$pemasukan   = mysqli_query($conn, "SELECT * FROM kategori WHERE jenis = 'pemasukan' ORDER BY nama_kategori");
$pengeluaran = mysqli_query($conn, "SELECT * FROM kategori WHERE jenis = 'pengeluaran' ORDER BY nama_kategori");

include '../includes/header.php';
?>

<h3>Tambah Transaksi</h3>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" class="col-md-6">
    <div class="mb-3">
        <label class="form-label">Kategori</label>
        <select name="kategori_id" class="form-select" required>
            <option value="">-- Pilih Kategori --</option>
            <optgroup label="Pemasukan">
                <?php while ($k = mysqli_fetch_assoc($pemasukan)): ?>
                    <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                <?php endwhile; ?>
            </optgroup>
            <optgroup label="Pengeluaran">
                <?php while ($k = mysqli_fetch_assoc($pengeluaran)): ?>
                    <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                <?php endwhile; ?>
            </optgroup>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Jumlah (Rp)</label>
        <input type="number" name="jumlah" class="form-control" min="1" step="1" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Keterangan</label>
        <input type="text" name="keterangan" class="form-control" maxlength="255">
    </div>
    <button type="submit" class="btn btn-dark">Simpan</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
</form>

<?php include '../includes/footer.php'; ?>