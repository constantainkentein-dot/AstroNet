# ASTRONET Backend — Setup, Konfigurasi & Laporan Pengujian

Dokumen ini menjelaskan arsitektur folder, desain database, aturan scoring, konfigurasi Laragon (Apache, PHP, MySQL, SMTP), cara menjalankan test, serta hal-hal yang perlu disiapkan sebelum integrasi frontend.

---

## 1. Struktur Folder Backend

```text
C:\laragon\www\astronet\
├── .htaccess                  # Rewrite request ke public/index.php & proteksi direktori internal/.env
├── .env                       # Konfigurasi environment lokal (terproteksi oleh .htaccess)
├── .env.example               # Template konfigurasi environment
├── .gitignore                 # Daftar file/folder yang diabaikan Git
├── composer.json              # Dependensi PHPMailer & PSR-4 autoloading
├── composer.lock              # Lockfile dependensi Composer
├── vendor/                    # Paket Composer (PHPMailer v6.12.0)
├── public/
│   ├── .htaccess              # Front controller rewrite & preserve Authorization header
│   └── index.php              # Entry point API, CORS allowlist, error handler, router dispatch
├── config/
│   ├── app.php                # Konfigurasi aplikasi, timezone, TTL token, OTP, CORS
│   ├── database.php           # Konfigurasi koneksi MySQL PDO
│   └── mail.php               # Konfigurasi SMTP / PHPMailer
├── routes/
│   └── api.php                # Definisi seluruh route API v1 & middleware
├── src/
│   ├── Core/
│   │   ├── Database.php       # Koneksi PDO singleton + sinkronisasi timezone MySQL
│   │   ├── Env.php            # Loader file .env
│   │   ├── Request.php        # Parser HTTP request, JSON body, header Authorization, IP
│   │   ├── Response.php       # Formatter response JSON konsisten + security headers
│   │   ├── Router.php         # Dispatcher route dinamis + pipeline middleware
│   │   └── Validator.php      # Validasi input reusable
│   ├── Helpers/
│   │   └── Security.php       # Generator OTP/token CSPRNG, SHA-256 hash, masking email
│   ├── Middleware/
│   │   ├── AuthMiddleware.php         # Validasi Bearer token / cookie sesi wajib login
│   │   ├── OptionalAuthMiddleware.php # Pengayaan data jika user sudah login
│   │   └── RateLimitMiddleware.php    # Rate limiting berbasis MySQL per IP + aksi
│   ├── Models/
│   │   ├── AuthTokenRepository.php
│   │   ├── MaterialRepository.php
│   │   ├── ProgressRepository.php
│   │   ├── QuizAttemptRepository.php
│   │   ├── QuizRepository.php
│   │   ├── RateLimitRepository.php
│   │   ├── TopicRepository.php
│   │   ├── UserRepository.php
│   │   └── VerificationCodeRepository.php
│   ├── Services/
│   │   ├── AuthService.php            # Register, login, logout, profile, change password
│   │   ├── LearningService.php        # Topik, materi, telemetri planet, learning progress
│   │   ├── MailService.php            # Pengiriman OTP via PHPMailer SMTP / local log
│   │   ├── PasswordResetService.php   # Forgot password, validasi OTP, single-use reset token
│   │   └── QuizService.php            # Start/resume attempt, save answer, server-side scoring
│   └── Controllers/
│       ├── AuthController.php
│       ├── HealthController.php
│       ├── MaterialController.php
│       ├── PasswordResetController.php
│       ├── ProfileController.php
│       ├── ProgressController.php
│       ├── QuizController.php
│       └── TopicController.php
├── database/
│   ├── schema.sql             # DDL lengkap 13 tabel MySQL (InnoDB, utf8mb4, FK, index)
│   └── seed.sql               # Data kurikulum ASTRONET (2 topik, 11 materi, 8 quiz x 10 soal)
├── storage/
│   └── logs/                  # Log aplikasi & log mail lokal (terproteksi .htaccess)
├── tests/
│   └── api_test.php           # Suite pengujian integrasi & keamanan end-to-end
└── docs/
    ├── API_DOCUMENTATION.md   # Dokumentasi lengkap seluruh endpoint API
    └── SETUP_AND_TESTING.md   # Panduan setup, konfigurasi & laporan testing
```

---

## 2. Database & Aturan Scoring

