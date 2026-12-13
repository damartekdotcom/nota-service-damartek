# Cara Install Offline dengan XAMPP (Windows)

Panduan ini untuk menjalankan **Nota Service Damartek Live** di komputer sendiri tanpa internet hosting.
Database sudah termasuk di file `database.sql`, lengkap dengan data contoh.

## 1. Siapkan XAMPP

1. Unduh XAMPP dengan **PHP 8.1 atau lebih baru** di https://www.apachefriends.org lalu install (lokasi bawaan `C:\xampp`).
2. Buka **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL** sampai keduanya berwarna hijau.

## 2. Salin aplikasi

1. Di GitHub, klik tombol hijau **Code → Download ZIP**.
2. Ekstrak ZIP, lalu ganti nama foldernya menjadi `nota-service-damartek`.
3. Pindahkan folder itu ke `C:\xampp\htdocs\`, sehingga ada `C:\xampp\htdocs\nota-service-damartek\index.php`.

## 3. Impor database (sekali saja)

1. Buka http://localhost/phpmyadmin
2. Klik menu **Import** di bagian atas (tidak perlu membuat database dulu).
3. Klik **Choose File**, pilih `database.sql` dari folder aplikasi, lalu klik **Import** / **Go** di bawah.
4. Di kiri akan muncul database **nota_damartek** berisi data contoh.

> Mau mulai ulang dari awal? Hapus dulu database `nota_damartek` (tab **Operations → Drop the database**), lalu impor lagi.

## 4. Buka aplikasi

Buka http://localhost/nota-service-damartek lalu masuk dengan salah satu akun:

| Username | Peran | Password |
|---|---|---|
| superadmin | Pemilik (semua cabang) | demo123 |
| admin | Admin cabang pusat | demo123 |
| kasir | Kasir pusat | demo123 |
| teknisi | Teknisi pusat | demo123 |
| kasir2 | Kasir cabang kedua | demo123 |

Segera ganti password lewat menu **Profil**.

## Pengaturan database

Tidak perlu diubah jika MySQL XAMPP masih bawaan (user `root` tanpa password).
Jika password MySQL Anda berbeda, salin `config.example.php` menjadi `config.php`, lalu isi `db_user` dan `db_pass`.

## Pakai dari HP / komputer lain di jaringan yang sama (opsional)

1. Di komputer XAMPP, buka Command Prompt lalu ketik `ipconfig`, catat **IPv4 Address** (misalnya `192.168.1.10`).
2. Dari HP yang terhubung ke Wi-Fi yang sama, buka `http://192.168.1.10/nota-service-damartek`.
3. Jika tidak bisa dibuka, izinkan **Apache HTTP Server** di Windows Defender Firewall.

## Printer nota

Nota dan tanda terima memakai ukuran kertas thermal **80 mm**. Saat jendela cetak muncul, pilih printer thermal Anda, atur ukuran kertas 80 mm dan margin **None**.

## Masalah yang sering terjadi

| Gejala | Solusi |
|---|---|
| Apache tidak mau Start | Port 80 dipakai aplikasi lain (Skype/IIS). Tutup aplikasinya, atau ubah port Apache di **Config → httpd.conf**. |
| MySQL tidak mau Start | Ada MySQL lain yang berjalan. Matikan service MySQL lain di Windows Services. |
| `SQLSTATE[HY000] [1049] Unknown database` | Database belum diimpor. Ulangi langkah 3. |
| `SQLSTATE[HY000] [1045] Access denied` | Password MySQL bukan kosong. Buat `config.php` (lihat bagian Pengaturan database). |
| Halaman kosong / error `never` | Versi PHP terlalu lama. Pakai XAMPP dengan PHP 8.1 ke atas. |

Butuh bantuan pasang atau fitur lebih lengkap? Hubungi admin Damartek: WhatsApp 0812-8574-9830.
