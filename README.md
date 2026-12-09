# SATRIA — STEBIA

**SATRIA (Sistem Akuntabilitas dan Tata Kelola Mutu Perguruan Tinggi)** adalah aplikasi penjaminan mutu internal STEBIA untuk pengelolaan standar, evaluasi diri, Audit Mutu Internal (AMI), temuan, Rapat Tinjauan Manajemen (RTM), dan monitoring PPEPP.

> **Status: starter kit / fondasi pengembangan.** Repositori ini belum merupakan sistem SPMI lengkap dan belum boleh langsung dianggap siap produksi. Modul standar, evaluasi diri, alur audit, tindak lanjut temuan, RTM, PPEPP, serta pengujian keamanan dan penerimaan masih perlu dikembangkan.

## Teknologi

- Backend: Laravel 12, PHP 8.2+, REST API, Laravel Sanctum
- Frontend: Next.js 15, React 19, TypeScript
- Database: MySQL 8
- Deployment sasaran: VPS / hosting sendiri

## Struktur repositori

- `backend/` — API Laravel, model, migration, seeder, middleware, dan route.
- `frontend/` — aplikasi web Next.js.
- `docker-compose.yml` — layanan MySQL untuk pengembangan lokal.
- `backend/.env.example` — contoh konfigurasi backend (aman untuk di-commit; bukan kredensial aktif).
- `frontend/.env.local.example` — contoh konfigurasi frontend lokal.
- `backend/.env.production.example` dan `frontend/.env.production.example` — template awal untuk domain produksi; ganti semua domain dan kredensial contoh sebelum dipakai.

## Persyaratan

- PHP 8.2 atau lebih baru beserta ekstensi Laravel yang diperlukan.
- Composer.
- Node.js versi LTS yang kompatibel dengan Next.js 15.
- MySQL 8 (atau Docker Desktop untuk menjalankan MySQL dari Compose).

## Menjalankan backend (pengembangan lokal)

1. Clone repositori, lalu siapkan backend:

   ```bash
   cd backend
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

   Direktori backend sekarang sudah memiliki kerangka minimum Laravel 12 dan dependensi Sanctum di `composer.json`; **jangan menjalankan `composer create-project` atau `php artisan install:api` lagi**, karena akan berpotensi menimpa/menambah file yang sudah disediakan.

2. Siapkan MySQL. Dari root repositori, buat file `.env` untuk Docker Compose (file ini tidak boleh di-commit):

   ```dotenv
   DB_PASSWORD=password-kuat-untuk-user
   DB_ROOT_PASSWORD=password-kuat-untuk-root
   ```

   Jalankan database:

   ```bash
   docker compose up -d
   ```

   Pastikan nilai `DB_PASSWORD` di `backend/.env` sama dengan nilai pada root `.env`. Konfigurasi database backend: database `simutu_institut`, username `simutu_user`, host `127.0.0.1`, port `3306`.

3. Jalankan migration dan seed data awal:

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

   API lokal berjalan di `http://localhost:8000`. Seeder membuat akun administrator contoh hanya ketika `APP_ENV=local` atau `testing`; kredensialnya tercantum di bawah.

   API lokal berjalan di `http://localhost:8000`.

## Menjalankan frontend (pengembangan lokal)

Buka terminal baru:

```bash
cd frontend
npm install
cp .env.local.example .env.local
npm run dev
```

Aplikasi web berjalan di `http://localhost:3000`. Pastikan `NEXT_PUBLIC_API_URL` mengarah ke base API Laravel, misalnya `http://localhost:8000/api/v1`.

## Akun seeder pengembangan

Seeder starter kit membuat akun contoh:

- Email: `admin@simutu.test`
- Password: `ChangeMe123!`

Akun ini hanya dibuat pada lingkungan lokal/pengujian. Password default hanya untuk mesin pengembangan; ganti segera dan jangan gunakan kredensial contoh di server publik. Pada produksi, seeder tidak membuat akun admin otomatis. Buat akun admin produksi melalui proses provisioning terkontrol sebelum aplikasi dibuka.

## Catatan konfigurasi autentikasi

Starter kit saat ini menggunakan Sanctum dengan bearer token yang disimpan frontend di localStorage untuk menyederhanakan pengembangan awal. **Ini belum merupakan konfigurasi autentikasi produksi yang direkomendasikan.** Sebelum digunakan dengan data nyata, migrasikan ke pola Sanctum SPA berbasis cookie HttpOnly, HTTPS, CSRF, konfigurasi CORS dan stateful domains yang ketat. Jangan menyimpan token sensitif di localStorage untuk deployment produksi.

