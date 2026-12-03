<?php
include "../config/database.php";
include "auth.php";

$pesan = "";

// PROSES UPDATE STATUS PESANAN
if (isset($_POST['update_status'])) {

    $id = (int) $_POST['pesanan_id'];
    $status = $_POST['status'];

    $status_valid = [
        'menunggu',
        'diproses',
        'selesai',
        'dibatalkan'
    ];

    if (in_array($status, $status_valid, true)) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pesanan SET status = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "si", $status, $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: pesanan.php?pesan=berhasil");
            exit;
        } else {
            $pesan = "Gagal memperbarui status pesanan.";
        }

    } else {
        $pesan = "Status pesanan tidak valid.";
    }
}

// NOTIFIKASI
if (isset($_GET['pesan']) && $_GET['pesan'] == 'berhasil') {
    $pesan = "Status pesanan berhasil diperbarui!";
}

// AMBIL DATA PESANAN
$result = mysqli_query(
    $conn,
    "SELECT
        pesanan.*,
        pembayaran.metode_pembayaran,
        pembayaran.status_pembayaran
     FROM pesanan
     LEFT JOIN pembayaran
        ON pembayaran.pesanan_id = pesanan.id
     ORDER BY pesanan.tanggal DESC"
);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Pesanan | KantinKu</title>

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

/* SIDEBAR */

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

/* MAIN */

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

/* CARD */

.card {
    background: white;
    padding: 25px;
    border-radius: 17px;
    box-shadow: 0 5px 20px rgba(0,0,0,.03);
}

.card h2 {
    margin-bottom: 20px;
    font-size: 20px;
}

/* ALERT */

.alert {
    background: #fff2d9;
    color: #9a6200;
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 20px;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
    vertical-align: top;
    font-size: 13px;
}

th {
    background: #fafafa;
    color: #777;
}

/* DETAIL */

.detail {
    line-height: 1.8;
}

.detail small {
    color: #888;
}

/* STATUS */

.badge {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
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

/* FORM */

select {
    padding: 9px;
    border: 1px solid #ddd;
    border-radius: 7px;
    margin-bottom: 8px;
    width: 130px;
}

button {
    border: none;
    padding: 10px 13px;
    border-radius: 7px;
    background: #f59e0b;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #d97706;
}

.harga {
    color: #e87932;
    font-weight: bold;
}

.kosong {
    text-align: center;
    padding: 30px;
    color: #888;
}

/* RESPONSIVE */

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

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="logo">KantinKu.</div>

    <p class="menu-title">MENU UTAMA</p>

    <nav class="menu">

        <a href="dashboard.php">Dashboard</a>

        <a href="kampus.php">Kelola Kampus</a>

        <a href="kantin.php">Kelola Kantin</a>

        <a href="produk.php">Kelola Produk</a>

        <a href="pesanan.php" class="active">Kelola Pesanan</a>

        <a href="logout.php">Logout</a>

    </nav>

</aside>

<!-- MAIN CONTENT -->

<main class="main">

    <div class="header">

        <h1>Kelola Pesanan</h1>

        <p>
            Pantau pesanan pembeli dan atur status pemesanannya.
        </p>

    </div>

    <?php if ($pesan): ?>

        <div class="alert">
            <?= htmlspecialchars($pesan); ?>
        </div>

    <?php endif; ?>

    <div class="card">

        <h2>Daftar Pesanan Masuk</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Pembeli</th>
                        <th>Tanggal</th>
                        <th>Detail Pesanan</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status Pesanan</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <?php

                        // AMBIL DETAIL PRODUK
                        $pesanan_id = (int) $row['id'];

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

                        <tr>

                            <td>
                                #<?= $row['id']; ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($row['nama_pembeli']); ?>
                                </strong>
                            </td>

                            <td>
                                <?= date(
                                    'd M Y H:i',
                                    strtotime($row['tanggal'])
                                ); ?>
                            </td>

                            <td class="detail">

                                <?php if (mysqli_num_rows($detail) > 0): ?>

                                    <?php while ($item = mysqli_fetch_assoc($detail)): ?>

                                        <?= htmlspecialchars($item['nama_produk'] ?? 'Produk tidak tersedia'); ?>

                                        <br>

                                        <small>
                                            <?= (int) $item['jumlah']; ?>
                                            x Rp<?= number_format($item['harga'], 0, ',', '.'); ?>
                                        </small>

                                        <br>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    Tidak ada detail produk.

                                <?php endif; ?>

                            </td>

                            <td class="harga">
                                Rp<?= number_format($row['total_harga'], 0, ',', '.'); ?>
                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $row['metode_pembayaran'] ?? '-'
                                ); ?>

                                <br><br>

                                <span class="badge <?= htmlspecialchars($row['status_pembayaran'] ?? 'belum_bayar'); ?>">

                                    <?= htmlspecialchars(
                                        ucfirst(str_replace(
                                            '_',
                                            ' ',
                                            $row['status_pembayaran'] ?? 'belum_bayar'
                                        ))
                                    ); ?>

                                </span>

                            </td>

                            <td>

                                <span class="badge <?= htmlspecialchars($row['status']); ?>">

                                    <?= htmlspecialchars(ucfirst($row['status'])); ?>

                                </span>

                            </td>

                            <td>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="pesanan_id"
                                        value="<?= $row['id']; ?>"
                                    >

                                    <select name="status" required>

                                        <option value="menunggu"
                                            <?= $row['status'] == 'menunggu' ? 'selected' : ''; ?>>
                                            Menunggu
                                        </option>

                                        <option value="diproses"
                                            <?= $row['status'] == 'diproses' ? 'selected' : ''; ?>>
                                            Diproses
                                        </option>

                                        <option value="selesai"
                                            <?= $row['status'] == 'selesai' ? 'selected' : ''; ?>>
                                            Selesai
                                        </option>

                                        <option value="dibatalkan"
                                            <?= $row['status'] == 'dibatalkan' ? 'selected' : ''; ?>>
                                            Dibatalkan
                                        </option>

                                    </select>

                                    <button
                                        type="submit"
                                        name="update_status"
                                    >
                                        Simpan
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" class="kosong">
                            Belum ada pesanan masuk.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

</body>
</html>