<?php
include "../config/database.php";
include "auth.php";

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM produk WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$produk = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

if (!$produk) {
    die("Produk tidak ditemukan.");
}

$kantin_result = mysqli_query(
    $conn,
    "SELECT kantin.id, kantin.nama_kantin, kampus.nama_kampus
     FROM kantin
     JOIN kampus ON kantin.kampus_id = kampus.id
     ORDER BY kampus.nama_kampus, kantin.nama_kantin"
);

$error = "";

// PROSES UPDATE
if (isset($_POST['edit'])) {

    $kantin_id = (int) $_POST['kantin_id'];
    $nama = trim($_POST['nama_produk']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float) $_POST['harga'];
    $kategori = trim($_POST['kategori']);
    $stok = (int) $_POST['stok'];

    $gambar = $produk['gambar'];

    if (
        $kantin_id <= 0 ||
        $nama === "" ||
        $harga <= 0 ||
        $stok < 0
    ) {
        $error = "Data produk tidak valid.";
    } else {

        // Upload foto baru
        if (!empty($_FILES['gambar']['name'])) {

            $folder = "../assets/images/produk/";

            $ekstensi = strtolower(
                pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION)
            );

            $valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (
                !in_array($ekstensi, $valid) ||
                $_FILES['gambar']['size'] > 2 * 1024 * 1024 ||
                $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
            ) {
                $error = "Foto harus JPG, PNG, atau WEBP maksimal 2 MB.";
            } else {

                $nama_file = uniqid("produk_", true) . "." . $ekstensi;

                if (move_uploaded_file(
                    $_FILES['gambar']['tmp_name'],
                    $folder . $nama_file
                )) {

                    $gambar = $nama_file;

                } else {
                    $error = "Gagal mengunggah gambar.";
                }
            }
        }

        if ($error === "") {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE produk
                 SET kantin_id = ?, nama_produk = ?, deskripsi = ?,
                     harga = ?, gambar = ?, kategori = ?, stok = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "issdssii",
                $kantin_id,
                $nama,
                $deskripsi,
                $harga,
                $gambar,
                $kategori,
                $stok,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                // Hapus foto lama setelah update berhasil
                if (
                    $gambar !== $produk['gambar'] &&
                    !empty($produk['gambar'])
                ) {
                    $path_lama = "../assets/images/produk/" . $produk['gambar'];

                    if (is_file($path_lama)) {
                        unlink($path_lama);
                    }
                }

                header("Location: produk.php?pesan=edit");
                exit;

            } else {
                $error = "Gagal memperbarui produk.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Produk | KantinKu</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f5f9;
    padding: 30px 15px;
}

.container {
    max-width: 550px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 18px;
}

h2 {
    margin-bottom: 25px;
    color: #172033;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    margin-bottom: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
}

textarea {
    min-height: 100px;
}

img {
    width: 130px;
    height: 100px;
    object-fit: cover;
    display: block;
    margin-bottom: 15px;
    border-radius: 10px;
}

button {
    background: #f59e0b;
    color: white;
    padding: 13px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
}

a {
    color: #777;
    text-decoration: none;
    margin-left: 15px;
}

.error {
    background: #ffe5e5;
    color: #c62828;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
}
</style>

</head>

<body>

<div class="container">

    <h2>Edit Produk</h2>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Pilih Kantin</label>

        <select name="kantin_id" required>

            <?php while ($kantin = mysqli_fetch_assoc($kantin_result)): ?>

                <option
                    value="<?= $kantin['id']; ?>"
                    <?= $kantin['id'] == $produk['kantin_id'] ? 'selected' : ''; ?>
                >
                    <?= htmlspecialchars(
                        $kantin['nama_kampus'] . " - " . $kantin['nama_kantin']
                    ); ?>
                </option>

            <?php endwhile; ?>

        </select>

        <label>Nama Produk</label>

        <input
            type="text"
            name="nama_produk"
            value="<?= htmlspecialchars($produk['nama_produk']); ?>"
            required
        >

        <label>Kategori</label>

        <select name="kategori" required>
            <option value="Makanan" <?= $produk['kategori'] == 'Makanan' ? 'selected' : ''; ?>>
                Makanan
            </option>

            <option value="Minuman" <?= $produk['kategori'] == 'Minuman' ? 'selected' : ''; ?>>
                Minuman
            </option>

            <option value="Snack" <?= $produk['kategori'] == 'Snack' ? 'selected' : ''; ?>>
                Snack
            </option>
        </select>

        <label>Harga</label>

        <input
            type="number"
            name="harga"
            min="1"
            value="<?= htmlspecialchars($produk['harga']); ?>"
            required
        >

        <label>Stok</label>

        <input
            type="number"
            name="stok"
            min="0"
            value="<?= (int) $produk['stok']; ?>"
            required
        >

        <label>Foto Saat Ini</label>

        <?php if (!empty($produk['gambar'])): ?>

            <img
                src="../assets/images/produk/<?= htmlspecialchars($produk['gambar']); ?>"
                alt="Foto produk"
            >

        <?php endif; ?>

        <label>Ganti Foto</label>

        <input
            type="file"
            name="gambar"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <label>Deskripsi</label>

        <textarea name="deskripsi"><?= htmlspecialchars($produk['deskripsi']); ?></textarea>

        <button type="submit" name="edit">
            Simpan Perubahan
        </button>

        <a href="produk.php">Kembali</a>

    </form>

</div>

</body>
</html>