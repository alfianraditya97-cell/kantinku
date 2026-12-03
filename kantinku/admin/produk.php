<?php
include "../config/database.php";
include "auth.php";

$pesan = "";

// PROSES TAMBAH PRODUK
if (isset($_POST['tambah'])) {

    $kantin_id = (int) $_POST['kantin_id'];
    $nama = trim($_POST['nama_produk']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = (float) $_POST['harga'];
    $kategori = trim($_POST['kategori']);
    $stok = (int) $_POST['stok'];

    $gambar = "";

    if (
        $kantin_id <= 0 ||
        $nama === "" ||
        $harga <= 0 ||
        $stok < 0
    ) {
        $pesan = "Data produk tidak valid.";
    } else {

        // Upload gambar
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
                $pesan = "Foto harus JPG, PNG, atau WEBP maksimal 2 MB.";
            } else {

                $nama_file = uniqid("produk_", true) . "." . $ekstensi;

                if (move_uploaded_file(
                    $_FILES['gambar']['tmp_name'],
                    $folder . $nama_file
                )) {
                    $gambar = $nama_file;
                } else {
                    $pesan = "Gagal mengunggah gambar.";
                }
            }
        }

        if ($pesan === "") {

            // Memastikan kantin tersedia
            $cek = mysqli_prepare(
                $conn,
                "SELECT id FROM kantin WHERE id = ?"
            );

            mysqli_stmt_bind_param($cek, "i", $kantin_id);
            mysqli_stmt_execute($cek);

            $kantin = mysqli_fetch_assoc(
                mysqli_stmt_get_result($cek)
            );

            if (!$kantin) {
                $pesan = "Kantin tidak ditemukan.";
            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO produk
                    (kantin_id, nama_produk, deskripsi, harga, gambar, kategori, stok)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "issdssi",
                    $kantin_id,
                    $nama,
                    $deskripsi,
                    $harga,
                    $gambar,
                    $kategori,
                    $stok
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: produk.php?pesan=tambah");
                    exit;
                } else {
                    $pesan = "Gagal menambahkan produk.";
                }
            }
        }
    }
}

// PROSES HAPUS PRODUK
if (isset($_POST['hapus'])) {

    $id = (int) $_POST['id'];

    // Periksa apakah produk sudah pernah masuk transaksi
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM detail_pesanan
         WHERE produk_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $jumlah_transaksi = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    )['total'];

    // Periksa apakah produk masih ada di keranjang
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM keranjang
         WHERE produk_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $jumlah_keranjang = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    )['total'];

    if ($jumlah_transaksi > 0) {

        $pesan = "Produk tidak bisa dihapus karena sudah memiliki riwayat transaksi.";

    } elseif ($jumlah_keranjang > 0) {

        $pesan = "Produk masih ada di keranjang pembeli.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT gambar FROM produk WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $data = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        if (!$data) {
            $pesan = "Produk tidak ditemukan.";
        } else {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM produk WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {

                if (!empty($data['gambar'])) {

                    $path = "../assets/images/produk/" . $data['gambar'];

                    if (is_file($path)) {
                        unlink($path);
                    }
                }

                header("Location: produk.php?pesan=hapus");
                exit;

            } else {
                $pesan = "Gagal menghapus produk.";
            }
        }
    }
}

// NOTIFIKASI
if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] == 'tambah') {
        $pesan = "Produk berhasil ditambahkan!";
    } elseif ($_GET['pesan'] == 'edit') {
        $pesan = "Produk berhasil diperbarui!";
    } elseif ($_GET['pesan'] == 'hapus') {
        $pesan = "Produk berhasil dihapus!";
    }
}

// DATA KANTIN
$kantin_result = mysqli_query(
    $conn,
    "SELECT kantin.id, kantin.nama_kantin, kampus.nama_kampus
     FROM kantin
     JOIN kampus ON kantin.kampus_id = kampus.id
     ORDER BY kampus.nama_kampus, kantin.nama_kantin"
);

// DATA PRODUK
$result = mysqli_query(
    $conn,
    "SELECT produk.*, kantin.nama_kantin, kampus.nama_kampus
     FROM produk
     LEFT JOIN kantin ON produk.kantin_id = kantin.id
     LEFT JOIN kampus ON kantin.kampus_id = kampus.id
     ORDER BY produk.id DESC"
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Produk | KantinKu</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f5f9;
    color: #172033;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    background: #111827;
    padding: 30px 20px;
    color: white;
}

.logo {
    color: #f59e0b;
    font-size: 27px;
    font-weight: bold;
    margin-bottom: 45px;
}

.menu-title {
    color: #8992a3;
    font-size: 11px;
    margin-bottom: 15px;
}

.menu a {
    display: block;
    padding: 14px;
    color: #cbd5e1;
    text-decoration: none;
    border-radius: 10px;
    margin-bottom: 8px;
}

