<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['pesanan_terakhir'])) {
    header("Location: beranda.php");
    exit;
}

$pesanan_id = (int) $_SESSION['pesanan_terakhir'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        pesanan.*,
        pembayaran.metode_pembayaran,
        pembayaran.status_pembayaran
     FROM pesanan
     JOIN pembayaran ON pesanan.id = pembayaran.pesanan_id
     WHERE pesanan.id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $pesanan_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($result);

if (!$pesanan) {
    header("Location: beranda.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pesanan Berhasil | KantinKu</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .success-container {
            max-width: 600px;
            margin: 70px auto;
            padding: 20px;
        }

        .success-card {
            background: white;
            padding: 40px;
            border-radius: 22px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        }

        .success-icon {
            font-size: 65px;
            margin-bottom: 15px;
        }

        .success-card h1 {
            color: #17233c;
        }

        .order-info {
            background: #f7f7f5;
            padding: 20px;
            border-radius: 14px;
            margin-top: 25px;
            text-align: left;
        }

        .order-info p {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin: 14px 0;
        }

        .success-button {
            display: block;
            background: #e87932;
            color: white;
            text-decoration: none;
            padding: 15px;
            border-radius: 12px;
            margin-top: 25px;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="success-container">

    <div class="success-card">

        <div class="success-icon">🎉</div>

        <h1>Pesanan Berhasil!</h1>

        <p>Terima kasih sudah memesan melalui KantinKu.</p>

        <div class="order-info">

            <p>
                <span>Nomor Pesanan</span>
                <strong>#<?= $pesanan['id'] ?></strong>
            </p>

            <p>
                <span>Nama Pembeli</span>
                <strong><?= htmlspecialchars($pesanan['nama_pembeli']) ?></strong>
            </p>

            <p>
                <span>Total Pembayaran</span>
                <strong>
                    Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?>
                </strong>
            </p>

            <p>
                <span>Metode Pembayaran</span>
                <strong>
                    <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
                </strong>
            </p>

            <p>
                <span>Status Pesanan</span>
                <strong><?= htmlspecialchars($pesanan['status']) ?></strong>
            </p>

            <p>
                <span>Status Pembayaran</span>
                <strong>
                    <?= htmlspecialchars($pesanan['status_pembayaran']) ?>
                </strong>
            </p>

        </div>

        <a href="beranda.php" class="success-button">
            Kembali ke Beranda
        </a>

    </div>

</div>

</body>
</html>