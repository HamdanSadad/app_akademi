# 🚀 SI AKADEMIK - QUICK START

## Langkah Cepat (5 menit)

### 1. Setup Folder & Permission

Jalankan di PowerShell (Admin):

```powershell
cd C:\xampp\htdocs\pert7
New-Item -ItemType Directory -Path "private_uploads\absensi" -Force
New-Item -ItemType Directory -Path "uploads\buku" -Force
New-Item -ItemType Directory -Path "storage\logs" -Force

icacls "private_uploads" /grant Everyone:(OI)(CI)F /T
icacls "uploads" /grant Everyone:(OI)(CI)F /T
icacls "storage\logs" /grant Everyone:(OI)(CI)F /T
```

### 2. Jalankan Migrations

```powershell
& 'C:\xampp\php\php.exe' migrations\run.php
```

### 3. Seed Test Data

- Buka browser: http://localhost/pert7/login.php
- Login: `admin` / `Admin@123`
- Buka: http://localhost/pert7/admin/seed_testdata.php
- Klik tombol `🚀 Jalankan Seeding`

### 4. Mulai Testing!

- **Admin**: http://localhost/pert7/admin/index.php (user: `admin`, pass: `Admin@123`)
- **Dosen**: http://localhost/pert7/dosen/index.php (user: `dosen1`, pass: `Dosen@123`)
- **Mahasiswa**: http://localhost/pert7/mahasiswa/index.php (user: `mhs1`, pass: `Mhs@123456`)

---

## 🎯 Test Scenarios

### Scenario 1: Mahasiswa Absensi

1. Login sebagai `mhs1`
2. Klik menu "Absensi"
3. Pilih mata kuliah dari dropdown (e.g., "Pemrograman Web")
4. Klik "Check-in" → izinkan kamera → ambil foto
5. Lihat hasil di riwayat

### Scenario 2: Dosen Absensi & Review

1. Login sebagai `dosen1`
2. Klik menu "Absensi"
3. Pilih mata kuliah yang diajarkan
4. Check-in dan Check-out dengan foto
5. Admin view: http://localhost/pert7/absensi/admin.php (galeri thumbnail)

### Scenario 3: Admin Management

1. Login sebagai `admin`
2. **Matakuliah**: Cari/filter mata kuliah, edit untuk assign dosen
3. **Enrollments**: Enroll mahasiswa ke mata kuliah
4. **Jadwal**: Buat jadwal kelas (hari, jam)
5. **Absensi Gallery**: Lihat semua foto absensi

### Scenario 4: Register User Baru

1. Buka: http://localhost/pert7/register.php
2. Isi form, pilih role (default: Mahasiswa)
3. Login dengan akun baru

---

## 📊 Database Schema (Quick Reference)

### users

```
id, username, password (SHA256), role (admin|dosen|mahasiswa), created_at
```

### matakuliah

```
id, kodemk, namamk, sks, dosen_id (nullable), created_at
```

### absensi

```
id, user_id, role, date, matakuliah_id, check_in (time), check_in_image (filename), check_out (time), check_out_image (filename), created_at, updated_at
```

### enrollments

```
id, user_id, matakuliah_id
```

### jadwal

```
id, matakuliah_id, dosen_id, day_of_week (1-7), start_time, end_time
```

---

## 🔑 Test Credentials

| Username | Password   | Role      |
| -------- | ---------- | --------- |
| admin    | Admin@123  | Admin     |
| dosen1   | Dosen@123  | Dosen     |
| dosen2   | Dosen@123  | Dosen     |
| mhs1     | Mhs@123456 | Mahasiswa |
| mhs2     | Mhs@123456 | Mahasiswa |
| mhs3     | Mhs@123456 | Mahasiswa |

---

## ❌ Troubleshooting

### Error: "Gagal kirim gambar: Unexpected token"

**Solusi:**

1. Periksa folder `private_uploads/absensi` ada dan writable
2. Lihat log: `storage/logs/absensi_errors.log`
3. Buka browser console (F12 → Network tab) untuk melihat respon server

### Dropdown Matakuliah Kosong (Mahasiswa)

**Solusi:**

- Pastikan mahasiswa sudah di-enroll via `admin/enrollments.php`
- Check: di database → `SELECT * FROM enrollments WHERE user_id = ?`

### Dosen Tidak Bisa Absen

**Solusi:**

- Assign dosen ke matakuliah: Matakuliah → Edit → pilih dosen
- Atau buat jadwal dengan `dosen_id`

### CSS/Styling Tidak Muncul

**Solusi:**

- Clear browser cache (Ctrl+Shift+Delete)
- Restart Apache
- Cek link stylesheet di `views/header.php` → `/pert7/assets/css/style.css`

---

## 📁 Key Files

- **absensi**: `/absensi/index.php` (UI), `/absensi/save_image.php` (API), `/absensi/admin.php` (admin view)
- **matakuliah**: `/matakuliah/index.php`, `/matakuliah/add.php`, `/matakuliah/edit.php`
- **auth**: `/lib/auth.php`, `/lib/functions.php`
- **theme**: `/assets/css/style.css` (red/blue/white)
- **views**: `/views/header.php`, `/views/sidebar.php`, `/views/footer.php`

---

## ✅ Checklist Berhasil

- [ ] Folder upload/log dibuat dan writable
- [ ] Migrations dijalankan (SHOW TABLES: absensi, enrollments, jadwal ada)
- [ ] Test data di-seed (6 users, 4 matakuliah, 6 enrollments, 4 jadwal)
- [ ] Login berhasil untuk semua role
- [ ] Mahasiswa bisa pilih matakuliah & absen
- [ ] Dosen bisa absen untuk matakuliah yang diajarkan
- [ ] Admin bisa view galeri absensi
- [ ] Admin bisa assign dosen ke matakuliah
- [ ] Search/filter matakuliah berfungsi
- [ ] Modern UI konsisten (red/blue/white theme)

---

## 🎓 Features Overview

| Feature                     | Admin     | Dosen     | Mahasiswa       |
| --------------------------- | --------- | --------- | --------------- |
| View Matakuliah             | ✓         | ✓         | ✓               |
| Edit Matakuliah             | ✓         | ✗         | ✗               |
| Absensi Check-in/out        | ✓         | ✓         | ✓               |
| Pilih Matakuliah saat Absen | ✗         | ✓ (milik) | ✓ (enroll)      |
| View Absensi Gallery        | ✓ (semua) | ✗         | ✗ (hanya milik) |
| Manage Enrollments          | ✓         | ✗         | ✗               |
| Manage Jadwal               | ✓         | ✗         | ✗               |
| Download Buku/Materi        | ✓         | ✓         | ✓               |
| Upload Buku/Materi          | ✓         | ✓         | ✗               |

---

**Good luck! 🎉**
