# ASTRONET API Documentation (v1)

Base URL (Laragon Virtual Host): `http://astronet.test/api/v1`  
Base URL (Localhost Subfolder): `http://localhost/astronet/api/v1`

---

## Standard Response Format

### Success Response
```json
{
  "success": true,
  "message": "Pesan sukses.",
  "data": {}
}
```

### Error Response
```json
{
  "success": false,
  "message": "Deskripsi error.",
  "error_code": "ERROR_CODE",
  "errors": {
    "field": ["Pesan validasi"]
  }
}
```

### Authentication Header
Endpoint privat menerima autentikasi melalui salah satu dari dua mekanisme berikut:
1. Header `Authorization: Bearer <access_token>` (direkomendasikan untuk integrasi SPA / `fetch()`).
2. Cookie `HttpOnly` (`astronet_session`) yang otomatis diset saat login/register pada domain yang sama.

---

## 1. System Health

### 1.1 Health Check
- **Method:** `GET`
- **URL:** `/api/v1/health`
- **Auth:** Public
- **Fungsi:** Memeriksa status API dan koneksi database MySQL.
- **Response Sukses (`200`):**
```json
{
  "success": true,
  "message": "ASTRONET API is operational.",
  "data": {
    "service": "ASTRONET Backend API",
    "php_version": "8.3.20",
    "database": "connected",
    "timestamp": "2026-11-26T04:00:00+07:00"
  }
}
```
- **Response Error (`503`):** `database: "disconnected"` apabila MySQL tidak dapat dijangkau.

---

## 2. Authentication & User Account

### 2.1 Register
- **Method:** `POST`
- **URL:** `/api/v1/auth/register`
- **Auth:** Public (Rate limit: 10 req / 10 menit per IP)
- **Fungsi:** Mendaftarkan akun baru, memvalidasi keunikan email & username, melakukan hashing password (`password_hash`), dan mengembalikan access token.
- **Request Body:**
```json
{
  "username": "astronaut01",
  "email": "astronaut01@example.com",
  "full_name": "Budi Santoso",
  "password": "Password123",
  "confirm_password": "Password123"
}
```
- **Validasi:**
  - `username`: wajib, 3–30 karakter (`a-z`, `A-Z`, `0-9`, `.`, `_`, `-`), diawali huruf/angka, unik.
  - `email`: wajib, format email valid, maks 150 karakter, unik.
  - `full_name`: opsional, 2–100 karakter.
  - `password`: wajib, 8–128 karakter, minimal 1 huruf dan 1 angka.
  - `confirm_password`: wajib, harus sama dengan `password`.
- **Response Sukses (`201`):**
```json
{
  "success": true,
  "message": "Registrasi akun berhasil.",
  "data": {
    "user": {
      "id": 1,
      "username": "astronaut01",
      "email": "astronaut01@example.com",
      "full_name": "Budi Santoso",
      "avatar_url": null,
      "total_xp": 0,
      "email_verified": false,
      "email_verified_at": null,
      "status": "active",
      "last_login_at": "2026-11-26 04:00:00",
      "created_at": "2026-11-26 04:00:00"
    },
    "token": {
      "access_token": "<64-char-hex-token>",
      "token_type": "Bearer",
      "expires_at": "2026-11-27 04:00:00",
      "expires_in_seconds": 86400
    }
  }
}
```
- **Response Error:** `422 VALIDATION_ERROR`, `409 DUPLICATE_ACCOUNT`, `429 RATE_LIMIT_EXCEEDED`.

### 2.2 Login
- **Method:** `POST`
- **URL:** `/api/v1/auth/login`
- **Auth:** Public (Rate limit: 10 req / 5 menit per IP)
- **Fungsi:** Autentikasi pengguna menggunakan `username` atau `email` (field `identifier`, `username`, atau `email`) serta verifikasi password via `password_verify()`.
- **Request Body:**
```json
{
  "identifier": "astronaut01",
  "password": "Password123"
}
```
- **Validasi:** `identifier` (wajib), `password` (wajib).
- **Response Sukses (`200`):** Sama seperti response register (`user` + `token`).
- **Response Error:** `401 AUTH_FAILED`, `403 AUTH_FAILED` (akun suspended), `422 VALIDATION_ERROR`, `429 RATE_LIMIT_EXCEEDED`.

