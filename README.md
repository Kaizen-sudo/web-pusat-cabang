# 🏢 Portal Karyawan Internal

Website portal internal untuk perusahaan cabang dengan fitur lengkap untuk manajemen karyawan, chat internal, pengumuman, dan kalender event.

## 📋 Fitur Utama

### 🔐 Authentication & Authorization
- Login/Logout dengan session management
- Password hashing menggunakan MD5
- Auto-update status online/offline
- Role-based access control (Admin, Manager, HRD, User)

### 👥 Manajemen Karyawan
- Direktori karyawan dengan search/filter
- Profil karyawan dengan foto avatar inisial
- Status online/offline/away
- Edit profil (no_hp, bio)

### 💬 Chat Internal
- Chat real-time dengan auto-refresh (polling 5 detik)
- Daftar percakapan dengan unread counter
- Tandai pesan sudah dibaca
- Notifikasi pesan baru di navbar

### 📢 Pengumuman
- Lihat semua pengumuman
- Manager/HRD dapat menambah dan menghapus pengumuman
- Informasi pembuat dan tanggal pengumuman

### 📅 Kalender Event
- Lihat event berdasarkan bulan
- Manager/HRD dapat menambah dan menghapus event
- Detail event: judul, deskripsi, tanggal, lokasi

### 👑 Admin Panel
- Kelola data user (CRUD)
- Generate email otomatis dari nama
- Reset password user
- Hapus user (kecuali admin utama)

## 🏗️ Stack Teknologi

| Komponen | Teknologi |
|----------|-----------|
| Backend | PHP Native (tanpa framework) |
| Database | MariaDB |
| Frontend | HTML, CSS, JavaScript (Vanilla) |
| Server | Nginx + PHP-FPM |
| Container | Docker (richarvey/nginx-php-fpm) |

## 📁 Struktur File

```
web cabang 2/
├── init.sql                      # Database schema + dummy data
├── db.php                        # Database connection
├── style.css                     # Custom styles
├── script.js                     # JavaScript utilities
├── login.php                     # Login page
├── logout.php                    # Logout handler
├── dashboard.php                 # Main dashboard
├── employees.php                 # Employee directory
├── profile.php                   # User profile
├── chat.php                      # Chat list
├── chat_detail.php               # Individual chat
├── announcements.php             # View announcements
├── calendar.php                  # View calendar
├── admin_panel.php               # Admin user management
├── manage_announcements.php      # Manage announcements (Manager/HRD)
├── manage_calendar.php           # Manage events (Manager/HRD)
└── README.md                     # This file
```

## 🚀 Deployment di Docker

### Prerequisites
- Docker sudah terinstall
- Container `db-a` (MariaDB) sudah berjalan
- Container `web-a` (richarvey/nginx-php-fpm) sudah dikonfigurasi

### Langkah Deployment

#### 1. Inisialisasi Database

Masuk ke container database atau gunakan MySQL client:

```bash
# Jika menggunakan MySQL CLI dari host
mysql -h db-a -u root -p < init.sql

# Atau copy file ke container dan execute
docker cp init.sql db-a:/tmp/init.sql
docker exec -it db-a mysql -u root < /tmp/init.sql
```

#### 2. Copy File ke Web Container

```bash
# Copy semua file ke volume web
docker cp . web-a:/var/www/html/

# Atau jika menggunakan volume mount:
# File otomatis tersedia di /home/bm/docker-data/web/
```

#### 3. Set Permissions (jika perlu)

```bash
docker exec -it web-a chown -R www-data:www-data /var/www/html
docker exec -it web-a chmod -R 755 /var/www/html
```

#### 4. Akses Website

Buka browser dan akses:
```
http://localhost:8080
```

## 🔑 Default Login Credentials

| Email | Password | Role | Jabatan |
|-------|----------|------|---------|
| budi@cabang.local | 123456 | admin | Manager |
| siti@cabang.local | 123456 | user | Staff IT |
| dewi@cabang.local | 123456 | user | HRD |
| andi@cabang.local | 123456 | user | Staff Marketing |
| rina@cabang.local | 123456 | user | Staff Finance |

## ⚙️ Konfigurasi Database

File `db.php` menggunakan konfigurasi berikut:

```php
DB_HOST = 'db-a'      // Docker link ke container database
DB_NAME = 'cabang'    // Nama database
DB_USER = 'root'      // User database
DB_PASS = ''          // Password (kosong)
```

## 📊 Level Akses User

### Admin (role='admin')
- ✅ Akses semua fitur
- ✅ Admin Panel untuk kelola user
- ✅ Tambah, edit, hapus user
- ✅ Reset password user

### Manager/HRD (jabatan='Manager' atau 'HRD')
- ✅ Akses dashboard, chat, pengumuman, kalender
- ✅ Kelola pengumuman (manage_announcements.php)
- ✅ Kelola event (manage_calendar.php)
- ❌ Tidak bisa akses Admin Panel

### User Biasa
- ✅ Akses dashboard, chat, pengumuman, kalender
- ✅ Lihat direktori karyawan
- ✅ Edit profil sendiri
- ❌ Tidak bisa kelola pengumuman/event
- ❌ Tidak bisa akses Admin Panel

## 🎨 Desain & UI

- **Warna Utama**: `#667eea` (Ungu)
- **Responsive**: Mobile-friendly design
- **Navbar**: Sticky di atas dengan menu sesuai role
- **Cards**: Card-based layout untuk data
- **Status Indicator**: Hijau (online), Merah (offline), Kuning (away)
- **Badge**: Notifikasi pesan belum dibaca

## 🔧 Troubleshooting

### Database Connection Failed
```
Error: Database connection failed
```
**Solusi**: Pastikan container `db-a` berjalan dan dapat diakses dari `web-a`

### Login Tidak Berhasil
```
Error: Email tidak terdaftar / Password salah
```
**Solusi**: 
1. Pastikan database sudah diinisialisasi dengan `init.sql`
2. Cek apakah user ada di tabel `users`
3. Password default: `123456`

### Halaman Blank/Error 500
```
Error: Internal Server Error
```
**Solusi**:
1. Cek PHP error log di container
2. Pastikan semua file ter-copy dengan benar
3. Cek permissions file

### Chat Tidak Auto-Refresh
```
Error: Pesan tidak muncul real-time
```
**Solusi**:
1. Cek JavaScript console untuk error
2. Pastikan polling interval berjalan (5 detik)
3. Cek koneksi database

## 📝 Catatan Penting

1. **Password Hashing**: Menggunakan MD5 sesuai requirement project existing
2. **Email Auto-Generate**: Format `nama.lengkap@cabang.local` (lowercase, spasi jadi titik)
3. **Session Timeout**: Session akan hilang saat browser ditutup (default PHP session)
4. **File Upload**: Fitur upload foto belum diimplementasikan (menggunakan avatar inisial)
5. **Docker Network**: Container `web-a` harus terhubung ke `db-a` via Docker link

## 🛡️ Security Considerations

⚠️ **PENTING**: Project ini menggunakan MD5 untuk password hashing sesuai requirement existing system. Untuk production, disarankan menggunakan `password_hash()` dan `password_verify()` dari PHP.

Rekomendasi keamanan tambahan:
- Implementasi HTTPS/SSL
- Rate limiting untuk login
- Input validation dan sanitization
- CSRF protection
- XSS prevention

## 📄 License

Internal use only - Portal Karyawan Cabang

---

**Dibuat untuk**: Portal Internal Perusahaan Cabang  
**Stack**: PHP Native + MariaDB + Docker  
**Version**: 1.0.0
