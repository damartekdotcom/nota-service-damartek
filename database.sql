-- Nota Service Damartek Live: struktur database + data contoh
-- Impor lewat phpMyAdmin atau: mysql -u root nota_damartek < database.sql
SET NAMES utf8mb4;

CREATE TABLE branches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(80) NOT NULL,
  alamat VARCHAR(255) DEFAULT NULL,
  telp VARCHAR(30) DEFAULT NULL,
  is_pusat TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  nama VARCHAR(80) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'kasir',
  branch_id INT NOT NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  k VARCHAR(50) PRIMARY KEY,
  v TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  barcode VARCHAR(50) DEFAULT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  harga_beli DECIMAL(14,2) NOT NULL DEFAULT 0,
  harga_jual DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stocks (
  product_id INT NOT NULL,
  branch_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  PRIMARY KEY (product_id, branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_transfers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  from_branch INT NOT NULL,
  to_branch INT NOT NULL,
  qty INT NOT NULL,
  catatan VARCHAR(255) DEFAULT NULL,
  user_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_nota VARCHAR(30) NOT NULL UNIQUE,
  branch_id INT NOT NULL,
  user_id INT NOT NULL,
  customer VARCHAR(80) DEFAULT NULL,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  diskon DECIMAL(14,2) NOT NULL DEFAULT 0,
  bayar DECIMAL(14,2) NOT NULL DEFAULT 0,
  kembali DECIMAL(14,2) NOT NULL DEFAULT 0,
  metode VARCHAR(20) NOT NULL DEFAULT 'tunai',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sale_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  product_id INT NOT NULL,
  nama VARCHAR(120) NOT NULL,
  qty INT NOT NULL,
  harga DECIMAL(14,2) NOT NULL,
  modal DECIMAL(14,2) NOT NULL DEFAULT 0,
  KEY sale_id (sale_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_nota VARCHAR(30) NOT NULL UNIQUE,
  branch_id INT NOT NULL,
  customer VARCHAR(80) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  merek VARCHAR(60) DEFAULT NULL,
  model VARCHAR(80) DEFAULT NULL,
  imei VARCHAR(60) DEFAULT NULL,
  kelengkapan VARCHAR(255) DEFAULT NULL,
  keluhan TEXT,
  estimasi DECIMAL(14,2) NOT NULL DEFAULT 0,
  dp DECIMAL(14,2) NOT NULL DEFAULT 0,
  teknisi_id INT DEFAULT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'diterima',
  garansi_hari INT NOT NULL DEFAULT 0,
  user_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  selesai_at DATETIME DEFAULT NULL,
  diambil_at DATETIME DEFAULT NULL,
  KEY branch_status (branch_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  service_id INT NOT NULL,
  tipe VARCHAR(10) NOT NULL DEFAULT 'jasa',
  product_id INT DEFAULT NULL,
  nama VARCHAR(120) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  harga DECIMAL(14,2) NOT NULL DEFAULT 0,
  KEY service_id (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  service_id INT NOT NULL,
  status VARCHAR(20) NOT NULL,
  catatan VARCHAR(255) DEFAULT NULL,
  user_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY service_id (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Data contoh ----------
INSERT INTO branches (id,kode,nama,alamat,telp,is_pusat) VALUES
 (1,'PST','Toko Pusat','Jl. Contoh No. 1, Kota Demo','0800-0000-0001',1),
 (2,'CB2','Cabang Kedua','Jl. Contoh No. 2, Kota Demo','0800-0000-0002',0);

-- Semua akun demo memakai password: demo123
INSERT INTO users (username,nama,password_hash,role,branch_id) VALUES
 ('superadmin','Pemilik Toko','$2y$10$qgCWRtaBgurYHDcYZgEa5uiSXoDLydEPMRLFQm72apz/wOpUJeDxe','superadmin',1),
 ('admin','Admin Pusat','$2y$10$qgCWRtaBgurYHDcYZgEa5uiSXoDLydEPMRLFQm72apz/wOpUJeDxe','admin',1),
 ('kasir','Kasir Pusat','$2y$10$qgCWRtaBgurYHDcYZgEa5uiSXoDLydEPMRLFQm72apz/wOpUJeDxe','kasir',1),
 ('teknisi','Teknisi Pusat','$2y$10$qgCWRtaBgurYHDcYZgEa5uiSXoDLydEPMRLFQm72apz/wOpUJeDxe','teknisi',1),
 ('kasir2','Kasir Cabang','$2y$10$qgCWRtaBgurYHDcYZgEa5uiSXoDLydEPMRLFQm72apz/wOpUJeDxe','kasir',2);

INSERT INTO settings (k,v) VALUES
 ('nama_toko','Nota Service Damartek Live'),
 ('alamat_toko','Jl. Contoh No. 1, Kota Demo'),
 ('telp_toko','0800-0000-0001'),
 ('catatan_nota','Barang service yang tidak diambil lebih dari 30 hari\nbukan tanggung jawab toko. Terima kasih.');

INSERT INTO products (id,barcode,nama,harga_beli,harga_jual) VALUES
 (1,'899000000001','Charger 20W Type-C',45000,75000),
 (2,'899000000002','Kabel Data Type-C 1m',12000,25000),
 (3,'899000000003','Tempered Glass 6.5"',5000,20000),
 (4,'899000000004','Earphone 3.5mm',15000,35000),
 (5,'899000000005','Baterai Universal 4000mAh',90000,150000);

INSERT INTO stocks (product_id,branch_id,qty) VALUES
 (1,1,10),(2,1,25),(3,1,40),(4,1,12),(5,1,5),
 (1,2,4),(2,2,10),(3,2,15);
