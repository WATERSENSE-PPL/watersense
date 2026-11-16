# Dokumentasi Fitur: Penanganan Insiden Anomali

> Dibuat otomatis oleh `docs-insiden.sh`.
> Bagian *Rute* dan *Pengujian* dibaca langsung dari kode (`route:list` + penghitungan metode uji).

## 1. Cerita Pengguna

**Sebagai** Teknisi Operasional, **saya dapat**:

1. menerima notifikasi alarm anomali saat insiden baru terdeteksi;
2. mengubah status penanganan insiden melalui siklus **Acknowledge → In Progress → Resolved**;
3. mengunggah foto bukti servis pada halaman detail insiden.

## 2. Prasyarat

Tidak ada file `.env` yang diperlukan — semua variabel dijalankan sebaris (inline):

```bash
./run.sh --fresh          # database baru + seed + 1 insiden contoh
./run.sh --fresh --alarm  # + picu pipeline anomali (insiden baru + alarm ke semua teknisi)
```

- Server: http://127.0.0.1:8000
- Akun teknisi operasional (seed bawaan): teknisiops@watersense.test / password
- Notifikasi berjalan seketika karena skrip menyetel QUEUE_CONNECTION=sync

## 3. Cara Pakai

| No | Langkah | Hasil yang Diharapkan |
| -- | ------- | --------------------- |
| 1 | Login sebagai teknisi operasional | Diarahkan ke dasbor teknisi |
| 2 | Klik kartu menu **Insiden Anomali** | Daftar insiden terbaru (15/halaman) |
| 3 | Buka salah satu insiden | Detail berisi pill status dan bagian **Foto Bukti Servis** |
| 4 | Klik **Acknowledge** | Status menjadi *acknowledged*, tersimpan handled_by + acknowledged_at |
| 5 | Klik **Start Progress** | Status menjadi *in_progress* |
| 6 | Isi catatan penyelesaian (wajib, min. 5 karakter) lalu klik **Resolve** | Status *resolved* + resolved_at + catatan tersimpan |
| 7 | Unggah JPG/PNG (maks. 2 MB) di bagian Foto Bukti Servis | Foto muncul di halaman detail via tautan /storage/incident-photos/... |
| 8 | Buka menu notifikasi (/notifications) | Satu alarm per insiden baru |

Aturan transisi status bersifat server-side: hanya open → acknowledged → in_progress → resolved.
Transisi terbalik atau dilompati ditolak — diuji pada test_transisi_tidak_valid_ditolak.

## 4. Rute (hasil `route:list` saat dokumen dibuat)

```

  GET|HEAD   teknisi/insiden ........................................ teknisi.insiden.index › IncidentController@index
  GET|HEAD   teknisi/insiden/{incident} ............................... teknisi.insiden.show › IncidentController@show
  POST       teknisi/insiden/{incident}/acknowledge ..... teknisi.insiden.acknowledge › IncidentController@acknowledge
  POST       teknisi/insiden/{incident}/photos ........... teknisi.insiden.store-photo › IncidentController@storePhoto
  POST       teknisi/insiden/{incident}/resolve ................. teknisi.insiden.resolve › IncidentController@resolve
  POST       teknisi/insiden/{incident}/start-progress teknisi.insiden.start-progress › IncidentController@startProgr…

                                                                                                    Showing [6] routes
```

Seluruh rute berada di dalam grup middleware `role:teknisi_operasional`.
Peran lain dan tamu ditolak (403) atau dialihkan ke halaman login — dijaga `RoleAccessTest`.

## 5. Notifikasi

| Penerima | Notifikasi | Kanal | Pemicu |
| -------- | ---------- | ----- | ------ |
| Semua pengguna `teknisi_operasional` | `AnomalyAlarmNotification` | database | Insiden baru terdeteksi oleh pipeline anomali |
| Pemilik usaha terkait | `AnomalyWarningNotification` | database + broadcast | Insiden baru (perilaku lama — tidak berubah) |

Alarm terkirim **tepat satu kali** per insiden (dijaga uji regresi `assertSentToTimes`);
mesin Laravel 12 yang tadinya mendaftarkan ulang pendengar (event discovery) telah dinonaktifkan
di `AppServiceProvider`.

## 6. Aturan Unggah Foto

- Format: JPG atau PNG (divalidasi lewat `mimetypes`, tanpa ekstensi GD agar konsisten di semua mesin CI)
- Ukuran: maksimal 2048 KB
- Disimpan di disk `public` pada direktori `incident-photos/`
- Foto terhapus otomatis bila insiden induknya dihapus (FK `cascadeOnDelete`)
- Kolom pengunggah (`uploader_id`) nullable — pengunggah yang sudah dihapus tidak merusak data

## 7. Pengujian

```bash
APP_KEY="$(php artisan key:generate --show)" vendor/bin/phpunit
vendor/bin/pint --test
```


Uji fitur ini (24 metode uji):

| Berkas | Jumlah | Cakupan |
| ------ | ------ | ------- |
| tests/Feature/IncidentManagementTest.php | 13 | daftar, detail, transisi, validasi catatan, kartu menu, akses peran |
| tests/Feature/IncidentPhotoTest.php | 6 | relasi, hapus-berantai, unggah (mime/ukuran/peran), render |
| tests/Feature/AnomalyNotificationTest.php | 5 | alarm teknisi, peringatan pemilik, tepat-satu-kali |

## 8. Catatan Teknis

- Status disimpan sebagai string `open`/`acknowledged`/`in_progress`/`resolved` — sesuai enum pada migrasi.
- Tabel `incident_photos`: `incident_id` (FK cascade), `uploader_id` (nullable, nullOnDelete), `photo_path`, timestamp.
- URL foto dibangun dari `APP_URL` — saat menjalankan tanpa `.env`, gunakan pola inline pada `run.sh` (APP_URL=http://127.0.0.1:8000).
- Rute ditambahkan append-only di dalam grup teknisi yang sudah ada untuk memperkecil konflik gabung (merge) dengan cabang lain.
