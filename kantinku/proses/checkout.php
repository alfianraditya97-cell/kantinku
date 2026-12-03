<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['cart_id'])) {
    header("Location: ../user/keranjang.php");
    exit;
}

$session_id = $_SESSION['cart_id'];

$nama_pembeli = trim($_POST['nama_pembeli'] ?? '');
$metode = $_POST['metode_pembayaran'] ?? '';

if ($nama_pembeli === '' || strlen($nama_pembeli) > 100) {
    $_SESSION['pesan_keranjang'] = "Nama pembeli tidak valid.";
    header("Location: ../user/pembayaran.php");
    exit;
}

if (!in_array($metode, ['Tunai di Kasir', 'QRIS'])) {
    $_SESSION['pesan_keranjang'] = "Metode pembayaran tidak valid.";
    header("Location: ../user/pembayaran.php");
    exit;
}

try {

    mysqli_begin_transaction($conn);

    // Mengambil data keranjang
    $query = "
        SELECT
            keranjang.id AS keranjang_id,
            keranjang.jumlah,
            produk.id AS produk_id,
            produk.nama_produk,
            produk.harga,
            produk.stok,
            produk.kantin_id,
            kantin.status AS status_kantin
        FROM keranjang
        JOIN produk ON keranjang.produk_id = produk.id
        JOIN kantin ON produk.kantin_id = kantin.id
        WHERE keranjang.session_id = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $session_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $items = [];
    $total = 0;
    $kantin_id = null;

    while ($row = mysqli_fetch_assoc($result)) {

        if ($kantin_id === null) {
            $kantin_id = (int) $row['kantin_id'];
        }

        if ((int) $row['kantin_id'] !== $kantin_id) {
            throw new Exception("Keranjang berisi produk dari kantin berbeda.");
        }

        if ($row['status_kantin'] !== 'buka') {
            throw new Exception("Kantin sedang tutup.");
        }

        if ($row['jumlah'] <= 0 || $row['stok'] < $row['jumlah']) {
            throw new Exception("Stok " . $row['nama_produk'] . " tidak mencukupi.");
        }

        $subtotal = $row['harga'] * $row['jumlah'];
        $total += $subtotal;

        $items[] = $row;
    }

    if (empty($items)) {
        throw new Exception("Keranjang masih kosong.");
    }

    // Membuat pesanan
    $stmt_pesanan = mysqli_prepare($conn, "
        INSERT INTO pesanan
        (user_id, session_id, nama_pembeli, total_harga, status)
        VALUES (NULL, ?, ?, ?, 'menunggu')
    ");

    if (!$stmt_pesanan) {
        throw new Exception("ERROR PESANAN: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt_pesanan,
        "ssd",
        $session_id,
        $nama_pembeli,
        $total
    );

    if (!mysqli_stmt_execute($stmt_pesanan)) {
        throw new Exception(mysqli_stmt_error($stmt_pesanan));
    }

    $pesanan_id = mysqli_insert_id($conn);

    // Menyimpan detail pesanan
    $stmt_detail = mysqli_prepare($conn, "
        INSERT INTO detail_pesanan
        (pesanan_id, produk_id, jumlah, harga)
        VALUES (?, ?, ?, ?)
    ");

    if (!$stmt_detail) {
        throw new Exception(mysqli_error($conn));
    }

    // Mengurangi stok produk
    $stmt_stok = mysqli_prepare($conn, "
        UPDATE produk
        SET stok = stok - ?
        WHERE id = ? AND stok >= ?
    ");

    if (!$stmt_stok) {
        throw new Exception(mysqli_error($conn));
    }

    foreach ($items as $item) {

        $produk_id = (int) $item['produk_id'];
        $jumlah = (int) $item['jumlah'];
        $harga = (float) $item['harga'];

        mysqli_stmt_bind_param(
            $stmt_detail,
            "iiid",
            $pesanan_id,
            $produk_id,
            $jumlah,
            $harga
        );

        if (!mysqli_stmt_execute($stmt_detail)) {
            throw new Exception("Gagal menyimpan detail pesanan.");
        }

        mysqli_stmt_bind_param(
            $stmt_stok,
            "iii",
            $jumlah,
            $produk_id,
            $jumlah
        );

        if (
            !mysqli_stmt_execute($stmt_stok) ||
            mysqli_stmt_affected_rows($stmt_stok) !== 1
        ) {
            throw new Exception("Stok produk gagal diperbarui.");
        }
    }

    // Menyimpan pembayaran
    $stmt_bayar = mysqli_prepare($conn, "
        INSERT INTO pembayaran
        (pesanan_id, metode_pembayaran, jumlah_bayar, status_pembayaran)
        VALUES (?, ?, ?, 'belum_bayar')
    ");

    if (!$stmt_bayar) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt_bayar,
        "isd",
        $pesanan_id,
        $metode,
        $total
    );

    if (!mysqli_stmt_execute($stmt_bayar)) {
        throw new Exception("Gagal menyimpan pembayaran.");
    }

    // Mengosongkan keranjang
    $stmt_hapus = mysqli_prepare(
        $conn,
        "DELETE FROM keranjang WHERE session_id = ?"
    );

    if (!$stmt_hapus) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt_hapus, "s", $session_id);

    if (!mysqli_stmt_execute($stmt_hapus)) {
        throw new Exception("Gagal mengosongkan keranjang.");
    }

    // Menyelesaikan transaksi
    mysqli_commit($conn);

    $_SESSION['pesanan_terakhir'] = $pesanan_id;

    header("Location: ../user/pesanan_berhasil.php");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    $_SESSION['pesan_keranjang'] = "Checkout gagal: " . $e->getMessage();

    header("Location: ../user/pembayaran.php");
    exit;
}
?>