.menu a:hover,
.menu a.active {
    background: #f59e0b;
    color: #111827;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

.header {
    margin-bottom: 30px;
}

.header h1 {
    font-size: 28px;
    margin-bottom: 8px;
}

.header p {
    color: #888;
}

.content {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 25px;
    align-items: start;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 17px;
    box-shadow: 0 5px 20px rgba(0,0,0,.03);
}

.card h2 {
    font-size: 20px;
    margin-bottom: 22px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-size: 14px;
    font-weight: bold;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 9px;
    margin-bottom: 18px;
    outline: none;
    background: white;
}

textarea {
    resize: vertical;
    min-height: 90px;
}

input:focus, textarea:focus, select:focus {
    border-color: #f59e0b;
}

button {
    border: none;
    cursor: pointer;
    border-radius: 8px;
    padding: 11px 16px;
    font-weight: bold;
}

.btn-tambah {
    width: 100%;
    background: #f59e0b;
    color: white;
    padding: 14px;
}

.btn-edit {
    background: #2563eb;
    color: white;
}

.btn-hapus {
    background: #dc2626;
    color: white;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

th {
    color: #777;
    background: #fafafa;
}

.foto {
    width: 65px;
    height: 55px;
    object-fit: cover;
    border-radius: 8px;
}

.alert {
    background: #fff2d9;
    color: #9a6200;
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.aksi {
    display: flex;
    gap: 7px;
}

.harga {
    color: #e87932;
    font-weight: bold;
}

@media(max-width: 1100px) {
    .content {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">KantinKu.</div>

    <p class="menu-title">MENU UTAMA</p>

    <nav class="menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="kampus.php">Kelola Kampus</a>
        <a href="kantin.php">Kelola Kantin</a>
        <a href="produk.php" class="active">Kelola Produk</a>
        <a href="pesanan.php">Kelola Pesanan</a>
        <a href="logout.php">Logout</a>
    </nav>

</aside>

<main class="main">

    <div class="header">
        <h1>Kelola Produk</h1>
        <p>Tambahkan dan atur menu makanan serta minuman.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert">
            <?= htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <div class="content">

        <!-- FORM TAMBAH PRODUK -->
        <div class="card">

            <h2>Tambah Produk</h2>

            <?php if (mysqli_num_rows($kantin_result) > 0): ?>

                <form method="POST" enctype="multipart/form-data">

                    <label>Pilih Kantin</label>

                    <select name="kantin_id" required>
                        <option value="">-- Pilih Kantin --</option>

                        <?php while ($kantin = mysqli_fetch_assoc($kantin_result)): ?>

                            <option value="<?= $kantin['id']; ?>">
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
                        placeholder="Contoh: Nasi Goreng"
                        required
                    >

                    <label>Kategori</label>
                    <select name="kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <option value="Makanan">Makanan</option>
                        <option value="Minuman">Minuman</option>
                        <option value="Snack">Snack</option>
                    </select>

                    <label>Harga</label>
                    <input
                        type="number"
                        name="harga"
                        min="1"
                        placeholder="Contoh: 15000"
                        required
                    >

                    <label>Stok</label>
                    <input
                        type="number"
                        name="stok"
                        min="0"
                        placeholder="Jumlah stok"
                        required
                    >

                    <label>Foto Produk</label>
                    <input
                        type="file"
                        name="gambar"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <label>Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        placeholder="Deskripsi makanan atau minuman..."
                    ></textarea>

                    <button type="submit" name="tambah" class="btn-tambah">
                        + Tambahkan Produk
                    </button>

                </form>

            <?php else: ?>

                <p>
                    Tambahkan kampus dan kantin terlebih dahulu.
                </p>

            <?php endif; ?>

        </div>

        <!-- DAFTAR PRODUK -->
        <div class="card">

            <h2>Daftar Produk</h2>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Kantin</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td>
                                    <?php if (!empty($row['gambar'])): ?>
                                        <img
                                            src="../assets/images/produk/<?= htmlspecialchars($row['gambar']); ?>"
                                            class="foto"
                                            alt="Foto produk"
                                        >
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($row['nama_produk']); ?>
                                    </strong>
                                    <br>
                                    <small>
                                        <?= htmlspecialchars($row['nama_kampus'] ?? '-'); ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['kategori'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_kantin'] ?? '-'); ?>
                                </td>

                                <td class="harga">
                                    Rp<?= number_format($row['harga'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <?= (int) $row['stok']; ?>
                                </td>

                                <td>

                                    <div class="aksi">

                                        <a href="edit_produk.php?id=<?= $row['id']; ?>">
                                            <button type="button" class="btn-edit">
                                                Edit
                                            </button>
                                        </a>

                                        <form method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus produk ini?')">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= $row['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus"
                                                class="btn-hapus"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" style="text-align:center;">
                                Belum ada produk.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</main>

</body>
</html>