### 2.3 Logout
- **Method:** `POST`
- **URL:** `/api/v1/auth/logout`
- **Auth:** Bearer Token / Session Cookie
- **Fungsi:** Mencabut token aktif pada database (`revoked_at = NOW()`) dan menghapus cookie sesi.
- **Response Sukses (`200`):** `{"success": true, "message": "Logout berhasil.", "data": null}`
- **Response Error:** `401 UNAUTHORIZED` / `INVALID_TOKEN`.

### 2.4 Current User (`/auth/me`)
- **Method:** `GET`
- **URL:** `/api/v1/auth/me`
- **Auth:** Bearer Token / Session Cookie
- **Fungsi:** Mengambil data user yang sedang login (tanpa `password_hash`).
- **Response Sukses (`200`):** `{"success": true, "message": "Data pengguna berhasil diambil.", "data": {"user": {...}}}`
- **Response Error:** `401 UNAUTHORIZED`.

---

## 3. Forgot Password, Email Verification Code (OTP) & Reset Password

### 3.1 Forgot Password
- **Method:** `POST`
- **URL:** `/api/v1/auth/forgot-password`
- **Auth:** Public (Rate limit: 5 req / 10 menit per IP; cooldown resend 60 detik)
- **Fungsi:** Membuat kode verifikasi 6 digit yang aman (`random_int`), menyimpannya dalam bentuk hash di `email_verification_codes`, dan mengirimkannya ke email pengguna via SMTP. Response dibuat generik agar tidak membocorkan daftar email terdaftar.
- **Request Body:**
```json
{
  "email": "astronaut01@example.com"
}
```
- **Validasi:** `email` wajib dan format valid.
- **Response Sukses (`200`):**
```json
{
  "success": true,
  "message": "Jika email terdaftar di sistem kami, kode verifikasi telah dikirimkan ke email Anda.",
  "data": {
    "email_masked": "as*********@example.com",
    "purpose": "password_reset",
    "expires_in_minutes": 10
  }
}
```
- **Response Error:** `422 VALIDATION_ERROR`, `429 OTP_COOLDOWN` / `RATE_LIMIT_EXCEEDED`, `502 EMAIL_SEND_FAILED`.

### 3.2 Request Verification Code (General)
- **Method:** `POST`
- **URL:** `/api/v1/auth/request-verification-code`
- **Auth:** Public (Rate limit: 5 req / 10 menit per IP)
- **Fungsi:** Mengirim kode OTP 6 digit untuk `password_reset` atau `email_verification`.
- **Request Body:**
```json
{
  "email": "astronaut01@example.com",
  "purpose": "email_verification"
}
```
- **Validasi:** `email` wajib, `purpose` opsional (`password_reset` | `email_verification`, default `password_reset`).
- **Response Sukses (`200`):** Sama seperti 3.1.

### 3.3 Verify Verification Code (OTP)
- **Method:** `POST`
- **URL:** `/api/v1/auth/verify-code`
- **Auth:** Public (Rate limit: 10 req / 10 menit per IP; maks 5 salah percobaan per kode)
- **Fungsi:** Memvalidasi kode OTP 6 digit, masa berlaku, jumlah percobaan, dan status penggunaan. Untuk `password_reset`, mengembalikan `reset_token` sekali pakai yang berlaku 15 menit.
- **Request Body:**
```json
{
  "email": "astronaut01@example.com",
  "code": "482910",
  "purpose": "password_reset"
}
```
- **Validasi:** `email` wajib, `code` wajib tepat 6 digit angka, `purpose` (`password_reset` | `email_verification`).
- **Response Sukses (`200`):**
```json
{
  "success": true,
  "message": "Kode verifikasi berhasil diverifikasi.",
  "data": {
    "verified": true,
    "purpose": "password_reset",
    "email": "astronaut01@example.com",
    "reset_token": "<64-char-hex-token>",
    "reset_expires_at": "2026-11-26 04:15:00"
  }
}
```
- **Response Error:** `422 OTP_INVALID` (kode salah/expired/sudah digunakan), `429 OTP_LOCKED` (batas percobaan habis).

### 3.4 Reset Password
- **Method:** `POST`
- **URL:** `/api/v1/auth/reset-password`
- **Auth:** Public (wajib menyertakan `reset_token` sah dari tahap verifikasi OTP; Rate limit: 5 req / 10 menit)
- **Fungsi:** Mengubah password dengan `password_hash()`, menandai token reset sudah terpakai (`used_at = NOW()`) agar tidak bisa dipakai ulang, dan mencabut seluruh session/token aktif milik user tersebut.
- **Request Body:**
```json
{
  "email": "astronaut01@example.com",
  "reset_token": "<64-char-hex-token>",
  "new_password": "NewPassword123",
  "confirm_password": "NewPassword123"
}
```
- **Validasi:** `email`, `reset_token`, `new_password` (strong_password), `confirm_password` (same:new_password).
- **Response Sukses (`200`):**
```json
{
  "success": true,
  "message": "Password berhasil direset. Silakan login menggunakan password baru Anda.",
  "data": null
}
```
- **Response Error:** `422 PASSWORD_RESET_FAILED` (token tidak valid, expired, sudah digunakan, atau password sama dengan password lama).

