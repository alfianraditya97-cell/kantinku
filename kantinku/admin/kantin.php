<?php
include "../config/database.php";
include "auth.php";

$pesan = "";

// PROSES TAMBAH KANTIN
if (isset($_POST['tambah'])) {

    $kampus_id = (int) $_POST['kampus_id'];
    $nama = trim($_POST['nama_kantin']);
    $lokasi = trim($_POST['lokasi']);
    $deskripsi = trim($_POST['deskripsi']);
    $status = $_POST['status'];

    $gambar = "";

    if ($kampus_id <= 0 || $nama === "") {
        $pesan = "Nama kantin dan kampus wajib dipilih.";
    } elseif (!in_array($status, ['buka', 'tutup'])) {
        $pesan = "Status kantin tidak valid.";
    } else {

        if (!empty($_FILES['gambar']['name'])) {

            $folder = "../assets/images/kantin/";
            $ekstensi = strtolower(
                pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION)
            );

            $valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (
                !in_array($ekstensi, $valid) ||
                $_FILES['gambar']['size'] > 2 * 1024 * 1024 ||
                $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
            ) {
                $pesan = "Foto harus JPG, PNG, atau WEBP maksimal 2 MB.";
            } else {

                $nama_file = uniqid("kantin_", true) . "." . $ekstensi;

                if (move_uploaded_file(
                    $_FILES['gambar']['tmp_name'],
                    $folder . $nama_file
                )) {
                    $gambar = $nama_file;
                } else {
                    $pesan = "Gagal mengunggah foto kantin.";
                }
            }
        }

        if ($pesan === "") {

            $cek = mysqli_prepare(
                $conn,
                "SELECT id FROM kampus WHERE id = ?"
            );

            mysqli_stmt_bind_param($cek, "i", $kampus_id);
            mysqli_stmt_execute($cek);

            $kampus = mysqli_fetch_assoc(
                mysqli_stmt_get_result($cek)
            );

            if (!$kampus) {
                $pesan = "Kampus tidak ditemukan.";
            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO kantin
                    (kampus_id, nama_kantin, lokasi, gambar, deskripsi, status)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssss",
                    $kampus_id,
                    $nama,
                    $lokasi,
                    $gambar,
                    $deskripsi,
                    $status
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: kantin.php?pesan=tambah");
                    exit;
                } else {
                    $pesan = "Gagal menambahkan kantin.";
                }
            }
        }
    }
}

// PROSES EDIT KANTIN
if (isset($_POST['edit'])) {

    $id = (int) $_POST['id'];
    $kampus_id = (int) $_POST['kampus_id'];
    $nama = trim($_POST['nama_kantin']);
    $lokasi = trim($_POST['lokasi']);
    $deskripsi = trim($_POST['deskripsi']);
    $status = $_POST['status'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT gambar FROM kantin WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $data_lama = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    if (
        !$data_lama ||
        $kampus_id <= 0 ||
        $nama === "" ||
        !in_array($status, ['buka', 'tutup'])
    ) {
        $pesan = "Data kantin tidak valid.";
    } else {

        $gambar = $data_lama['gambar'];

        if (!empty($_FILES['gambar']['name'])) {

            $folder = "../assets/images/kantin/";

            $ekstensi = strtolower(
                pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION)
            );

            $valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (
                !in_array($ekstensi, $valid) ||
                $_FILES['gambar']['size'] > 2 * 1024 * 1024 ||
                $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
            ) {
                $pesan = "Foto harus JPG, PNG, atau WEBP maksimal 2 MB.";
            } else {

                $nama_file = uniqid("kantin_", true) . "." . $ekstensi;

                if (move_uploaded_file(
                    $_FILES['gambar']['tmp_name'],
                    $folder . $nama_file
                )) {

                    $gambar = $nama_file;

                    if (!empty($data_lama['gambar'])) {
                        $path_lama = $folder . $data_lama['gambar'];

                        if (is_file($path_lama)) {
                            unlink($path_lama);
                        }
                    }

                } else {
                    $pesan = "Gagal mengunggah foto.";
                }
            }
        }

        if ($pesan === "") {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE kantin
                 SET kampus_id = ?, nama_kantin = ?, lokasi = ?,
                     gambar = ?, deskripsi = ?, status = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isssssi",
                $kampus_id,
                $nama,
                $lokasi,
                $gambar,
                $deskripsi,
                $status,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: kantin.php?pesan=edit");
                exit;
            } else {
                $pesan = "Gagal mengubah data kantin.";
            }
        }
    }
}

// PROSES HAPUS KANTIN
if (isset($_POST['hapus'])) {

    $id = (int) $_POST['id'];

    // Periksa apakah kantin masih memiliki produk
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM produk WHERE kantin_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $jumlah = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    )['total'];

    if ($jumlah > 0) {

        $pesan = "Kantin tidak bisa dihapus karena masih memiliki produk.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT gambar FROM kantin WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $data = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM kantin WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {

            if (!empty($data['gambar'])) {
                $path = "../assets/images/kantin/" . $data['gambar'];

                if (is_file($path)) {
                    unlink($path);
                }
            }

            header("Location: kantin.php?pesan=hapus");
            exit;

        } else {
            $pesan = "Gagal menghapus kantin.";
        }
    }
}

