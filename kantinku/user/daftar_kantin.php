<?php
session_start();
include "../config/database.php";

// Mengambil ID kampus dari URL
if (!isset($_GET['kampus_id']) || !is_numeric($_GET['kampus_id'])) {
    header("Location: beranda.php");
    exit;
}

$kampus_id = (int) $_GET['kampus_id'];

// Mengambil informasi kampus
$stmt = mysqli_prepare($conn, "SELECT * FROM kampus WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $kampus_id);
mysqli_stmt_execute($stmt);

$hasil_kampus = mysqli_stmt_get_result($stmt);
$kampus = mysqli_fetch_assoc($hasil_kampus);

if (!$kampus) {
    die("Kampus tidak ditemukan.");
}

// Mengambil daftar kantin berdasarkan kampus
$stmt_kantin = mysqli_prepare(
    $conn,
    "SELECT * FROM kantin WHERE kampus_id = ? ORDER BY id DESC"
);

mysqli_stmt_bind_param($stmt_kantin, "i", $kampus_id);
mysqli_stmt_execute($stmt_kantin);

$daftar_kantin = mysqli_stmt_get_result($stmt_kantin);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kantin <?= htmlspecialchars($kampus['nama_kampus']); ?> - KantinKu</title>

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

<!-- HEADER KAMPUS -->
<section class="kantin-hero">

    <div>
        <a href="beranda.php" class="back-link">
            ← Kembali ke Pilihan Kampus
        </a>

        <span class="section-label">EXPLORE CAMPUS CANTEEN</span>

        <h1>
            Kantin di <span><?= htmlspecialchars($kampus['nama_kampus']); ?></span>
        </h1>

        <p>
            Pilih kantin favoritmu dan temukan berbagai
            makanan serta minuman yang tersedia.
        </p>
    </div>

</section>

<!-- DAFTAR KANTIN -->
<section class="kantin-section">

    <div class="section-heading">
        <div>
            <span class="section-label">FIND YOUR FAVORITE</span>
            <h2>Pilihan Kantin</h2>
            <p>Temukan kantin yang ingin kamu kunjungi.</p>
        </div>
    </div>

    <div class="kantin-grid">

        <?php if (mysqli_num_rows($daftar_kantin) > 0): ?>

            <?php while ($kantin = mysqli_fetch_assoc($daftar_kantin)): ?>

                <a href="menu_kantin.php?kantin_id=<?= $kantin['id']; ?>"
                   class="kantin-card">

                    <div class="kantin-image">

                        <?php if (!empty($kantin['gambar'])): ?>

                            <img
                                src="../assets/images/kantin/<?= htmlspecialchars($kantin['gambar']); ?>"
                                alt="<?= htmlspecialchars($kantin['nama_kantin']); ?>"
                            >

                        <?php else: ?>

                            <div class="kantin-placeholder">🍽️</div>

                        <?php endif; ?>

                        <span class="kantin-status">
                            <?= htmlspecialchars(ucfirst($kantin['status'])); ?>
                        </span>

                    </div>

                    <div class="kantin-info">

                        <span class="kantin-location">
                            📍 <?= htmlspecialchars($kantin['lokasi']); ?>
                        </span>

                        <h3><?= htmlspecialchars($kantin['nama_kantin']); ?></h3>

                        <p>
                            <?= htmlspecialchars($kantin['deskripsi']); ?>
                        </p>

                        <div class="kantin-link">
                            Lihat Menu <span>→</span>
                        </div>

                    </div>

                </a>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty-kantin">
                <div>🏪</div>
                <h3>Belum Ada Kantin</h3>
                <p>Belum ada kantin yang terdaftar di kampus ini.</p>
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