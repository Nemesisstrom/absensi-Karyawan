# Aplikasi Absensi Karyawan - Laravel 10 + Mazer

Aplikasi absensi karyawan modern dengan fitur lengkap berbasis Progressive Web App (PWA).

## 🚀 Fitur Utama

- ✅ Login Multi Role (Admin & Karyawan)
- ✅ Dashboard Interaktif
- ✅ Absensi dengan QR Code & GPS Validation
- ✅ Device Fingerprinting
- ✅ Notifikasi WhatsApp Real-time
- ✅ Laporan Absensi PDF & Excel
- ✅ Progressive Web App (PWA)
- ✅ Cron Job Otomatis
- ✅ Manajemen Karyawan
- ✅ Pengaturan Sistem

## 🛠️ Teknologi

- Laravel 10
- PHP 8.1+
- MySQL
- Bootstrap 5
- Mazer Dashboard Template
- QR Code Scanner
- GPS Geolocation
- WhatsApp API Integration

## Instalasi lokal (Windows)

1. Pasang PHP 8.1+, Composer, Node.js LTS/npm, dan MySQL atau MariaDB.
2. Ekstrak project, buka terminal di folder project, lalu pasang dependency:

   ```powershell
   composer install
   npm install
   ```

3. Buat konfigurasi lokal dan siapkan database kosong:

   ```powershell
   Copy-Item .env.example .env
   ```

   Isi koneksi database di `.env`, kemudian jalankan:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   ```

   `migrate --seed` ditujukan untuk database lokal baru. Seeder membuat akun demo dengan password `password`; jangan gunakan kredensial demo di lingkungan produksi.

4. Buat aset frontend untuk penggunaan biasa:

   ```powershell
   npm run build
   ```

5. Jalankan Laravel:

   ```powershell
   php artisan serve
   ```

   Buka alamat yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`.

### Pengembangan frontend

Saat mengubah CSS atau JavaScript, jalankan Vite di satu terminal:

```powershell
npm run dev
```

Biarkan proses tersebut berjalan, lalu jalankan `php artisan serve` di terminal lain. Untuk berhenti, tekan `Ctrl+C`.

## Produksi: migrasi dan scheduler

Setelah deployment, jalankan migrasi:

```sh
php artisan migrate --force
```

Alpha diproses oleh scheduler setiap menit. Aktifkan pemanggil scheduler di host produksi:

```cron
* * * * * cd /path/ke/project && php artisan schedule:run >> /dev/null 2>&1
```

Di Windows, buat task terjadwal yang menjalankan `php artisan schedule:run` dari direktori project dan ulangi setiap satu menit. Scheduler Laravel sudah mendaftarkan `absensi:mark-absent`; tanpa pemanggil host ini, proses otomatis tidak berjalan.
