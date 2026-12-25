# Daily Report Supervisor RWWD — AI Automation System (Laravel 11 + MySQL + Gemini API)

Sistem web untuk mengubah laporan harian WhatsApp supervisor (yang formatnya berbeda-beda, typo, atau terpotong) menjadi data MySQL yang rapi, tervalidasi, dan siap di-export ke Excel bulanan persis mengikuti format `Daily report Supervisor [Bulan] [Tahun].xlsx`.

## Persyaratan Sistem
- **PHP >= 8.2** (dengan ekstensi `zip`, `gd`, `xml`, `mbstring`, `pdo_mysql` aktif — bawaan XAMPP/Laragon/Herd)
- **Composer**
- **MySQL 8 / MariaDB 10+**
- **Gemini API Key** (Gratis dari https://aistudio.google.com/apikey)

## Langkah Instalasi (5 Menit)

1. **Ekstrak ZIP** ke folder kerja kamu (misal `C:\xampp\htdocs\dailyreport-rwwd-ai` atau `~/Sites/dailyreport-rwwd-ai`).
2. **Install dependency Laravel & PhpSpreadsheet** lewat terminal/CMD di dalam folder proyek:
   ```bash
   composer install
   ```
3. **Buat file konfigurasi `.env` & Generate App Key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows CMD biasa, gunakan `copy .env.example .env`)*
4. **Buat Database MySQL** bernama `dailyreport_rwwd` (lewat phpMyAdmin / Navicat / Adminer).
5. **Edit file `.env`**, isi koneksi MySQL dan API Key Gemini kamu:
   ```env
   DB_DATABASE=dailyreport_rwwd
   DB_USERNAME=root
   DB_PASSWORD=

   GEMINI_API_KEY=AIzaSy...paste_api_key_kamu_di_sini...
   GEMINI_MODEL=gemini-2.5-flash
   ```
6. **Jalankan Migrasi & Seeder** (otomatis mengisi 96 Master Equipment + 22 Supervisor + 72 Foreman + 115 Operator):
   ```bash
   php artisan migrate --seed
   ```
   *(Alternatif: tersedia juga file `database/sql/dailyreport_rwwd_master.sql` jika ingin import manual lewat Navicat/phpMyAdmin).*
7. **Jalankan Server Aplikasi:**
   ```bash
   php artisan serve
   ```
   Buka browser dan akses: **http://127.0.0.1:8000**

## Integrasi Bot WhatsApp (Webhook Siap Pakai)
Endpoint sudah tersedia di:
- **URL:** `POST https://domain-kamu.com/api/webhook/whatsapp`
- **Header:** `X-Webhook-Secret: rwwd_secret_token_2026` (sesuai `WA_WEBHOOK_SECRET` di `.env`)
- **Body JSON:** `{ "sender": "62812xxxx", "message": "isi chat laporan supervisor..." }`

Setiap pesan yang masuk dari Bot WA akan diproses Gemini AI dan disimpan sebagai **Draft** di menu **Antrean WA Bot** agar kamu bisa meninjau dan klik **Approve** terlebih dahulu sebelum masuk ke laporan bulanan resmi.