---

## 4. Profile & Account Management

### 4.1 Get Profile & Score Akhir
- **Method:** `GET`
- **URL:** `/api/v1/profile`
- **Auth:** Protected
- **Fungsi:** Mengambil profil user, akumulasi Score Akhir (`total_xp`), rata-rata skor quiz, riwayat attempt terbaru, ringkasan progress belajar, serta status 3 badge pencapaian (sesuai halaman `profile` pada UI Figma).
- **Response Sukses (`200`):** Mengembalikan `user`, `score_akhir`, `learning_summary`, dan `badges`.

### 4.2 Update Profile
- **Method:** `PUT`
- **URL:** `/api/v1/profile`
- **Auth:** Protected
- **Request Body:**
```json
{
  "username": "astronaut_pro",
  "full_name": "Budi Santoso",
  "avatar_url": "/assets/avatars/rocket-1.png"
}
```
- **Response Sukses (`200`):** Mengembalikan data `user` terbaru.
- **Response Error:** `409 PROFILE_UPDATE_FAILED` (username sudah dipakai), `422 VALIDATION_ERROR`.

### 4.3 Change Password (Logged-in User)
- **Method:** `POST`
- **URL:** `/api/v1/profile/change-password`
- **Auth:** Protected
- **Request Body:**
```json
{
  "current_password": "Password123",
  "new_password": "NewPassword456",
  "confirm_password": "NewPassword456"
}
```
- **Fungsi:** Memverifikasi password lama, menyimpan hash password baru, dan mencabut semua sesi aktif.
- **Response Sukses (`200`):** `{"success": true, "message": "Password berhasil diubah. Silakan login ulang dengan password baru Anda.", "data": null}`

---

## 5. Learning Topics & Materials

### 5.1 List Learning Topics
- **Method:** `GET`
- **URL:** `/api/v1/topics`
- **Auth:** Public (opsional Auth untuk menyertakan `user_progress` per topik)
- **Fungsi:** Mengambil daftar topik pembelajaran aktif beserta jumlah materi dan progress user (jika login).

### 5.2 List Learning Materials
- **Method:** `GET`
- **URL:** `/api/v1/materials`
- **Query Parameters (opsional):**
  - `topic` — filter berdasarkan slug topik (`planetarium` atau `artikel-astronomi`)
  - `type` — filter tipe materi (`planetarium` atau `article`)
  - `q` — pencarian kata kunci pada judul/ringkasan
- **Auth:** Public (opsional Auth untuk menyertakan `user_progress`)
- **Fungsi:** Mengambil daftar materi planetarium & artikel beserta ringkasan telemetri dan link quiz terkait.

### 5.3 Get Material Detail
- **Method:** `GET`
- **URL:** `/api/v1/materials/{slug}` (contoh: `/api/v1/materials/bumi`)
- **Auth:** Public (opsional Auth; jika login, otomatis mencatat akses materi pada `learning_progress`)
- **Fungsi:** Mengembalikan konten lengkap materi, URL video pembelajaran, profil telemetri planet (`celestial_profile`: jarak, rotasi, revolusi, suhu, atmosfer, geografi, air), serta info quiz terkait.
- **Response Error:** `404 MATERIAL_NOT_FOUND`.

### 5.4 Update Material Learning Progress
- **Method:** `POST`
- **URL:** `/api/v1/materials/{slug}/progress`
- **Auth:** Protected
- **Request Body:**
```json
{
  "status": "completed",
  "progress_percent": 100,
  "video_watched": true
}
```
- **Validasi:** `status` (`not_started` | `in_progress` | `completed`), `progress_percent` (`0..100`), `video_watched` (boolean).
- **Response Sukses (`200`):** Mengembalikan status progress materi terbaru.

---

## 6. Quiz, Scoring & Quiz History

### 6.1 List Quizzes
- **Method:** `GET`
- **URL:** `/api/v1/quizzes`
- **Query Parameters:** `topic` (opsional, slug topik)
- **Auth:** Public (opsional Auth untuk menyertakan `user_best`)
- **Fungsi:** Mengambil seluruh quiz aktif lengkap dengan jumlah soal, total XP maksimal, dan modul terkait.