// NOTIFIKASI
if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] == 'tambah') {
        $pesan = "Kantin berhasil ditambahkan!";
    } elseif ($_GET['pesan'] == 'edit') {
        $pesan = "Data kantin berhasil diperbarui!";
    } elseif ($_GET['pesan'] == 'hapus') {
        $pesan = "Kantin berhasil dihapus!";
    }
}

// MENGAMBIL DATA KAMPUS
$kampus_result = mysqli_query(
    $conn,
    "SELECT * FROM kampus ORDER BY nama_kampus ASC"
);

// MENGAMBIL DATA KANTIN
$result = mysqli_query(
    $conn,
    "SELECT kantin.*, kampus.nama_kampus
     FROM kantin
     JOIN kampus ON kantin.kampus_id = kampus.id
     ORDER BY kantin.id DESC"
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Kantin | KantinKu</title>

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

        .content {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 25px;
            align-items: start;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 17px;
            box-shadow: 0 5px 20px rgba(0,0,0,.03);
        }

        .card h2 {
            font-size: 20px;
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 9px;
            margin-bottom: 18px;
            outline: none;
            background: white;
        }

        textarea {
            resize: vertical;
            min-height: 90px;
        }

        input:focus, textarea:focus, select:focus {
            border-color: #f59e0b;
        }

        button {
            border: none;
            cursor: pointer;
            border-radius: 8px;
            padding: 11px 16px;
            font-weight: bold;
        }

        .btn-tambah {
            width: 100%;
            background: #f59e0b;
            color: white;
            padding: 14px;
        }

        .btn-edit {
            background: #2563eb;
            color: white;
        }

        .btn-hapus {
            background: #dc2626;
            color: white;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        th {
            color: #777;
            background: #fafafa;
        }

        .foto {
            width: 65px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
        }

        .alert {
            background: #fff2d9;
            color: #9a6200;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .status-buka {
            background: #dcfce7;
            color: #15803d;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .status-tutup {
            background: #fee2e2;
            color: #b91c1c;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .aksi {
            display: flex;
            gap: 7px;
        }

        @media(max-width: 1100px) {
            .content {
                grid-template-columns: 1fr;
            }
        }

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

<aside class="sidebar">

    <div class="logo">KantinKu.</div>

    <p class="menu-title">MENU UTAMA</p>

    <nav class="menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="kampus.php">Kelola Kampus</a>
        <a href="kantin.php" class="active">Kelola Kantin</a>
        <a href="produk.php">Kelola Produk</a>
        <a href="pesanan.php">Kelola Pesanan</a>
        <a href="logout.php">Logout</a>
    </nav>

</aside>

<main class="main">

    <div class="header">
        <h1>Kelola Kantin</h1>
        <p>Atur daftar kantin di setiap kampus.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert">
            <?= htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <div class="content">

        <!-- FORM TAMBAH KANTIN -->
        <div class="card">

            <h2>Tambah Kantin</h2>

            <?php if (mysqli_num_rows($kampus_result) > 0): ?>

                <form method="POST" enctype="multipart/form-data">

                    <label>Pilih Kampus</label>

                    <select name="kampus_id" required>
                        <option value="">-- Pilih Kampus --</option>

                        <?php
                        mysqli_data_seek($kampus_result, 0);
                        while ($kampus = mysqli_fetch_assoc($kampus_result)):
                        ?>
                            <option value="<?= $kampus['id']; ?>">
                                <?= htmlspecialchars($kampus['nama_kampus']); ?>
                            </option>
                        <?php endwhile; ?>

                    </select>

                    <label>Nama Kantin</label>
                    <input
                        type="text"
                        name="nama_kantin"
                        placeholder="Contoh: Kantin Fakultas Teknik"
                        required
                    >

                    <label>Lokasi Kantin</label>
                    <input
                        type="text"
                        name="lokasi"
                        placeholder="Contoh: Gedung A Lantai 1"
                    >

                    <label>Foto Kantin</label>
                    <input
                        type="file"
                        name="gambar"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <label>Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        placeholder="Deskripsi singkat kantin..."
                    ></textarea>

                    <label>Status Kantin</label>
                    <select name="status">
                        <option value="buka">Buka</option>
                        <option value="tutup">Tutup</option>
                    </select>

                    <button type="submit" name="tambah" class="btn-tambah">
                        + Tambahkan Kantin
                    </button>

                </form>

            <?php else: ?>

                <p>
                    Tambahkan kampus terlebih dahulu sebelum membuat kantin.
                </p>

            <?php endif; ?>

        </div>

        <!-- DAFTAR KANTIN -->
        <div class="card">

            <h2>Daftar Kantin</h2>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Kantin</th>
                            <th>Kampus</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td>
                                    <?php if (!empty($row['gambar'])): ?>
                                        <img
                                            src="../assets/images/kantin/<?= htmlspecialchars($row['gambar']); ?>"
                                            class="foto"
                                            alt="Foto kantin"
                                        >
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_kantin']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_kampus']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['lokasi']); ?>
                                </td>

                                <td>
                                    <span class="status-<?= $row['status']; ?>">
                                        <?= ucfirst($row['status']); ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="aksi">

                                        <a href="edit_kantin.php?id=<?= $row['id']; ?>">
                                            <button type="button" class="btn-edit">
                                                Edit
                                            </button>
                                        </a>

                                        <form method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus kantin ini?')">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= $row['id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus"
                                                class="btn-hapus"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" style="text-align:center;">
                                Belum ada kantin.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</main>

</body>
</html>