### Ringkasan Tabel (`astronet_db`)
1. `users` — Akun pengguna, `password_hash`, `total_xp`, `email_verified_at`, status.
2. `auth_tokens` — Token sesi/Bearer tersimpan sebagai hash SHA-256 (`token_hash`), mendukung `revoked_at` dan `expires_at`.
3. `email_verification_codes` — Hash kode OTP 6 digit (`code_hash`), penghitung `attempts`, `max_attempts`, `expires_at`, `reset_token_hash`, dan `used_at`.
4. `rate_limits` — Pembatasan request sensitif per IP dan aksi.
5. `learning_topics` — Topik pembelajaran (`planetarium`, `artikel-astronomi`).
6. `learning_materials` — 8 modul planetarium (`matahari`, `merkurius`, `venus`, `bumi`, `mars`, `saturnus`, `uranus`, `neptunus`) dan 3 artikel astronomi, lengkap dengan URL video YouTube.
7. `celestial_profiles` — Data telemetri astronomi per modul planetarium (jarak, waktu rotasi, revolusi, suhu, atmosfer, geografi, air, highlight fact).
8. `quizzes` — 8 quiz yang terhubung ke modul planetarium (`passing_score = 70.00`, `time_limit_minutes = 15`).
9. `questions` — 80 soal (10 soal per quiz) dengan tingkat kesulitan (`mudah`, `sedang`, `sulit`), `xp_reward`, dan `explanation`.
10. `question_options` — 320 opsi jawaban (`A`, `B`, `C`, `D`) dengan flag `is_correct`.
11. `quiz_attempts` — Riwayat sesi pengerjaan quiz per user (`in_progress`, `completed`, `expired`).
12. `quiz_answers` — Detail jawaban per soal dalam sebuah attempt.
13. `learning_progress` — Status belajar per user & materi (`not_started`, `in_progress`, `completed`, `video_watched`, `quiz_passed`, `best_quiz_score`).

### Aturan Perhitungan Scoring (Server-Side)
- Seluruh penilaian dihitung di backend (`QuizService::submitAttempt`) menggunakan transaksi dan penguncian baris (`SELECT ... FOR UPDATE`) agar aman dari manipulasi nilai maupun submit ganda.
- **XP per Soal:** Berdasarkan kolom `questions.xp_reward` (Mudah = 100 XP, Sedang = 150 XP, Sulit = 200 XP) hanya jika jawaban benar.
- **Persentase Nilai:** `ROUND((correct_count / total_questions) * 100, 2)`.
- **Kelulusan (`passed`):** `score_percentage >= quizzes.passing_score` (default `70.00%`).
- **Max Streak:** Jumlah jawaban benar berturut-turut terpanjang dalam urutan soal pada attempt tersebut.
- **Total Score ASTRONET (`users.total_xp`):** Dihitung dari **jumlah XP terbaik (`MAX(xp_earned)`) per quiz yang berstatus `completed`** agar pengguna terdorong memperbaiki skor tanpa bisa melakukan XP farming berulang-ulang pada quiz yang sama.

---

## 3. Cara Import Database

Database sudah berhasil diimport saat pengerjaan, namun jika ingin mengimport ulang di kemudian hari:

### Via Command Line (MySQL Laragon)
```powershell
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 -e "SOURCE C:/laragon/www/astronet/database/schema.sql; SOURCE C:/laragon/www/astronet/database/seed.sql;"
```

### Via HeidiSQL / phpMyAdmin
1. Jalankan terlebih dahulu `database/schema.sql`.
2. Setelah database `astronet_db` terbentuk, jalankan `database/seed.sql`.

---

## 4. Konfigurasi PHP, MySQL & Laragon

- **PHP:** Mendukung PHP 8.1+ (teruji pada PHP 8.1.10 Apache & PHP 8.3.20 CLI) dengan ekstensi `pdo_mysql`, `openssl`, `mbstring`, dan `json` aktif.
- **MySQL:** Host `127.0.0.1`, port `3306`, database `astronet_db`, user `root` (sesuai `.env`).
- **Apache via Laragon:**
  - Folder `C:\laragon\www\astronet` sudah langsung dapat diakses melalui `http://localhost/astronet/api/v1/health`.
  - Untuk mengaktifkan virtual host cantik `http://astronet.test/api/v1/health`, klik **Reload** (atau **Stop -> Start All**) di aplikasi Laragon agar Laragon men-generate `auto.astronet.test.conf` dan memperbarui file `hosts` Windows.

---

## 5. Konfigurasi SMTP (PHPMailer)

PHPMailer (`phpmailer/phpmailer` v6.12.0) sudah terpasang di `vendor/`.