### 6.2 Get Quiz Detail
- **Method:** `GET`
- **URL:** `/api/v1/quizzes/{slug}` (contoh: `/api/v1/quizzes/quiz-bumi`)
- **Query Parameters:** `include_questions=true|false` (opsional)
- **Auth:** Public (opsional Auth)
- **Keamanan:** Soal yang dikembalikan **tidak pernah** menyertakan `is_correct` maupun `explanation`.

### 6.3 Start / Resume Quiz Attempt
- **Method:** `POST`
- **URL:** `/api/v1/quizzes/{slug}/start`
- **Auth:** Protected
- **Fungsi:** Membuat record `quiz_attempts` berstatus `in_progress` dengan batas waktu (`expires_at`), atau melanjutkan sesi `in_progress` yang masih aktif. Mengembalikan `attempt_id` serta daftar pertanyaan dan pilihan jawaban **tanpa** kunci jawaban.
- **Response Sukses (`201` baru / `200` resume):** Mengembalikan `resumed`, `attempt`, `quiz`, `questions`, dan `saved_answers`.

### 6.4 Save Single Answer (Incremental HUD Mode)
- **Method:** `POST`
- **URL:** `/api/v1/quiz-attempts/{attemptId}/answer`
- **Auth:** Protected (hanya pemilik attempt)
- **Fungsi:** Menyimpan jawaban satu per satu (atau menandai soal dilewati via `is_skipped: true`), mendukung tombol *"Kunci Jawaban & Lanjut"* dan *"Lewati Soal"* pada desain UI Figma. Tidak membocorkan benar/salah sebelum quiz disubmit.
- **Request Body:**
```json
{
  "question_id": 1,
  "selected_option_id": 2,
  "is_skipped": false
}
```
- **Response Error:** `403`, `404`, `409` (attempt sudah selesai), `422` (waktu habis / soal atau opsi tidak valid).

### 6.5 Submit Quiz & Server-Side Scoring
- **Method:** `POST`
- **URL:** `/api/v1/quiz-attempts/{attemptId}/submit`
- **Auth:** Protected (hanya pemilik attempt)
- **Fungsi:** Mengunci attempt dalam transaksi database (`SELECT ... FOR UPDATE`), memvalidasi jawaban, menghitung benar/salah/dilewati, `score_percentage`, `xp_earned`, `max_streak`, status `passed`, memperbarui `users.total_xp` (berdasarkan XP terbaik per quiz), dan memperbarui `learning_progress`. Mencegah double-submit (`409 ALREADY_SUBMITTED`).
- **Request Body (opsional jika sudah kirim via `/answer`, atau kirim sekaligus di sini):**
```json
{
  "answers": [
    { "question_id": 1, "selected_option_id": 2, "is_skipped": false },
    { "question_id": 2, "selected_option_id": 7, "is_skipped": false },
    { "question_id": 3, "selected_option_id": null, "is_skipped": true }
  ]
}
```
- **Response Sukses (`200`):** Mengembalikan ringkasan `attempt`, `quiz`, `user_total_xp`, serta `review` lengkap (opsi terpilih, opsi benar, status benar/salah, XP yang diperoleh, dan `explanation`).
- **Response Error:** `403`, `404`, `409 ALREADY_SUBMITTED`, `422`.

### 6.6 Get Quiz Attempt Result
- **Method:** `GET`
- **URL:** `/api/v1/quiz-attempts/{attemptId}/result`
- **Auth:** Protected (hanya pemilik attempt)
- **Fungsi:** Mengambil hasil detail dan pembahasan attempt yang sudah selesai (`completed`).

### 6.7 Get Quiz History
- **Method:** `GET`
- **URL:** `/api/v1/quiz-history`
- **Query Parameters:** `limit` (default 20, maks 100), `quiz` (opsional, filter slug quiz)
- **Auth:** Protected
- **Fungsi:** Mengambil riwayat pengerjaan quiz pengguna serta skor terbaik per quiz.

---

## 7. Learning Progress Summary

### 7.1 Get Overall Learning Progress
- **Method:** `GET`
- **URL:** `/api/v1/progress`
- **Auth:** Protected
- **Fungsi:** Mengambil ringkasan keseluruhan progress belajar (`summary`), rincian progress per topik (`by_topic`), dan status per materi (`materials`: `not_started`, `in_progress`, `completed`, `video_watched`, `quiz_passed`, `best_quiz_score`).
