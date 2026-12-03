# 🍜 KantinKu

**KantinKu** adalah website marketplace makanan dan minuman kantin kampus yang dirancang untuk memudahkan mahasiswa dalam menemukan dan memesan makanan dari kantin di lingkungan kampus.

Melalui KantinKu, pengguna dapat memilih kampus, menjelajahi berbagai kantin, melihat menu makanan, melakukan pemesanan, serta melihat riwayat pesanan.

Website ini juga menyediakan halaman admin untuk membantu pengelolaan data dan pesanan.

---

## 📌 Tentang Project

KantinKu dikembangkan sebagai sistem pemesanan makanan berbasis website yang menghubungkan mahasiswa dengan kantin kampus.

Tujuan pengembangan website ini adalah:
- Memudahkan mahasiswa mencari makanan di lingkungan kampus.
- Memberikan kemudahan dalam melakukan pemesanan makanan.
- Membantu pengelolaan produk dan pesanan kantin.
- Menyediakan sistem pemesanan makanan yang praktis dan terorganisir.

---

## ✨ Fitur Website

### 👨‍🎓 User
- Beranda website KantinKu.
- Memilih kampus sesuai lokasi.
- Melihat daftar kantin.
- Menjelajahi menu makanan dan minuman.
- Menambahkan pesanan ke keranjang.
- Melakukan proses pembayaran.
- Melihat status pesanan berhasil.
- Melihat riwayat pesanan.

### 🔐 Admin
- Login admin.
- Logout admin.
- Pengelolaan data kantin.
- Pengelolaan produk makanan dan minuman.
- Pengelolaan pesanan.

---

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP | Backend dan pengolahan data website |
| MySQL | Database penyimpanan data |
| HTML | Struktur halaman website |
| CSS | Desain dan tampilan website |
| JavaScript | Pengembangan interaksi website |
| Visual Studio Code | Code editor |
| XAMPP | Server lokal untuk menjalankan PHP dan MySQL |
| Git & GitHub | Version control dan penyimpanan project |

---

## 📂 Struktur Folder

```text
kantinku/
│
├── admin/
│   ├── kantin.php
│   ├── login.php
│   ├── logout.php
│   ├── pesanan.php
│   └── produk.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   └── images/
│
├── config/
│   └── database.php
│
├── proses/
│
├── user/
│   ├── beranda.php
│   ├── daftar_kantin.php
│   ├── keranjang.php
│   ├── menu_kantin.php
│   ├── pembayaran.php
│   ├── pesanan_berhasil.php
│   └── riwayat.php
│
└── index.php
```

---

## 💻 Cara Menjalankan Project

### 1. Clone Repository

```bash
git clone https://github.com/USERNAME/kantinku.git
```

Ganti `USERNAME` dengan username GitHub pemilik repository.

### 2. Masuk ke Folder Project

```bash
cd kantinku
```

### 3. Pindahkan Project ke htdocs

Jika menggunakan XAMPP, letakkan folder project di:

```text
C:\xampp\htdocs\kantinku
```

### 4. Jalankan XAMPP

Aktifkan:
- Apache
- MySQL

### 5. Konfigurasi Database

Sesuaikan file `config/database.php` dengan konfigurasi database MySQL lokal.

### 6. Buat Database

Buka phpMyAdmin dan buat database sesuai nama database yang digunakan dalam project.

Import file SQL database jika tersedia.

### 7. Jalankan Website

Buka browser dan akses:

```text
http://localhost/kantinku/
```

---

## 🎯 Tujuan Pengembangan

KantinKu dikembangkan untuk memberikan solusi pemesanan makanan kantin kampus yang lebih praktis, efisien, dan mudah digunakan oleh mahasiswa maupun pengelola kantin.

---

## 👨‍💻 Developer

**Project Name:** KantinKu  
**Category:** Web-Based Food Ordering System  
**Language:** PHP, HTML, CSS  
**Database:** MySQL

---

© 2026 KantinKu. All Rights Reserved.
