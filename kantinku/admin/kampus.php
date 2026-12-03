<?php
include "../config/database.php";
include "auth.php";

$pesan = "";

// Proses tambah kampus
if (isset($_POST['tambah'])) {

    $nama = trim($_POST['nama_kampus']);
    $lokasi = trim($_POST['lokasi']);
    $deskripsi = trim($_POST['deskripsi']);

    $gambar = "";

    if ($nama === "") {
        $pesan = "Nama kampus wajib diisi.";
    } else {

        // Upload gambar
        if (!empty($_FILES['gambar']['name'])) {

            $folder = "../assets/images/kampus/";

            $ekstensi = strtolower(
                pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION)
            );

            $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (
                !in_array($ekstensi, $ekstensi_valid) ||
                $_FILES['gambar']['size'] > 2 * 1024 * 1024 ||
                $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
            ) {
                $pesan = "Gambar harus JPG, PNG, atau WEBP dan maksimal 2 MB.";
            } else {

                $nama_file = uniqid("kampus_", true) . "." . $ekstensi;

                if (move_uploaded_file(
                    $_FILES['gambar']['tmp_name'],
                    $folder . $nama_file
                )) {
                    $gambar = $nama_file;
                } else {
                    $pesan = "Gagal mengunggah gambar.";
                }
            }
        }

        if ($pesan === "") {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO kampus (nama_kampus, lokasi, gambar, deskripsi)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $lokasi,
                $gambar,
                $deskripsi
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: kampus.php?pesan=tambah");
                exit;
            } else {
                $pesan = "Gagal menambahkan kampus.";
            }
        }
    }
}

// Proses edit kampus
if (isset($_POST['edit'])) {

    $id = (int) $_POST['id'];
    $nama = trim($_POST['nama_kampus']);
    $lokasi = trim($_POST['lokasi']);
    $deskripsi = trim($_POST['deskripsi']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT gambar FROM kampus WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $data_lama = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    if (!$data_lama || $nama === "") {
        $pesan = "Data kampus tidak valid.";
    } else {

        $gambar = $data_lama['gambar'];

        if (!empty($_FILES['gambar']['name'])) {

            $folder = "../assets/images/kampus/";

            $ekstensi = strtolower(
                pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION)
            );

            $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (
                !in_array($ekstensi, $ekstensi_valid) ||
                $_FILES['gambar']['size'] > 2 * 1024 * 1024 ||
                $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
            ) {
                $pesan = "Gambar harus JPG, PNG, atau WEBP dan maksimal 2 MB.";
            } else {

                $nama_file = uniqid("kampus_", true) . "." . $ekstensi;

                if (move_uploaded_file(
                    $_FILES['gambar']['tmp_name'],
                    $folder . $nama_file
                )) {

                    $gambar = $nama_file;

                    // Hapus gambar lama
                    if (!empty($data_lama['gambar'])) {
                        $gambar_lama = $folder . $data_lama['gambar'];

                        if (is_file($gambar_lama)) {
                            unlink($gambar_lama);
                        }
                    }

                } else {
                    $pesan = "Gagal mengunggah gambar.";
                }
            }
        }

        if ($pesan === "") {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE kampus
                 SET nama_kampus = ?, lokasi = ?, gambar = ?, deskripsi = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssi",
                $nama,
                $lokasi,
                $gambar,
                $deskripsi,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: kampus.php?pesan=edit");
                exit;
            } else {
                $pesan = "Gagal mengubah data kampus.";
            }
        }
    }
}

// Proses hapus kampus
if (isset($_POST['hapus'])) {

    $id = (int) $_POST['id'];

    // Cek apakah kampus masih memiliki kantin
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM kantin WHERE kampus_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $jumlah = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    )['total'];

    if ($jumlah > 0) {

        $pesan = "Kampus tidak bisa dihapus karena masih memiliki kantin.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT gambar FROM kampus WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $data = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM kampus WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {

            if (!empty($data['gambar'])) {
                $path = "../assets/images/kampus/" . $data['gambar'];

                if (is_file($path)) {
                    unlink($path);
                }
            }

            header("Location: kampus.php?pesan=hapus");
            exit;

        } else {
            $pesan = "Gagal menghapus kampus.";
        }
    }
}

// Notifikasi
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] == 'tambah') {
        $pesan = "Kampus berhasil ditambahkan!";
    } elseif ($_GET['pesan'] == 'edit') {
        $pesan = "Data kampus berhasil diperbarui!";
    } elseif ($_GET['pesan'] == 'hapus') {
        $pesan = "Kampus berhasil dihapus!";
    }
}

// Mengambil semua data kampus
$result = mysqli_query(
    $conn,
    "SELECT * FROM kampus ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Kampus | KantinKu</title>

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

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 9px;
            margin-bottom: 18px;
            outline: none;
        }

        input:focus, textarea:focus {
            border-color: #f59e0b;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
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
            min-width: 600px;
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

        .aksi {
            display: flex;
            gap: 7px;
        }

        .aksi a {
            text-decoration: none;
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
        <a href="kampus.php" class="active">Kelola Kampus</a>
        <a href="kantin.php">Kelola Kantin</a>
        <a href="produk.php">Kelola Produk</a>
        <a href="pesanan.php">Kelola Pesanan</a>
        <a href="logout.php">Logout</a>
    </nav>

</aside>

<main class="main">

    <div class="header">
        <h1>Kelola Kampus</h1>
        <p>Tambahkan dan atur daftar kampus KantinKu.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert">
            <?= htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <div class="content">

        <!-- FORM TAMBAH KAMPUS -->
        <div class="card">

            <h2>Tambah Kampus</h2>

            <form method="POST" enctype="multipart/form-data">

                <label>Nama Kampus</label>
                <input
                    type="text"
                    name="nama_kampus"
                    placeholder="Contoh: Universitas Indonesia"
                    required
                >

                <label>Lokasi</label>
                <input
                    type="text"
                    name="lokasi"
                    placeholder="Masukkan lokasi kampus"
                >

                <label>Foto Kampus</label>
                <input
                    type="file"
                    name="gambar"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <label>Deskripsi</label>
                <textarea
                    name="deskripsi"
                    placeholder="Deskripsi singkat kampus..."
                ></textarea>

                <button type="submit" name="tambah" class="btn-tambah">
                    + Tambahkan Kampus
                </button>

            </form>

        </div>

        <!-- DAFTAR KAMPUS -->
        <div class="card">

            <h2>Daftar Kampus</h2>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama Kampus</th>
                            <th>Lokasi</th>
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
                                            src="../assets/images/kampus/<?= htmlspecialchars($row['gambar']); ?>"
                                            class="foto"
                                            alt="Foto kampus"
                                        >
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_kampus']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['lokasi']); ?>
                                </td>

                                <td>
                                    <div class="aksi">

                                        <a href="edit_kampus.php?id=<?= $row['id']; ?>">
                                            <button type="button" class="btn-edit">
                                                Edit
                                            </button>
                                        </a>

                                        <form method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus kampus ini?')">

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
                            <td colspan="4" style="text-align:center;">
                                Belum ada kampus.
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