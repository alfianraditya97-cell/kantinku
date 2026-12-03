<?php
session_start();
include "../config/database.php";

// ID SESSION PEMBELI
$session_id = $_SESSION['cart_id'] ?? session_id();

// AMBIL DATA PESANAN
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        pesanan.*,
        pembayaran.metode_pembayaran,
        pembayaran.status_pembayaran
     FROM pesanan
     LEFT JOIN pembayaran
        ON pembayaran.pesanan_id = pesanan.id
     WHERE pesanan.session_id = ?
     ORDER BY pesanan.tanggal DESC"
);

mysqli_stmt_bind_param($stmt, "s", $session_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Riwayat Pesanan | KantinKu</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f7f7f5;
    color: #172033;
}

/* NAVBAR */

.navbar {
    background: #111827;
    padding: 20px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    color: #f59e0b;
    font-size: 25px;
    font-weight: bold;
}

.navbar a {
    color: white;
    text-decoration: none;
    margin-left: 25px;
    font-size: 14px;
}

.navbar a:hover {
    color: #f59e0b;
}

/* HEADER */

.header {
    padding: 55px 7% 35px;
}

.header h1 {
    font-size: 34px;
    margin-bottom: 10px;
}

.header p {
    color: #777;
}

/* CONTAINER */

.container {
    padding: 0 7% 60px;
}

/* PESANAN */

.order-card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    margin-bottom: 22px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.order-header {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
    border-bottom: 1px solid #eee;
    padding-bottom: 18px;
    margin-bottom: 20px;
}

.order-number {
    font-weight: bold;
    font-size: 17px;
}

.order-date {
    color: #888;
    font-size: 13px;
    margin-top: 7px;
}

/* STATUS */

.badge {
    display: inline-block;
    padding: 8px 13px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: bold;
}

.menunggu {
    background: #fff1cc;
    color: #a66a00;
}

.diproses {
    background: #dbeafe;
    color: #1d4ed8;
}

.selesai {
    background: #dcfce7;
    color: #15803d;
}

.dibatalkan {
    background: #fee2e2;
    color: #b91c1c;
}

.berhasil {
    background: #dcfce7;
    color: #15803d;
}

.belum_bayar {
    background: #fff1cc;
    color: #a66a00;
}

/* PRODUK */

.product-list {
    margin-bottom: 20px;
}

.product-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px solid #f1f1f1;
}

.product-name {
    font-weight: bold;
}

.product-info {
    color: #888;
    font-size: 13px;
    margin-top: 5px;
}

.product-price {
    font-weight: bold;
    color: #e87932;
}

/* FOOTER PESANAN */

.order-footer {
    border-top: 1px solid #eee;
    padding-top: 20px;
    display: flex;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.payment-info {
    line-height: 1.8;
    font-size: 13px;
    color: #666;
}

.total {
    text-align: right;
}

.total small {
    color: #888;
}

.total h2 {
    color: #e87932;
    margin-top: 5px;
}

/* EMPTY */

.empty {
    background: white;
    padding: 65px 20px;
    text-align: center;
    border-radius: 16px;
}

.empty h2 {
    margin-bottom: 12px;
}

.empty p {
    color: #888;
    margin-bottom: 25px;
}

.btn {
    display: inline-block;
    background: #f59e0b;
    color: white;
    padding: 13px 22px;
    border-radius: 9px;
    text-decoration: none;
    font-weight: bold;
}

/* RESPONSIVE */

@media(max-width: 600px) {

    .navbar {
        flex-direction: column;
        gap: 18px;
    }

    .navbar a {
        margin: 0 8px;
    }

    .header h1 {
        font-size: 27px;
    }

    .order-card {
        padding: 18px;
    }

    .total {
        text-align: left;
    }

}

</style>

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar">

    <div class="logo">KantinKu.</div>

    <div>
        <a href="beranda.php">Beranda</a>
        <a href="keranjang.php">Keranjang</a>
        <a href="riwayat.php">Riwayat</a>
    </div>

</nav>

<!-- HEADER -->

<section class="header">

    <h1>Riwayat Pesanan</h1>

    <p>
        Pantau semua pesanan dan status pembayaran kamu di sini.
    </p>

</section>

<!-- DAFTAR PESANAN -->

<main class="container">

<?php if (mysqli_num_rows($result) > 0): ?>

    <?php while ($order = mysqli_fetch_assoc($result)): ?>

        <?php

        $pesanan_id = (int) $order['id'];

        // AMBIL DETAIL PRODUK
        $stmt_detail = mysqli_prepare(
            $conn,
            "SELECT
                detail_pesanan.jumlah,
                detail_pesanan.harga,
                produk.nama_produk
             FROM detail_pesanan
             LEFT JOIN produk
                ON produk.id = detail_pesanan.produk_id
             WHERE detail_pesanan.pesanan_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt_detail,
            "i",
            $pesanan_id
        );

        mysqli_stmt_execute($stmt_detail);

        $detail = mysqli_stmt_get_result($stmt_detail);

        ?>

        <div class="order-card">

            <div class="order-header">

                <div>

                    <div class="order-number">
                        Pesanan #<?= $order['id']; ?>
                    </div>

                    <div class="order-date">

                        <?= date(
                            'd M Y, H:i',
                            strtotime($order['tanggal'])
                        ); ?>

                    </div>

                </div>

                <div>

                    <span class="badge <?= htmlspecialchars($order['status']); ?>">

                        <?= htmlspecialchars(
                            ucfirst($order['status'])
                        ); ?>

                    </span>

                </div>

            </div>

            <!-- DETAIL PRODUK -->

            <div class="product-list">

                <?php while ($item = mysqli_fetch_assoc($detail)): ?>

                    <div class="product-item">

                        <div>

                            <div class="product-name">

                                <?= htmlspecialchars(
                                    $item['nama_produk'] ?? 'Produk tidak tersedia'
                                ); ?>

                            </div>

                            <div class="product-info">

                                <?= (int) $item['jumlah']; ?> x
                                Rp<?= number_format(
                                    $item['harga'],
                                    0,
                                    ',',
                                    '.'
                                ); ?>

                            </div>

                        </div>

                        <div class="product-price">

                            Rp<?= number_format(
                                $item['harga'] * $item['jumlah'],
                                0,
                                ',',
                                '.'
                            ); ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

            <!-- INFORMASI PEMBAYARAN -->

            <div class="order-footer">

                <div class="payment-info">

                    <strong>Metode Pembayaran</strong>

                    <br>

                    <?= htmlspecialchars(
                        $order['metode_pembayaran'] ?? '-'
                    ); ?>

                    <br><br>

                    <strong>Status Pembayaran</strong>

                    <br>

                    <?php
                    $status_bayar = $order['status_pembayaran'] ?? 'belum_bayar';
                    ?>

                    <span class="badge <?= htmlspecialchars($status_bayar); ?>">

                        <?= htmlspecialchars(
                            ucfirst(str_replace('_', ' ', $status_bayar))
                        ); ?>

                    </span>

                </div>

                <div class="total">

                    <small>Total Pembayaran</small>

                    <h2>
                        Rp<?= number_format(
                            $order['total_harga'],
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

            </div>

        </div>

    <?php endwhile; ?>

<?php else: ?>

    <div class="empty">

        <h2>Belum Ada Pesanan</h2>

        <p>
            Kamu belum memiliki riwayat pesanan.
            Yuk, cari makanan favoritmu!
        </p>

        <a href="beranda.php" class="btn">
            Mulai Belanja
        </a>

    </div>

<?php endif; ?>

</main>

</body>
</html>