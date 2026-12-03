<?php
include "../config/database.php";
include "auth.php";

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM kampus WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$kampus = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$kampus) {
    die("Data kampus tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Kampus | KantinKu</title>

    <style>
        body {
            background: #f4f5f9;
            font-family: Arial, sans-serif;
            padding: 40px 20px;
        }

        .container {
            max-width: 550px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 18px;
        }

        h2 {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
        }

        textarea {
            min-height: 100px;
        }

        img {
            width: 130px;
            border-radius: 10px;
            display: block;
            margin-bottom: 15px;
        }

        button {
            background: #f59e0b;
            color: white;
            padding: 13px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        a {
            color: #777;
            text-decoration: none;
            margin-left: 15px;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit Data Kampus</h2>

    <form action="kampus.php" method="POST" enctype="multipart/form-data">

        <input type="hidden" name="id" value="<?= $kampus['id']; ?>">

        <label>Nama Kampus</label>
        <input
            type="text"
            name="nama_kampus"
            value="<?= htmlspecialchars($kampus['nama_kampus']); ?>"
            required
        >

        <label>Lokasi</label>
        <input
            type="text"
            name="lokasi"
            value="<?= htmlspecialchars($kampus['lokasi']); ?>"
        >

        <label>Foto Saat Ini</label>

        <?php if (!empty($kampus['gambar'])): ?>
            <img
                src="../assets/images/kampus/<?= htmlspecialchars($kampus['gambar']); ?>"
                alt="Foto kampus"
            >
        <?php endif; ?>

        <label>Ganti Foto</label>
        <input
            type="file"
            name="gambar"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <label>Deskripsi</label>
        <textarea name="deskripsi"><?= htmlspecialchars($kampus['deskripsi']); ?></textarea>

        <button type="submit" name="edit">
            Simpan Perubahan
        </button>

        <a href="kampus.php">Kembali</a>

    </form>

</div>

</body>
</html>