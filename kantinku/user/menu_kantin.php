<?php
session_start();
include "../config/database.php";

// Mengecek ID kantin dari URL
if (!isset($_GET['kantin_id']) || !is_numeric($_GET['kantin_id'])) {
    header("Location: beranda.php");
    exit;
}

$kantin_id = (int) $_GET['kantin_id'];

// Mengambil informasi kantin dan kampus
$stmt = mysqli_prepare(
    $conn,
    "SELECT kantin.*, kampus.nama_kampus
     FROM kantin
     JOIN kampus ON kantin.kampus_id = kampus.id
     WHERE kantin.id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $kantin_id);
mysqli_stmt_execute($stmt);

$hasil_kantin = mysqli_stmt_get_result($stmt);
$kantin = mysqli_fetch_assoc($hasil_kantin);

if (!$kantin) {
    die("Kantin tidak ditemukan.");
}

// Mengambil produk milik kantin yang dipilih
$stmt_produk = mysqli_prepare(
    $conn,
    "SELECT * FROM produk
     WHERE kantin_id = ?
     ORDER BY id DESC"
);

mysqli_stmt_bind_param($stmt_produk, "i", $kantin_id);
mysqli_stmt_execute($stmt_produk);

$produk = mysqli_stmt_get_result($stmt_produk);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($kantin['nama_kantin']); ?> - KantinKu</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">

    <div class="logo">Kantin<span>Ku.</span></div>

    <div class="nav-menu">
        <a href="beranda.php">Beranda</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="riwayat.php">Riwayat</a>
        <a href="../login.php" class="admin-btn">Login Admin</a>
    </div>

</nav>

<!-- HEADER KANTIN -->
<section class="menu-hero">

    <div class="menu-hero-content">

        <a href="daftar_kantin.php?kampus_id=<?= $kantin['kampus_id']; ?>"
           class="back-link">
            ← Kembali ke Daftar Kantin
        </a>

        <span class="section-label">EXPLORE THE MENU</span>

        <h1>
            <?= htmlspecialchars($kantin['nama_kantin']); ?>
        </h1>

        <p>
            <?= htmlspecialchars($kantin['nama_kampus']); ?>
            · <?= htmlspecialchars($kantin['lokasi']); ?>
        </p>

        <span class="menu-open">
            ● <?= htmlspecialchars(ucfirst($kantin['status'])); ?>
        </span>

    </div>

</section>

<!-- DAFTAR PRODUK -->
<section class="menu-section">

    <div class="section-heading">

        <div>
            <span class="section-label">FRESH FROM THE CANTEEN</span>
            <h2>Menu Pilihan</h2>
            <p>Pilih makanan dan minuman favoritmu.</p>
        </div>

    </div>

    <div class="product-grid">

        <?php if (mysqli_num_rows($produk) > 0): ?>

            <?php while ($item = mysqli_fetch_assoc($produk)): ?>

                <div class="product-card">

                    <div class="product-image">

                        <?php if (!empty($item['gambar'])): ?>

                            <img
                                src="../assets/images/produk/<?= htmlspecialchars($item['gambar']); ?>"
                                alt="<?= htmlspecialchars($item['nama_produk']); ?>"
                            >

                        <?php else: ?>

                            <div class="product-placeholder">🍽️</div>

                        <?php endif; ?>

                    </div>

                    <div class="product-info">

                        <span class="product-category">
                            <?= htmlspecialchars($item['kategori']); ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($item['nama_produk']); ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($item['deskripsi']); ?>
                        </p>

                        <div class="product-bottom">

                            <div>
                                <strong>
                                    Rp <?= number_format($item['harga'], 0, ',', '.'); ?>
                                </strong>

                                <small>
                                    Stok: <?= (int) $item['stok']; ?>
                                </small>
                            </div>

                            <?php if ($item['stok'] > 0 && $kantin['status'] === 'buka'): ?>

                                <form action="../proses/tambah_keranjang.php" method="POST">

                                    <input
                                        type="hidden"
                                        name="produk_id"
                                        value="<?= $item['id']; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="jumlah"
                                        value="1"
                                    >

                                    <button type="submit" class="add-cart">
                                        +
                                    </button>

                                </form>

                            <?php else: ?>

                                <button class="add-cart disabled" disabled>
                                    -
                                </button>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty-menu">

                <div>🍽️</div>

                <h3>Menu Belum Tersedia</h3>

                <p>
                    Belum ada produk yang ditambahkan
                    oleh kantin ini.
                </p>

            </div>

        <?php endif; ?>

    </div>

</section>

<footer class="footer">

    <h3>Kantin<span>Ku.</span></h3>

    <p>Temukan makanan favoritmu di sekitar kampus.</p>

    <small>© 2026 KantinKu. All Rights Reserved.</small>

</footer>

</body>
</html>