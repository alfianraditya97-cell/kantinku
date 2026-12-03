<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['cart_id'])) {
    header("Location: beranda.php");
    exit;
}

$session_id = $_SESSION['cart_id'];

$query = "
    SELECT
        keranjang.jumlah,
        produk.id AS produk_id,
        produk.nama_produk,
        produk.harga,
        produk.gambar,
        produk.stok,
        kantin.nama_kantin,
        kantin.status AS status_kantin,
        kantin.id AS kantin_id
    FROM keranjang
    JOIN produk ON keranjang.produk_id = produk.id
    JOIN kantin ON produk.kantin_id = kantin.id
    WHERE keranjang.session_id = ?
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $session_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$items = [];
$total = 0;
$kantin_id = null;
$nama_kantin = null;
$error = "";

while ($row = mysqli_fetch_assoc($result)) {

    if ($kantin_id === null) {
        $kantin_id = (int) $row['kantin_id'];
        $nama_kantin = $row['nama_kantin'];
    }

    $items[] = $row;
    $total += $row['harga'] * $row['jumlah'];

    if ($row['status_kantin'] !== 'buka') {
        $error = "Kantin sedang tutup. Pesanan belum bisa dibuat.";
    }

    if ($row['stok'] < $row['jumlah']) {
        $error = "Stok salah satu produk tidak mencukupi.";
    }
}

if (empty($items)) {
    header("Location: keranjang.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pembayaran | KantinKu</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .payment-container {
            max-width: 1100px;
            margin: 45px auto;
            padding: 20px;
        }

        .payment-title {
            margin-bottom: 30px;
        }

        .payment-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 25px;
            align-items: start;
        }

        .payment-card {
            background: white;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
        }

        .payment-card h2 {
            margin-bottom: 20px;
        }

        .payment-input {
            margin-bottom: 20px;
        }

        .payment-input label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .payment-input input,
        .payment-input select {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 10px;
            box-sizing: border-box;
        }

        .payment-item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 13px 0;
            border-bottom: 1px solid #eee;
        }

        .payment-total {
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #eee;
            padding-top: 20px;
            margin-top: 20px;
            font-size: 20px;
            font-weight: bold;
            color: #e87932;
        }

        .payment-button {
            width: 100%;
            padding: 15px;
            background: #e87932;
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }

        .payment-button:hover {
            background: #cf6423;
        }

        .payment-alert {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #17233c;
            text-decoration: none;
        }

        @media(max-width: 800px) {
            .payment-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="payment-container">

    <a href="keranjang.php" class="back-link">
        ← Kembali ke Keranjang
    </a>

    <div class="payment-title">
        <h1>Pembayaran</h1>
        <p>Lengkapi informasi pesananmu.</p>
    </div>

    <?php if (isset($_SESSION['pesan_keranjang'])): ?>
    <div class="payment-alert">
        <?= htmlspecialchars($_SESSION['pesan_keranjang']) ?>
    </div>
    <?php unset($_SESSION['pesan_keranjang']); ?>
<?php endif; ?>

    <?php if ($error): ?>
        <div class="payment-alert">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="payment-layout">

        <div class="payment-card">

            <h2>Informasi Pembeli</h2>

            <form action="../proses/checkout.php" method="POST">

                <div class="payment-input">
                    <label>Nama Pembeli</label>

                    <input
                        type="text"
                        name="nama_pembeli"
                        placeholder="Masukkan nama kamu"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="payment-input">
                    <label>Metode Pembayaran</label>

                    <select name="metode_pembayaran" required>

                        <option value="">Pilih Pembayaran</option>

                        <option value="Tunai di Kasir">
                            Tunai di Kasir
                        </option>

                        <option value="QRIS">
                            QRIS
                        </option>

                    </select>
                </div>

                <button
                    type="submit"
                    class="payment-button"
                    <?= $error ? 'disabled' : '' ?>
                >
                    Buat Pesanan
                </button>

            </form>

        </div>

        <div class="payment-card">

            <h2>Ringkasan Pesanan</h2>

            <p>
                Kantin:
                <strong><?= htmlspecialchars($nama_kantin) ?></strong>
            </p>

            <?php foreach ($items as $item): ?>

                <div class="payment-item">

                    <div>
                        <?= htmlspecialchars($item['nama_produk']) ?>
                        <br>
                        <small><?= (int) $item['jumlah'] ?> item</small>
                    </div>

                    <strong>
                        Rp <?= number_format(
                            $item['harga'] * $item['jumlah'],
                            0,
                            ',',
                            '.'
                        ) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="payment-total">

                <span>Total</span>

                <span>
                    Rp <?= number_format($total, 0, ',', '.') ?>
                </span>

            </div>

        </div>

    </div>

</div>

</body>
</html>