Untuk mengaktifkan pengiriman email OTP nyata ke inbox pengguna:
1. Buka file `C:\laragon\www\astronet\.env`.
2. Ubah konfigurasi berikut sesuai provider SMTP Anda (misalnya Gmail App Password, Mailtrap, Brevo, atau SMTP hosting):
   ```env
   MAIL_ENABLED=true
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_ENCRYPTION=tls
   MAIL_USERNAME=email-anda@gmail.com
   MAIL_PASSWORD=app-password-16-digit
   MAIL_FROM_ADDRESS=email-anda@gmail.com
   MAIL_FROM_NAME=ASTRONET E-Learning
   ```
3. Catatan: Saat `MAIL_ENABLED=false` (mode pengembangan lokal), `MailService` menulis preview email beserta kode OTP ke `storage/logs/mail.log` tanpa mengirimkannya melalui jaringan SMTP.

---

## 6. Cara Melakukan Testing

1. Pastikan MySQL dan Apache di Laragon berjalan.
2. Jalankan perintah berikut dari terminal:
   ```powershell
   php C:\laragon\www\astronet\tests\api_test.php http://localhost/astronet
   ```
3. Daftar lengkap endpoint dapat dilihat pada [API_DOCUMENTATION.md](file:///C:/laragon/www/astronet/docs/API_DOCUMENTATION.md).

---

## 7. Laporan Hasil Pengujian

### Fitur yang Telah Berhasil Diuji (38/38 Passed)
Pengujian otomatis (`tests/api_test.php`) dijalankan langsung terhadap **Laragon Apache (`Apache/2.4.63` + `PHP 8.1.10`)** dan **MySQL `8.0.30`** pada `http://localhost/astronet`, serta terhadap PHP built-in server (`PHP 8.3.20`):
- Koneksi database & health check (`GET /api/v1/health`)
- Daftar topik, 8 modul planetarium + 3 artikel, detail telemetri planetarium & video pembelajaran
- Keamanan payload quiz (`is_correct` & `explanation` dipastikan tidak bocor sebelum submit)
- Register akun, validasi input (`422`), pencegahan duplikasi email/username (`409`), proteksi `password_hash`
- Login via username maupun email, penolakan password salah (`401`)
- Autentikasi Bearer token via Apache `mod_rewrite` + `Authorization` header
- Get & Update profil, Change Password (mencabut seluruh token aktif)
- Alur Forgot Password -> OTP 6 digit -> validasi kode salah (`422`) -> kunci brute-force setelah 5 kali salah (`429`) -> verifikasi kode valid -> `reset_token` -> Reset Password -> pencabutan seluruh sesi lama & penolakan pemakaian ulang `reset_token`
- Alur Verifikasi Email (`purpose=email_verification`)
- Start/resume quiz attempt, proteksi kepemilikan attempt (`403` untuk user lain), simpan jawaban bertahap (`/answer`), skip soal, submit final (`/submit`), perhitungan skor/XP/streak server-side, penolakan double submit (`409`), detail review pembahasan, riwayat quiz, dan pembaruan `Score Akhir` di profil
- Pembaruan dan ringkasan `learning_progress` per materi dan per topik
- Logout dan pencabutan token
- Proteksi akses langsung via HTTP ke `.env`, `config/database.php`, dan `src/Core/Database.php` (`403 Forbidden`)
- Pengecekan syntax PHP (`php -l`) pada seluruh file PHP: 0 syntax error

### Fitur yang Belum Dapat Diuji Secara Live
- **Pengiriman Email SMTP Nyata:** Pengiriman via server SMTP eksternal (seperti Gmail/Mailtrap) belum diuji secara live karena kredensial SMTP asli belum dikonfigurasi di `.env` (`MAIL_ENABLED=false`). Mekanisme integrasi PHPMailer sudah terpasang dan jalur pembuatan OTP, templating email HTML ASTRONET, cooldown resend, expiry, brute-force lock, serta reset password sudah teruji end-to-end melalui mode `local_log`.

---

## 8. Hal yang Perlu Anda Lakukan Sebelum Integrasi Frontend

1. **Isi Kredensial SMTP** di `C:\laragon\www\astronet\.env` dan ubah `MAIL_ENABLED=true`, lalu uji 1x alur Forgot Password agar memastikan email OTP masuk ke inbox.
2. **Reload Laragon** jika ingin memakai domain `http://astronet.test` (atau langsung gunakan `http://localhost/astronet`).
3. **Sesuaikan `CORS_ALLOWED_ORIGINS`** di `.env` apabila frontend nantinya dijalankan pada port atau domain lain (misalnya Vite/Live Server).
4. **Siapkan Aset Gambar Lokal** pada frontend sesuai path `cover_image_url` di database (atau sesuaikan path asset jika diperlukan).
5. Saat mengembangkan frontend, ikuti kontrak request/response di `docs/API_DOCUMENTATION.md`.
