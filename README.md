# SIMUTU — Sistem Informasi Penjaminan Mutu

Repositori pengembangan aplikasi SIMUTU Institut.

## Rilis awal

- **SIMUTU v0.1 – Starter Kit** tersedia sebagai arsip `simutu-v0.1-starter-kit.zip` di root repositori.
- Stack: Laravel 12 REST API, Laravel Sanctum, MySQL 8, Next.js 15, TypeScript.
- Status: fondasi awal untuk pengembangan; belum merupakan aplikasi produksi lengkap.

## Struktur paket

Ekstrak arsip untuk mendapatkan direktori `backend/`, `frontend/`, dan `docker-compose.yml`. Petunjuk instalasi dan catatan keamanan tersedia di dalam `simutu-v0.1/README.md` pada arsip.

## Alur pengembangan

Seluruh perubahan berikutnya akan dikerjakan pada repositori ini melalui commit Git. Setelah perubahan siap, deploy dengan menarik (`git pull`) versi terbaru ke VPS/hosting, lalu jalankan langkah migrasi/build yang dicantumkan pada setiap rilis.

## Keamanan

Jangan commit file `.env`, kredensial, token, dump database, atau data pribadi. Gunakan `.env` lokal/produksi yang tidak dilacak Git. Ganti kredensial contoh sebelum penggunaan dan aktifkan HTTPS serta backup berkala.