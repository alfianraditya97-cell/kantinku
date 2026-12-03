<?php
session_start();
include "../config/database.php";

// Membuat identitas keranjang pengunjung
if (!isset($_SESSION['cart_id'])) {
    $_SESSION['cart_id'] = session_id();
}

$session_id = $_SESSION['cart_id'];

// Mengecek data dari form
if (
    !isset($_POST['produk_id']) ||
    !isset($_POST['jumlah']) ||
    !is_numeric($_POST['produk_id']) ||
    !is_numeric($_POST['jumlah'])
) {
    header("Location: ../user/beranda.php");
    exit;
}

$produk_id = (int) $_POST['produk_id'];
$jumlah = (int) $_POST['jumlah'];

if ($produk_id <= 0 || $jumlah <= 0) {
    $_SESSION['pesan_keranjang'] = "Jumlah produk tidak valid.";
    header("Location: ../user/beranda.php");
    exit;
}

// Mengambil informasi produk dan kantin
$stmt = mysqli_prepare(
    $conn,
    "SELECT produk.*, kantin.status AS status_kantin
     FROM produk
     JOIN kantin ON produk.kantin_id = kantin.id
     WHERE produk.id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $produk_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

if (!$produk) {
    $_SESSION['pesan_keranjang'] = "Produk tidak ditemukan.";
    header("Location: ../user/beranda.php");
    exit;
}

// Mengecek apakah kantin sedang buka
if ($produk['status_kantin'] !== 'buka') {
    $_SESSION['pesan_keranjang'] = "Kantin sedang tutup.";
    header("Location: ../user/menu_kantin.php?kantin_id=" . $produk['kantin_id']);
    exit;
}

// Mengecek stok produk
if ($jumlah > $produk['stok']) {
    $_SESSION['pesan_keranjang'] = "Stok produk tidak mencukupi.";
    header("Location: ../user/menu_kantin.php?kantin_id=" . $produk['kantin_id']);
    exit;
}

// Mengecek apakah keranjang sudah memiliki produk
// dari kantin lain
$stmt_cek = mysqli_prepare(
    $conn,
    "SELECT DISTINCT produk.kantin_id
     FROM keranjang
     JOIN produk ON keranjang.produk_id = produk.id
     WHERE keranjang.session_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt_cek, "s", $session_id);
mysqli_stmt_execute($stmt_cek);

$result_cek = mysqli_stmt_get_result($stmt_cek);
$kantin_keranjang = mysqli_fetch_assoc($result_cek);

// Jika kantin berbeda, batalkan penambahan
if (
    $kantin_keranjang &&
    (int) $kantin_keranjang['kantin_id'] !== (int) $produk['kantin_id']
) {
    $_SESSION['pesan_keranjang'] =
        "Keranjangmu masih berisi produk dari kantin lain. Kosongkan keranjang terlebih dahulu.";

    header("Location: ../user/menu_kantin.php?kantin_id=" . $produk['kantin_id']);
    exit;
}

// Mengecek apakah produk sudah ada di keranjang
$stmt_cek_produk = mysqli_prepare(
    $conn,
    "SELECT id, jumlah
     FROM keranjang
     WHERE session_id = ? AND produk_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt_cek_produk, "si", $session_id, $produk_id);
mysqli_stmt_execute($stmt_cek_produk);

$result_produk = mysqli_stmt_get_result($stmt_cek_produk);
$produk_keranjang = mysqli_fetch_assoc($result_produk);

if ($produk_keranjang) {

    // Menambahkan jumlah produk yang sudah ada
    $jumlah_baru = (int) $produk_keranjang['jumlah'] + $jumlah;

    if ($jumlah_baru > $produk['stok']) {
        $_SESSION['pesan_keranjang'] = "Jumlah melebihi stok yang tersedia.";
        header("Location: ../user/menu_kantin.php?kantin_id=" . $produk['kantin_id']);
        exit;
    }

    $stmt_update = mysqli_prepare(
        $conn,
        "UPDATE keranjang SET jumlah = ? WHERE id = ? AND session_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt_update,
        "iis",
        $jumlah_baru,
        $produk_keranjang['id'],
        $session_id
    );

    mysqli_stmt_execute($stmt_update);

} else {

    // Memasukkan produk baru ke keranjang
    $stmt_insert = mysqli_prepare(
        $conn,
        "INSERT INTO keranjang (session_id, produk_id, jumlah)
         VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt_insert,
        "sii",
        $session_id,
        $produk_id,
        $jumlah
    );

    mysqli_stmt_execute($stmt_insert);
}

// Pesan berhasil
$_SESSION['pesan_keranjang'] = "Produk berhasil ditambahkan ke keranjang!";

header("Location: ../user/keranjang.php");
exit;
?>