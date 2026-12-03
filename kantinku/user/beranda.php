<?php
session_start();
include "../config/database.php";

// Mengambil daftar kampus dari database
$query = mysqli_query($conn, "SELECT * FROM kampus ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KantinKu - Pilih Kampus</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">Kantin<span>Ku.</span></div>

    <div class="nav-menu">
        <a href="beranda.php" class="active">Beranda</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="riwayat.php">Riwayat</a>
        <a href="../login.php" class="admin-btn">Login Admin</a>
    </div>
</nav>

<!-- HERO -->
<section class="campus-hero">
    <div class="hero-content">
        <span class="hero-label">YOUR CAMPUS FOOD MARKETPLACE</span>

        <h1>
            Lapar di Kampus?<br>
            <span>Pesan Aja di KantinKu.</span>
        </h1>

        <p>
            Temukan berbagai pilihan makanan dan minuman
            dari kantin kampus favoritmu.
        </p>

        <a href="#pilih-kampus" class="hero-button">
            Jelajahi Kantin
        </a>
    </div>

    <div class="hero-decoration">
        <div class="food-circle">🍜</div>
        <div class="food-small">🍔</div>
        <div class="food-small second">🥤</div>
    </div>
</section>

<!-- PILIH KAMPUS -->
<section class="campus-section" id="pilih-kampus">

    <div class="section-heading">
        <div>
            <span class="section-label">EXPLORE YOUR CAMPUS</span>
            <h2>Pilih Kampusmu</h2>
            <p>Mau cari makanan di kampus mana hari ini?</p>
        </div>
    </div>

    <div class="campus-grid">

        <?php if (mysqli_num_rows($query) > 0): ?>

            <?php while ($kampus = mysqli_fetch_assoc($query)): ?>

                <a href="daftar_kantin.php?kampus_id=<?= $kampus['id']; ?>"
                   class="campus-card">

                    <div class="campus-image">

                        <?php if (!empty($kampus['gambar'])): ?>
                            <img src="../assets/images/kampus/<?= htmlspecialchars($kampus['gambar']); ?>"
                                 alt="<?= htmlspecialchars($kampus['nama_kampus']); ?>">
                        <?php else: ?>
                            <div class="campus-placeholder">🏫</div>
                        <?php endif; ?>

                        <span class="campus-badge">KAMPUS</span>
                    </div>

                    <div class="campus-info">
                        <span class="campus-location">
                            📍 <?= htmlspecialchars($kampus['lokasi']); ?>
                        </span>

                        <h3><?= htmlspecialchars($kampus['nama_kampus']); ?></h3>

                        <p>
                            <?= htmlspecialchars($kampus['deskripsi']); ?>
                        </p>

                        <div class="campus-link">
                            Lihat Kantin <span>→</span>
                        </div>
                    </div>

                </a>

            <?php endwhile; ?>

        <?php else: ?>

            <p>Belum ada kampus yang tersedia.</p>

        <?php endif; ?>

    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <h3>Kantin<span>Ku.</span></h3>
    <p>Temukan makanan favoritmu di sekitar kampus.</p>
    <small>© 2026 KantinKu. All Rights Reserved.</small>
</footer>

</body>
</html>