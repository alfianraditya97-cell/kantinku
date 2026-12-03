<?php
include "../config/database.php";
include "auth.php";

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM kantin WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$kantin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$kantin) {
    die("Data kantin tidak ditemukan.");
}

$kampus_result = mysqli_query(
    $conn,
    "SELECT * FROM kampus ORDER BY nama_kampus ASC"
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Kantin | KantinKu</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f5f9;
            padding: 30px 15px;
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
            color: #172033;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        textarea {
            min-height: 100px;
        }

        img {
            width: 130px;
            height: 100px;
            object-fit: cover;
            display: block;
            margin-bottom: 15px;
            border-radius: 10px;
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

    <h2>Edit Data Kantin</h2>

    <form action="kantin.php" method="POST" enctype="multipart/form-data">

        <input type="hidden" name="id" value="<?= $kantin['id']; ?>">

        <label>Pilih Kampus</label>

        <select name="kampus_id" required>

            <?php while ($kampus = mysqli_fetch_assoc($kampus_result)): ?>

                <option
                    value="<?= $kampus['id']; ?>"
                    <?= $kampus['id'] == $kantin['kampus_id'] ? 'selected' : ''; ?>
                >
                    <?= htmlspecialchars($kampus['nama_kampus']); ?>
                </option>

            <?php endwhile; ?>

        </select>

        <label>Nama Kantin</label>

        <input
            type="text"
            name="nama_kantin"
            value="<?= htmlspecialchars($kantin['nama_kantin']); ?>"
            required
        >

        <label>Lokasi</label>

        <input
            type="text"
            name="lokasi"
            value="<?= htmlspecialchars($kantin['lokasi']); ?>"
        >

        <label>Foto Saat Ini</label>

        <?php if (!empty($kantin['gambar'])): ?>

            <img
                src="../assets/images/kantin/<?= htmlspecialchars($kantin['gambar']); ?>"
                alt="Foto kantin"
            >

        <?php endif; ?>

        <label>Ganti Foto</label>

        <input
            type="file"
            name="gambar"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <label>Deskripsi</label>

        <textarea name="deskripsi"><?= htmlspecialchars($kantin['deskripsi']); ?></textarea>

        <label>Status Kantin</label>

        <select name="status">

            <option
                value="buka"
                <?= $kantin['status'] == 'buka' ? 'selected' : ''; ?>
            >
                Buka
            </option>

            <option
                value="tutup"
                <?= $kantin['status'] == 'tutup' ? 'selected' : ''; ?>
            >
                Tutup
            </option>

        </select>

        <button type="submit" name="edit">
            Simpan Perubahan
        </button>

        <a href="kantin.php">Kembali</a>

    </form>

</div>

</body>
</html>