# 🗑️ LaporSampah — Sistem Pelaporan Sampah Liar

Sistem pelaporan sampah liar berbasis web menggunakan PHP & MySQL.

---

## 📸 Screenshot

### Halaman Utama (Warga)

> _Screenshot halaman utama — ganti baris ini dengan:_
> `![Halaman Utama](screenshots/halaman-utama.png)`

---

### Form Laporan

> _Screenshot form laporan — ganti baris ini dengan:_
> `![Form Laporan](screenshots/form-laporan.png)`

---

### Cek Status Laporan

> _Screenshot halaman cek status — ganti baris ini dengan:_
> `![Cek Status](screenshots/cek-status.png)`

---

### Dashboard Admin

> _Screenshot dashboard admin — ganti baris ini dengan:_
> `![Dashboard Admin](screenshots/dashboard-admin.png)`

---

### Modal Detail Laporan

> _Screenshot modal detail — ganti baris ini dengan:_
> `![Detail Laporan](screenshots/detail-laporan.png)`

---

> 💡 **Cara menambahkan screenshot:**
>
> 1. Buat folder `screenshots/` di root project
> 2. Simpan foto dengan nama sesuai di atas
> 3. Ganti baris _italic_ dengan sintaks `![Alt](screenshots/nama-file.png)`

---

## 📁 Struktur File

```
sampah-liar/
├── index.php           ← Halaman publik (lapor & cek status)
├── config.php          ← Konfigurasi database & fungsi global
├── database.sql        ← Schema & data awal database
├── uploads/            ← Folder penyimpanan foto (auto-create)
├── admin/
│   ├── login.php       ← Halaman login admin
│   ├── dashboard.php   ← Dashboard admin + grafik
│   ├── api.php         ← Endpoint AJAX
│   └── logout.php      ← Proses logout
└── README.md
```

---

## ⚙️ Cara Instalasi

### 1. Persiapan Server

- PHP 7.4+ atau 8.x
- MySQL 5.7+ atau MariaDB 10.x
- Web server: Apache/Nginx (XAMPP/Laragon/WAMP)
- Ekstensi PHP: PDO, PDO_MySQL, fileinfo, gd

### 2. Setup Database

```sql
-- Buka phpMyAdmin atau MySQL CLI, jalankan:
source /path/to/sampah-liar/database.sql
```

Atau buka `database.sql` di phpMyAdmin → Import.

### 3. Konfigurasi

Edit `config.php` sesuai environment:

```php
define('DB_HOST', 'localhost');    // Host database
define('DB_USER', 'root');         // Username MySQL
define('DB_PASS', '');             // Password MySQL
define('DB_NAME', 'sampah_liar'); // Nama database
```

### 4. Folder Upload

Pastikan folder `uploads/` bisa ditulis:

```bash
chmod 755 uploads/
# atau di Windows: klik kanan → Properties → Security → Write
```

### 5. Akses Aplikasi

- **Halaman Warga:** `http://localhost/sampah-liar/`
- **Admin Login:** `http://localhost/sampah-liar/admin/login.php`

---

## 🔐 Login Admin Default

| Field    | Value      |
| -------- | ---------- |
| Username | `admin`    |
| Password | `password` |

> **Penting:** Ganti password setelah instalasi!
>
> Buat hash baru: `echo password_hash('passwordbaru', PASSWORD_DEFAULT);`
> Lalu update di tabel `admin`.

---

## ✨ Fitur Lengkap

### Halaman Warga (index.php)

- ✅ Form laporan dengan validasi
- ✅ Deteksi GPS otomatis (browser geolocation)
- ✅ Peta interaktif OpenStreetMap
- ✅ Upload foto drag & drop
- ✅ Cek status laporan dengan kode
- ✅ Timeline tracking status
- ✅ Statistik real-time (total, selesai, diproses)

### Dashboard Admin (dashboard.php)

- ✅ Statistik kartu (total, menunggu, selesai, darurat)
- ✅ Grafik tren laporan 7 hari (Chart.js)
- ✅ Grafik distribusi jenis sampah (Donut chart)
- ✅ Tabel laporan dengan filter & pencarian
- ✅ Pagination
- ✅ Modal detail laporan + peta GPS
- ✅ Update status laporan
- ✅ Catatan admin
- ✅ Tracking otomatis setiap perubahan status

---

## 🗄️ Struktur Database

| Tabel      | Fungsi                           |
| ---------- | -------------------------------- |
| `admin`    | Data akun administrator          |
| `laporan`  | Data laporan sampah dari warga   |
| `tracking` | Riwayat perubahan status laporan |
| `petugas`  | Data petugas lapangan            |

---

## 🔧 Kustomisasi

### Ganti Nama Kota/Instansi

Di `index.php` cari:

```php
define('APP_NAME', 'LaporSampah');
```

### Tambah Admin

```sql
INSERT INTO admin (username, password, nama, email)
VALUES ('adminbaru', '$2y$10$...hash...', 'Nama Admin', 'email@contoh.com');
```

### Pengaturan Upload

Di `config.php`:

```php
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // Ubah batas ukuran file
```

---

## 📱 Responsif

Tampilan dioptimalkan untuk desktop dan mobile.

---

## 🛡️ Keamanan

- Password admin di-hash dengan bcrypt
- Input disanitasi dengan `htmlspecialchars` & `strip_tags`
- File upload divalidasi MIME type
- Query menggunakan PDO prepared statements
- Session-based authentication untuk admin
