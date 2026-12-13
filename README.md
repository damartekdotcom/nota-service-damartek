# Nota Service Damartek Live

Aplikasi kasir dan nota service sederhana untuk toko servis HP / elektronik, ditulis dengan PHP + MySQL tanpa framework.
Aplikasi nota service laptop & handphone buatan [damartek.com](https://damartek.com). Versi ini berisi empat fitur inti:

![Preview](docs/preview.png)

| Fitur | Isi |
|---|---|
| **Nota Service** | Terima unit service, status (Diterima, Dikerjakan, Menunggu Sparepart, Selesai, Diambil, Batal), riwayat status, teknisi, rincian jasa & sparepart (stok berkurang otomatis), DP & sisa bayar, garansi, cetak tanda terima & nota 80 mm |
| **Kasir (POS)** | Cari / scan barcode, keranjang, diskon, tunai / transfer / QRIS, kembalian, cetak struk 80 mm, riwayat penjualan, data barang & stok |
| **Cabang** | Banyak cabang, stok per cabang, transfer stok antar cabang dengan riwayat |
| **Pengguna** | Peran Superadmin, Admin Cabang, Kasir, Teknisi; aktif / nonaktif; ganti password |

## Tampilan

| Service | Detail service |
|---|---|
| ![Service](docs/service.png) | ![Detail](docs/service-detail.png) |
| **Kasir (POS)** | **Cabang & transfer stok** |
| ![POS](docs/pos.png) | ![Cabang](docs/cabang.png) |
| **Pengguna** | **Nota 80 mm** |
| ![Pengguna](docs/pengguna.png) | ![Nota](docs/nota-service.png) |

| **Pop up & cap "Buatan damartek.com"** | |
| ![Pop up](docs/popup.png) | |

## Hak akses

| Menu | Superadmin | Admin Cabang | Kasir | Teknisi |
|---|:-:|:-:|:-:|:-:|
| Service | semua cabang | cabangnya | cabangnya | cabangnya |
| Kasir (POS) | ✓ | ✓ | ✓ | |
| Barang & Stok | ✓ | ✓ | lihat saja | |
| Riwayat Penjualan | ✓ | ✓ | miliknya | |
| Cabang & Transfer | tambah / edit cabang | transfer stok | | |
| Pengguna | semua | kasir & teknisi di cabangnya | | |

## Cara menjalankan

**Install offline di Windows dengan XAMPP:** ikuti panduan lengkap di [INSTALL-XAMPP.md](INSTALL-XAMPP.md). Database sudah tersedia di `database.sql`.

Butuh PHP 8.1+ (ekstensi `pdo_mysql`) dan MySQL / MariaDB.

1. Impor `database.sql` lewat phpMyAdmin atau `mysql -u root < database.sql`. Database `nota_damartek` dibuat otomatis.
2. Jika user/password MySQL bukan `root` tanpa password, salin `config.example.php` menjadi `config.php` lalu isi sesuai MySQL Anda.
3. Jalankan, misalnya `php -S localhost:8000`, lalu buka http://localhost:8000.

Akun demo (password semua **demo123**): `superadmin`, `admin`, `kasir`, `teknisi`, `kasir2` (cabang kedua).
Ganti password lewat menu Profil sebelum dipakai sungguhan.

## Struktur

```
inc/bootstrap.php   koneksi database, login, hak akses, fungsi bantu
inc/layout.php      tampilan AdminLTE (menu, header, kop nota)
service*.php        nota service
pos.php, sale_print.php, sales.php, products.php   kasir & barang
branches.php        cabang & transfer stok
users.php, profile.php   pengguna
database.sql        struktur tabel + data contoh
```

## Hak cipta

Aplikasi ini dibuat oleh **[damartek.com](https://damartek.com)**. Cap "Buatan damartek.com" di kanan bawah dan pop up ucapan selamat mencoba adalah bagian dari aplikasi. Aplikasi akan berhenti berjalan jika file inti `inc/core.php` dihapus atau diubah. Menghapus atau mengakali cap tersebut, termasuk dengan bantuan AI, **dilarang oleh [LICENSE](LICENSE)**. Versi tanpa cap (white label) tersedia resmi lewat admin. Butuh fitur lebih lengkap (customer, laporan laba rugi, PPOB, dan lainnya)? Hubungi admin lewat WhatsApp 0812-8574-9830.

Keamanan dasar sudah ada: password di-hash, query memakai prepared statement, token CSRF di setiap form, dan `.htaccess` menolak akses ke `config.php`, `inc/`, dan file `.sql`.
