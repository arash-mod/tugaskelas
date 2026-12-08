<?php
require '../includes/cek_login.php';
require '../config/koneksi.php';

$user_id = $_SESSION['user_id'];
$id = (int) ($_GET['id'] ?? 0);

// Ambil data, pastikan milik user yang login
$stmt = mysqli_prepare($conn, "SELECT * FROM transaksi WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);
$transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$transaksi) {
    header("Location: index.php?error=Data tidak ditemukan");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori_id = (int) $_POST['kategori_id'];
    $tanggal     = $_POST['tanggal'];
    $keterangan  = trim($_POST['keterangan']);
    $jumlah      = (float) $_POST['jumlah'];

    if ($kategori_id <= 0 || $tanggal === "" || $jumlah <= 0) {
        $error = "Kategori, tanggal, dan jumlah (lebih dari 0) wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE transaksi SET kategori_id = ?, tanggal = ?, keterangan = ?, jumlah = ? WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "issdii", $kategori_id, $tanggal, $keterangan, $jumlah, $id, $user_id);
        mysqli_stmt_execute($stmt);
        header("Location: index.php?pesan=Transaksi berhasil diubah");
        exit;
    }
}

$pemasukan   = mysqli_query($conn, "SELECT * FROM kategori WHERE jenis = 'pemasukan' ORDER BY nama_kategori");
$pengeluaran = mysqli_query($conn, "SELECT * FROM kategori WHERE jenis = 'pengeluaran' ORDER BY nama_kategori");

include '../includes/header.php';
?>

<h3>Edit Transaksi</h3>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" class="col-md-6">
    <div class="mb-3">
        <label class="form-label">Kategori</label>
        <select name="kategori_id" class="form-select" required>
            <optgroup label="Pemasukan">
                <?php while ($k = mysqli_fetch_assoc($pemasukan)): ?>
                    <option value="<?= $k['id'] ?>" <?= $transaksi['kategori_id'] == $k['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>
                <?php endwhile; ?>
            </optgroup>
            <optgroup label="Pengeluaran">
                <?php while ($k = mysqli_fetch_assoc($pengeluaran)): ?>
                    <option value="<?= $k['id'] ?>" <?= $transaksi['kategori_id'] == $k['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>
                <?php endwhile; ?>
            </optgroup>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Tanggal</label>
        <input type="date" name="tanggal" class="form-control"
               value="<?= htmlspecialchars($transaksi['tanggal']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Jumlah (Rp)</label>
        <input type="number" name="jumlah" class="form-control" min="1" step="1"
               value="<?= (int) $transaksi['jumlah'] ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Keterangan</label>
        <input type="text" name="keterangan" class="form-control" maxlength="255"
               value="<?= htmlspecialchars($transaksi['keterangan']) ?>">
    </div>
    <button type="submit" class="btn btn-dark">Update</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
</form>

<?php include '../includes/footer.php'; ?>