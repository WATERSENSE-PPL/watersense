# Checklist: File yang Dibutuhkan dari Pembuat Fitur Login

Proyek: **WaterSense** (Laravel)
Fitur saya: **Histori Data (Pengawas Kawasan)** dan **Monitoring Real-time EC (Teknisi Operasional)**

Tujuan: kode fitur saya menyesuaikan dengan nama kolom, rute, layout, dan gaya yang sudah dibuat teman. Isi file cukup di-copas ke chat, tidak perlu mengirim file.

---

## Wajib

| # | Yang diminta | Lokasi | Alasan |
|---|---|---|---|
| 1 | Migration users dan model `User` | `database/migrations/*users*` dan `app/Models/User.php` | Mengetahui nama kolom role dan nilainya (misalnya `role` = `pengawas` / `teknisi`, atau tabel role terpisah) |
| 2 | `routes/web.php` | `routes/` | Menghindari bentrok nama rute dan melihat struktur dashboard yang ada |
| 3 | Middleware role (jika ada) | `app/Http/Middleware/` dan `bootstrap/app.php` | Memakai pengecekan role yang sudah ada, bukan membuat duplikat |
| 4 | Controller login | `app/Http/Controllers/Auth/...` | Melihat tujuan redirect tiap role setelah login |
| 5 | Layout utama dan navigasi | `resources/views/layouts/app.blade.php` dan file navigation | Mengetahui apakah memakai `<x-app-layout>` atau komponen lain, dan cara menu dibuat |
| 6 | `package.json`, `resources/css/app.css`, `tailwind.config.js` (jika ada) | Root proyek dan `resources/css/` | Menentukan versi Tailwind (lihat catatan di bawah) |
| 7 | `composer.json` | Root proyek | Versi Laravel dan paket auth yang dipakai (Breeze, Fortify, atau custom) |

## Opsional (Sangat Membantu)

- Daftar isi folder `database/migrations/` dan `app/Models/`, untuk mengecek apakah tabel/model `Reactor`, `Tank`, atau `SensorReading` sudah ada.
- Seeder user, agar punya akun uji untuk setiap role (email dan role saja, tanpa password asli).
- Nama database yang dipakai tim (bukan password) dan aturan penamaan branch Git.
- Informasi apakah Pelaku Usaha atau anggota lain sudah membuat dashboard yang membaca data sensor.

---

## Catatan: Kenapa File Tailwind Penting

Log `npm install` menunjukkan paket `@tailwindcss/vite`, yang kemungkinan besar berarti proyek memakai **Tailwind v4**.

- Kode desain sebelumnya (`tailwind.config.js` dan `@apply`) ditulis untuk **Tailwind v3**.
- Pada Tailwind v4, warna dan font didefinisikan di CSS memakai `@theme`, bukan di `tailwind.config.js`.
- Karena itu `app.css` dan `package.json` dibutuhkan sebelum menerapkan design schema.

---

## Pesan untuk Dikirim ke Teman

> Hai, aku mau lanjut bikin fitur Histori Data (Pengawas) dan Monitoring Real-time (Teknisi). Boleh tolong copas isi file berikut ke aku?
>
> 1. migration users + `app/Models/User.php`
> 2. `routes/web.php`
> 3. middleware role (kalau ada) + `bootstrap/app.php`
> 4. controller login (bagian redirect setelah login)
> 5. `resources/views/layouts/app.blade.php` + file navigation
> 6. `package.json`, `resources/css/app.css`, `tailwind.config.js` (kalau ada)
> 7. `composer.json`
> 8. daftar isi `database/migrations/` dan `app/Models/`
> 9. akun seeder (email + role, tanpa password asli) dan nama database yang dipakai tim

---

## Langkah Setelah Semua Terkumpul

1. Kirim semua isi file di atas ke chat.
2. Saya susun ulang panduan step-by-step dengan nama kolom, rute, layout, dan gaya milik tim.
3. Implementasi: migration domain, model, controller, route, view, lalu pengujian per role.
