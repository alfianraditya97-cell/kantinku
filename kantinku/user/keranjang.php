<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['cart_id'])) {
    $_SESSION['cart_id'] = session_id();
}

$session_id = $_SESSION['cart_id'];

// Mengambil data keranjang
$query = "
    SELECT
        keranjang.id AS keranjang_id,
        keranjang.jumlah,
        produk.id AS produk_id,
        produk.nama_produk,
        produk.harga,
        produk.gambar,
        produk.stok,
        kantin.nama_kantin
    FROM keranjang
    JOIN produk ON keranjang.produk_id = produk.id
    JOIN kantin ON produk.kantin_id = kantin.id
    WHERE keranjang.session_id = ?
    ORDER BY keranjang.id DESC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $session_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$items = [];
$total = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $row['subtotal'] = $row['harga'] * $row['jumlah'];
    $total += $row['subtotal'];
    $items[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang | KantinKu</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .cart-container {
            max-width: 1150px;
            margin: 50px auto;
            padding: 20px;
        }

        .cart-title {
            margin-bottom: 30px;
        }

        .cart-title h1 {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .cart-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 25px;
            align-items: start;
        }

        .cart-items,
        .cart-summary {
            background: #fff;
            border-radius: 18px;
            padding: 25px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
        }

        .cart-item {
            display: flex;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid #eee;
            align-items: center;
        }

        .cart-item img {
            width: 110px;
            height: 100px;
            object-fit: cover;
            border-radius: 14px;
        }

        .cart-info {
            flex: 1;
        }

        .cart-info h3 {
            margin: 0 0 8px;
        }

        .cart-info p {
            margin: 5px 0;
            color: #777;
        }

        .cart-price {
            font-weight: bold;
            color: #e87932;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 12px;
        }

        .quantity-control button {
            width: 30px;
            height: 30px;
            border: none;
            border-radius: 8px;
            background: #f1eee9;
            cursor: pointer;
            font-size: 18px;
        }

        .delete-btn {
            border: none;
            background: none;
            color: #dc3545;
            cursor: pointer;
            margin-top: 10px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin: 18px 0;
        }

        .summary-total {
            border-top: 1px solid #eee;
            padding-top: 20px;
            font-size: 20px;
            font-weight: bold;
        }

        .checkout-btn {
            display: block;
            width: 100%;
            padding: 15px;
            background: #e87932;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 12px;
            border: none;
            font-weight: bold;
            margin-top: 20px;
            cursor: pointer;
        }

        .checkout-btn:hover {
            background: #cf6423;
        }

        .empty-cart {
            text-align: center;
            padding: 70px 20px;
        }

        .empty-cart h2 {
            margin-bottom: 10px;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 22px;
            background: #17233c;
            color: white;
            text-decoration: none;
            border-radius: 10px;
        }

        .cart-alert {
            background: #fff3cd;
            color: #856404;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        @media (max-width: 800px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 500px) {
            .cart-item {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .cart-item img {
                width: 85px;
                height: 85px;
            }
        }
    </style>
</head>

<body>

<?php
if (isset($_SESSION['pesan_keranjang'])):
?>
    <div class="cart-container">
        <div class="cart-alert">
            <?= htmlspecialchars($_SESSION['pesan_keranjang']) ?>
        </div>
    </div>
<?php
unset($_SESSION['pesan_keranjang']);
endif;
?>

<div class="cart-container">

    <div class="cart-title">
        <h1>Keranjang Belanja 🛒</h1>
        <p>Periksa kembali pesananmu sebelum melakukan pembayaran.</p>
    </div>

    <?php if (count($items) > 0): ?>

    <div class="cart-layout">

        <!-- DAFTAR PRODUK -->
        <div class="cart-items">

            <h2>Produk Pilihanmu</h2>

            <?php foreach ($items as $item): ?>

            <div class="cart-item">

                <img
                    src="../assets/images/produk/<?= htmlspecialchars($item['gambar'] ?: 'default.jpg') ?>"
                    alt="<?= htmlspecialchars($item['nama_produk']) ?>"
                    onerror="this.src='../assets/images/produk/default.jpg'"
                >

                <div class="cart-info">

                    <h3><?= htmlspecialchars($item['nama_produk']) ?></h3>

                    <p><?= htmlspecialchars($item['nama_kantin']) ?></p>

                    <p class="cart-price">
                        Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                    </p>

                    <div class="quantity-control">

                        <!-- KURANG -->
                        <form action="../proses/update_keranjang.php" method="POST">
                            <input type="hidden" name="keranjang_id"
                                value="<?= $item['keranjang_id'] ?>">
                            <input type="hidden" name="aksi" value="kurang">
                            <button type="submit">−</button>
                        </form>

                        <span><?= $item['jumlah'] ?></span>

                        <!-- TAMBAH -->
                        <form action="../proses/update_keranjang.php" method="POST">
                            <input type="hidden" name="keranjang_id"
                                value="<?= $item['keranjang_id'] ?>">
                            <input type="hidden" name="aksi" value="tambah">
                            <button type="submit">+</button>
                        </form>

                    </div>

                    <p>
                        Subtotal:
                        <strong>
                            Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                        </strong>
                    </p>

                    <!-- HAPUS -->
                    <form action="../proses/hapus_keranjang.php" method="POST"
                        onsubmit="return confirm('Hapus produk ini dari keranjang?')">

                        <input type="hidden" name="keranjang_id"
                            value="<?= $item['keranjang_id'] ?>">

                        <button type="submit" class="delete-btn">
                            Hapus Produk
                        </button>

                    </form>

                </div>

            </div>

            <?php endforeach; ?>

        </div>

        <!-- RINGKASAN -->
        <div class="cart-summary">

            <h2>Ringkasan Belanja</h2>

            <div class="summary-row">
                <span>Total Produk</span>
                <strong><?= count($items) ?> item</strong>
            </div>

            <div class="summary-row summary-total">
                <span>Total Harga</span>

                <span>
                    Rp <?= number_format($total, 0, ',', '.') ?>
                </span>
            </div>

            <a href="pembayaran.php" class="checkout-btn">
                Lanjut ke Pembayaran →
            </a>

        </div>

    </div>

    <?php else: ?>

    <div class="empty-cart">

        <h2>Keranjangmu Masih Kosong</h2>

        <p>Yuk, pilih makanan dan minuman favoritmu!</p>

        <a href="beranda.php" class="back-btn">
            Mulai Belanja
        </a>

    </div>

    <?php endif; ?>

</div>

</body>
</html>