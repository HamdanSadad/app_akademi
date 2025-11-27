# SI Akademik - Setup & Testing Guide

## Prerequisites

- XAMPP (Apache + MySQL)
- Database: `database_universitas`
- PHP 7.4+

## Quick Setup

### 1. Folder Permissions

```powershell
# Create upload directories
New-Item -ItemType Directory -Path "C:\xampp\htdocs\pert7\private_uploads\absensi" -Force
New-Item -ItemType Directory -Path "C:\xampp\htdocs\pert7\uploads\buku" -Force
New-Item -ItemType Directory -Path "C:\xampp\htdocs\pert7\storage\logs" -Force

# Set write permissions (dev only; use stricter for production)
icacls "C:\xampp\htdocs\pert7\private_uploads" /grant Everyone:(OI)(CI)F /T
icacls "C:\xampp\htdocs\pert7\uploads" /grant Everyone:(OI)(CI)F /T
icacls "C:\xampp\htdocs\pert7\storage\logs" /grant Everyone:(OI)(CI)F /T
```

### 2. Run Migrations

```powershell
# Via PHP CLI
cd C:\xampp\htdocs\pert7
& 'C:\xampp\php\php.exe' migrations\run.php
```

Or via phpMyAdmin: import `migrations/create_schema.sql` to `database_universitas`.

### 3. Create Test Users (via phpMyAdmin SQL or register page)

```sql
-- Insert test users (run in phpMyAdmin on database_universitas)
INSERT INTO users (username, password, role) VALUES
('admin', SHA2('Admin@123', 256), 'admin'),
('dosen1', SHA2('Dosen@123', 256), 'dosen'),
('mhs1', SHA2('Mhs@123456', 256), 'mahasiswa');

-- Insert sample matakuliah
INSERT INTO matakuliah (kodemk, namamk, sks, dosen_id) VALUES
(101, 'Pemrograman Web', 3, 2),
(102, 'Basis Data', 2, 2);

-- Enroll student to matakuliah
INSERT INTO enrollments (user_id, matakuliah_id) VALUES
(3, 1), (3, 2);

-- Add schedule
INSERT INTO jadwal (matakuliah_id, dosen_id, day_of_week, start_time, end_time) VALUES
(1, 2, 1, '08:00:00', '10:00:00'),
(2, 2, 3, '13:00:00', '15:00:00');
```

## Testing Flows

### Flow 1: Mahasiswa Absensi

1. Login: http://localhost/pert7/login.php (username: `mhs1`, password: `Mhs@123456`)
2. Navigate to Absensi menu
3. Select Mata Kuliah from dropdown (should show enrolled matakuliah)
4. Click "Check-in" → allow camera → take photo
5. Verify: Photo saved, timestamp recorded, riwayat updated

### Flow 2: Dosen Absensi

1. Login: http://localhost/pert7/login.php (username: `dosen1`, password: `Dosen@123`)
2. Navigate to Absensi menu
3. Select Mata Kuliah dropdown (should show matakuliah where dosen_id = user_id)
4. Check-in/Check-out with camera
5. Verify: Works without enrollment requirement

### Flow 3: Admin View Absensi

1. Login as admin
2. Navigate to Absensi menu (shows different URL: `/absensi/admin.php`)
3. See gallery of all attendance records with thumbnails
4. Click thumbnail to view full photo

### Flow 4: Matakuliah Management

1. Login as admin
2. Go to Matakuliah → Edit any matakuliah
3. Assign dosen from dropdown
4. Save and verify dosen_id in DB

### Flow 5: User Registration & Filter

1. Visit: http://localhost/pert7/register.php
2. Register with new username (modern UI)
3. Go to Matakuliah → use search to filter by name/code
4. Verify filtering works

## Key Files Modified

- `absensi/index.php` - Mahasiswa/Dosen UI with matakuliah dropdown
- `absensi/save_image.php` - Server validation + logging
- `absensi/admin.php` - Admin gallery view (cards instead of table)
- `matakuliah/edit.php` - Add dosen_id field
- `matakuliah/index.php` - Add search/filter
- `register.php` - Modern theme
- `views/sidebar.php` - Route admin to admin.php absensi
- `views/header.php` - Modern navbar with brand
- `views/footer.php` - Footer + small JS helpers
- `assets/css/style.css` - Brand colors (red/blue/white)

## Error Troubleshooting

### "Gagal kirim gambar: Unexpected token..."

- Check: `storage/logs/absensi_errors.log`
- Ensure `private_uploads/absensi` folder exists and is writable
- Check browser console (F12 Network tab) for actual response

### "Anda tidak terdaftar di mata kuliah ini"

- Mahasiswa must be enrolled via `admin/enrollments.php`
- Check `enrollments` table: `SELECT * FROM enrollments WHERE user_id = ?`

### "Anda tidak mengajar mata kuliah ini"

- Dosen's `matakuliah.dosen_id` must match OR `jadwal.dosen_id` must match
- Check: `SELECT * FROM matakuliah WHERE id = ?` and look at `dosen_id`

### Matakuliah dropdown empty

- For mahasiswa: check `enrollments` table
- For dosen: check `matakuliah.dosen_id` or `jadwal.dosen_id`

## Database Schema (Key Tables)

### absensi

```sql
id, user_id, role, date, matakuliah_id, check_in, check_in_image, check_out, check_out_image, created_at, updated_at
```

### matakuliah

```sql
id, kodemk, namamk, sks, dosen_id (nullable)
```

### enrollments

```sql
id, user_id, matakuliah_id
```

### jadwal

```sql
id, matakuliah_id, dosen_id (nullable), day_of_week (1-7), start_time, end_time
```

## Next Steps (Optional Enhancements)

- [ ] Add attendance report generation (CSV export)
- [ ] Add photo face detection validation
- [ ] Add time-window enforcement (currently debugging mode allows anytime)
- [ ] Add dashboard statistics (admin, dosen)
- [ ] Add mobile app or PWA wrapper
- [ ] Add email notifications on attendance
