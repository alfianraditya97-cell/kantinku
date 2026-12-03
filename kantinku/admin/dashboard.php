<?php
include "../config/database.php";
include "auth.php";

// Menghitung total produk
$query_produk = mysqli_query($conn, "SELECT COUNT(*) AS total FROM produk");
$total_produk = mysqli_fetch_assoc($query_produk)['total'];

// Menghitung total pesanan
$query_pesanan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pesanan");
$total_pesanan = mysqli_fetch_assoc($query_pesanan)['total'];

// Menghitung total kampus
$query_kampus = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kampus");
$total_kampus = mysqli_fetch_assoc($query_kampus)['total'];

// Menghitung total kantin
$query_kantin = mysqli_query($conn, "SELECT COUNT(*) AS total FROM kantin");
$total_kantin = mysqli_fetch_assoc($query_kantin)['total'];

// Menghitung pendapatan dari pembayaran berhasil
$query_pendapatan = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah_bayar), 0) AS total
    FROM pembayaran
    WHERE status_pembayaran = 'berhasil'
");

$total_pendapatan = mysqli_fetch_assoc($query_pendapatan)['total'];

// Mengambil pesanan terbaru
$query_terbaru = mysqli_query($conn, "
    SELECT
        p.id,
        p.nama_pembeli,
        p.tanggal,
        p.total_harga,
        p.status
    FROM pesanan p
    ORDER BY p.tanggal DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | KantinKu</title>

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
            background: #111827;
            position: fixed;
            left: 0;
            top: 0;
            padding: 30px 20px;
            color: white;
        }

        .logo {
            font-size: 27px;
            font-weight: bold;
            color: #f59e0b;
            margin-bottom: 45px;
        }

        .menu-title {
            color: #8992a3;
            font-size: 11px;
            margin-bottom: 15px;
            letter-spacing: 2px;
        }

        .menu a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 8px;
            transition: .3s;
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

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            gap: 15px;
        }

        .topbar h1 {
            font-size: 27px;
        }

        .admin-info {
            background: white;
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 14px;
        }

        .welcome {
            background: #172033;
            color: white;
            padding: 30px;
            border-radius: 18px;
            margin-bottom: 30px;
        }

        .welcome h2 {
            margin-bottom: 10px;
        }

        .welcome p {
            color: #cbd5e1;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .stat-card p {
            color: #777;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .stat-card h2 {
            font-size: 28px;
            color: #172033;
        }

        .stat-card.orange {
            border-left: 5px solid #f59e0b;
        }

        .stat-card.blue {
            border-left: 5px solid #3b82f6;
        }

        .stat-card.green {
            border-left: 5px solid #10b981;
        }

        .table-container {
            background: white;
            padding: 25px;
            border-radius: 16px;
            overflow-x: auto;
        }

        .table-container h2 {
            margin-bottom: 22px;
            font-size: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        th {
            color: #777;
            background: #fafafa;
        }

        .status {
            background: #fff1d6;
            color: #b7791f;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        @media(max-width: 900px) {
            .sidebar {
                width: 200px;
            }

            .main {
                margin-left: 200px;
                padding: 20px;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 600px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .logo {
                margin-bottom: 20px;
            }

            .main {
                margin-left: 0;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">KantinKu.</div>

    <p class="menu-title">MENU UTAMA</p>

    <nav class="menu">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="kampus.php">Kelola Kampus</a>
        <a href="kantin.php">Kelola Kantin</a>
        <a href="produk.php">Kelola Produk</a>
        <a href="pesanan.php">Kelola Pesanan</a>
        <a href="logout.php">Logout</a>
    </nav>

</aside>

<main class="main">

    <div class="topbar">

        <h1>Dashboard</h1>

        <div class="admin-info">
            Admin: <?= htmlspecialchars($_SESSION['admin_nama']); ?>
        </div>

    </div>

    <section class="welcome">
        <h2>Selamat Datang di KantinKu!</h2>
        <p>
            Kelola seluruh aktivitas kantin melalui dashboard admin.
        </p>
    </section>

    <section class="stats">

        <div class="stat-card orange">
            <p>Total Produk</p>
            <h2><?= $total_produk; ?></h2>
        </div>

        <div class="stat-card blue">
            <p>Total Pesanan</p>
            <h2><?= $total_pesanan; ?></h2>
        </div>

        <div class="stat-card green">
            <p>Total Kampus</p>
            <h2><?= $total_kampus; ?></h2>
        </div>

        <div class="stat-card orange">
            <p>Total Kantin</p>
            <h2><?= $total_kantin; ?></h2>
        </div>

        <div class="stat-card green">
            <p>Total Pendapatan</p>
            <h2 style="font-size:22px;">
                Rp<?= number_format($total_pendapatan, 0, ',', '.'); ?>
            </h2>
        </div>

    </section>

    <section class="table-container">

        <h2>Pesanan Terbaru</h2>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Pembeli</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($query_terbaru) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($query_terbaru)): ?>

                        <tr>
                            <td>#<?= $row['id']; ?></td>

                            <td>
                                <?= htmlspecialchars($row['nama_pembeli']); ?>
                            </td>

                            <td>
                                <?= date('d/m/Y H:i', strtotime($row['tanggal'])); ?>
                            </td>

                            <td>
                                Rp<?= number_format($row['total_harga'], 0, ',', '.'); ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= htmlspecialchars(ucfirst($row['status'])); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" style="text-align:center;">
                            Belum ada pesanan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

</main>

</body>
</html>