## Keamanan sebelum produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`, dan gunakan `APP_KEY` yang unik.
- Gunakan HTTPS; atur cookie Secure, domain session, CORS, dan Sanctum stateful domains sesuai domain resmi.
- Jangan commit `.env`, `.env.local`, password, token, private key, dump database, atau dokumen institusi.
- Jangan membuka port MySQL ke internet publik.
- Terapkan backup database dan berkas bukti secara rutin, serta uji proses pemulihannya.
- Tambahkan otorisasi per peran dan unit, audit trail yang memadai, validasi unggahan, pembatasan akses dokumen, dan pengujian keamanan sebelum dipakai dengan data nyata.
- Pertahankan riwayat audit dan versi instrumen/standar; jangan menghapus catatan audit yang sudah disahkan.

## Modul standar mutu (fondasi awal)

Sudah tersedia migration untuk tabel `standards` dan `standard_indicators`, model relasi, API daftar/detail/tambah/perbarui standar, API pengelolaan indikator, serta halaman frontend `/standards`. Endpoint memerlukan autentikasi Sanctum dan permission `standards.view` atau `standards.manage`.

Endpoint utama:

- `GET /api/v1/standards` — daftar, pencarian, filter status/institusi, dan pagination.
- `GET /api/v1/standards/{id}` — detail standar beserta indikator.
- `POST /api/v1/standards` dan `PUT /api/v1/standards/{id}` — tambah/perbarui standar.
- `POST /api/v1/standards/{id}/indicators` — tambah indikator.
- `PUT` dan `DELETE /api/v1/standards/{id}/indicators/{indicator}` — perbarui/hapus indikator.

Fitur ini masih fondasi CRUD. Versioning standar yang immutable, alur persetujuan, pemetaan resmi SN Dikti dan instrumen akreditasi, serta pembatasan akses berdasarkan unit belum selesai. Sebelum dipakai untuk data institusi, lengkapi pengujian integrasi dan uji alur persetujuan.

Prioritas berikutnya: pemetaan SN Dikti/akreditasi/standar internal, evaluasi diri, perencanaan dan pelaksanaan AMI, bukti audit, temuan dan verifikasi tindak lanjut, RTM, PPEPP, notifikasi, serta ekspor laporan PDF/Excel. Setiap alur perlu diuji dengan skenario pengguna dan persetujuan berjenjang.

## Menjalankan pengujian backend

Dari direktori `backend`, jalankan:

```bash
composer test
```

Konfigurasi PHPUnit menggunakan SQLite in-memory. Pastikan ekstensi PHP `pdo_sqlite` tersedia pada mesin pengujian.

## Modul Evaluasi Diri (fondasi awal)

Sudah tersedia alur awal evaluasi diri yang mencakup pembuatan periode evaluasi, penilaian indikator standar, uraian kekuatan/kelemahan dan rencana tindak lanjut, unggah bukti secara privat, pengajuan, serta verifikasi atau pengembalian oleh peninjau.

Endpoint utama:

- `GET /api/v1/self-evaluations` dan `GET /api/v1/self-evaluations/{id}` — daftar dan detail evaluasi.
- `POST /api/v1/self-evaluations` — membuat periode evaluasi.
- `PUT /api/v1/self-evaluations/{id}` — memperbarui periode selama masih dapat diedit.
- `POST /api/v1/self-evaluations/{id}/results` — menyimpan capaian indikator.
- `POST /api/v1/self-evaluations/{id}/results/{result}/evidences` — unggah bukti (PDF, DOC/DOCX, XLS/XLSX, JPG/JPEG, PNG; maksimal 10 MB).
- `POST /api/v1/self-evaluations/{id}/submit` — mengajukan evaluasi untuk ditinjau.
- `POST /api/v1/self-evaluations/{id}/review` — verifikasi atau kembalikan dengan catatan.

Bukti disimpan pada disk privat Laravel dan tidak dipublikasikan sebagai URL terbuka. Endpoint dilindungi permission `self-evaluation.view`, `self-evaluation.manage`, dan `self-evaluation.review`. Halaman daftar dan detail tersedia pada `/self-evaluations`.

Modul ini merupakan alur dasar, belum mencakup penugasan evaluasi otomatis per unit/program studi, matriks pemetaan akreditasi, tanda tangan elektronik, atau dashboard rekap lintas unit. Pengaturan kewenangan per unit dan kebijakan retensi bukti harus dituntaskan sebelum produksi.

## Kontribusi dan deployment

Pengembangan dilakukan melalui commit pada branch `main`. Sebelum deploy, tinjau perubahan, backup database, tarik kode terbaru di VPS, pasang dependensi, jalankan migration secara terencana, lalu build dan restart layanan. Template konfigurasi produksi tersedia sebagai `.env.production.example` di backend dan frontend. Salin menjadi file environment aktif pada server, ganti seluruh placeholder domain/password, atur `APP_KEY`, `APP_DEBUG=false`, HTTPS, dan hak akses direktori sebelum build/deploy. Perintah deployment spesifik akan disertakan setelah konfigurasi server dan mekanisme hosting ditetapkan.
