# Naskah Rekaman Demo — Fitur Penanganan Insiden Anomali

> Skrip bacaan untuk video demo/presentasi. Tiap adegan berisi: **[AKSI DI LAYAR]** + **BACAAN** (dibacakan).
> Estimasi total: **6–8 menit**. Bacaan ditulis dengan kalimat lisan — tidak perlu dibaca kata per kata, boleh parafrase.

---

## Persiapan (sebelum rekam — TIDAK direkam)

1. Jalankan:
   ```bash
   ./run.sh --fresh --alarm
   ```
   (database baru + seed + satu anomali terpicu, supaya notifikasi & insiden siap ditunjukkan)
2. Browser siap di `http://127.0.0.1:8000` (halaman login), zoom ±110%, tutup tab yang tidak perlu.
3. Siapkan satu file **JPG/PNG < 2 MB** di desktop (dipakai Adegan 8).
4. *(Opsional, untuk adegan live-trigger)* salin perintah di bawah ke Notepad agar bisa ditempel cepat:
   ```bash
   APP_ENV=local APP_KEY="$(php artisan key:generate --show)" php artisan tinker --execute="event(new App\Events\SensorDataReceived(App\Models\SensorData::factory()->create(['ph' => 10.5]))); echo 'OK';"
   ```

---

## Adegan 1 — Pembukaan (±25 dtk) — *layar: halaman login*

**BACAAN:**
> "Halo, saya [nama]. Di video ini saya akan menunjukkan fitur **Penanganan Insiden Anomali** untuk peran Teknisi Operasional pada aplikasi Watersense. Sebagai teknisi operasional, saya bisa **menerima notifikasi alarm anomali**, **mengubah status penanganan insiden**, dan **mengunggah foto bukti servis**. Mari kita mulai."

---

## Adegan 2 — Login (±15 dtk) — *layar: ketik email + password*

**AKSI:** isi email `teknisiops@watersense.test`, password `password`, klik Masuk.

**BACAAN:**
> "Ini halaman login. Saya masuk memakai akun demo teknisi operasional, yaitu teknisiops@watersense.test."

---

## Adegan 3 — Dasbor: kartu menu (±15 dtk) — *layar: dasbor, arahkan kursor ke kartu*

**BACAAN:**
> "Setelah masuk, ini dasbor teknisi. Fitur yang sedang kita bahas muncul sebagai **kartu menu Insiden Anomali** di sini — satu pintu masuk ke daftar insiden."

---

## Adegan 4 — Notifikasi alarm (±40 dtk) — *layar: buka halaman /notifications*

**AKSI:** buka halaman notifikasi, arahkan kursor ke 1 entri alarm.

**BACAAN:**
> "Sebelum ke daftar insiden, saya tunjukkan **notifikasinya**. Tadi sebelum rekaman, satu data sensor anomali masuk — pH sepuluh koma lima, di luar batas. Akibatnya sistem otomatis **membuat insiden baru**, dan semua teknisi operasional — termasuk saya — menerima **alarm** seperti di sini. Alarm ini terkirim **tepat satu kali** per insiden, dan notifikasi ke **pemilik usaha** juga tetap berjalan seperti perilaku sebelumnya — itu bagian lama yang tidak berubah."

**OPSIONAL (bukti live, kalau mau lebih kuat):** tempel perintah tinker dari persiapan di terminal:
**BACAAN:**
> "Supaya terlihat otomatis, saya picu satu anomali langsung dari terminal sekarang… dan alarm baru langsung muncul di daftar notifikasi."

---

## Adegan 5 — Daftar insiden (±25 dtk) — *layar: klik kartu → /teknisi/insiden*

**AKSI:** kembali ke dasbor, klik kartu **Insiden Anomali**.

**BACAAN:**
> "Ini **daftar insiden**. Tiap baris memperlihatkan tingkat keparahan, status, parameter, nilai, dan perangkatnya, jadi teknisi bisa menilai sekilas mana yang prioritas. Insiden terbaru selalu di atas, lima belas per halaman."

---

## Adegan 6 — Detail insiden (±15 dtk) — *layar: klik salah satu Detail*

**BACAAN:**
> "Saya buka salah satu insiden. Di halaman detail ada **pill status**, informasi nilai dan ambang batas, tombol aksi untuk perubahan status, dan di bagian bawah, bagian **Foto Bukti Servis**."

---

## Adegan 7 — Transisi status (±60 dtk) — *layar: ikuti klik per klik*

**AKSI:** Acknowledge → baca → Start Progress → baca → isi catatan → Resolve → baca hasil.

**BACAAN:**
> "Sekarang inti alurnya: perubahan status penanganan.
> Pertama saya klik **Acknowledge** — status berubah jadi *acknowledged*, artinya insiden ini sudah saya **terima**. Sistem mencatat siapa yang menangani dan kapan.
> Tombolnya berubah jadi **Mulai Penanganan / Start Progress** — saya klik — status kini *in progress*.
> Dan terakhir **Resolve**. Catatan penyelesaian **wajib diisi, minimal lima karakter** — kalau dikosongkan, sistem **menolak**, dan validasinya ada di **server**, bukan cuma di browser. Saya isi catatannya… lalu klik Resolve. Status sekarang *resolved*, lengkap dengan waktu penyelesaian dan catatannya."

**OPSIONAL (kalau waktu masih ada):** tunjukkan insiden tadi tidak bisa diubah lagi.
> "Kalau saya coba buka lagi insiden yang sudah resolved, tombol transisinya tidak tersedia — dan transisi yang tidak valid tetap ditolak di sisi server."

---

## Adegan 8 — Unggah foto bukti (±40 dtk) — *layar: buka insiden berstatus open, scroll ke Foto Bukti Servis*

**AKSI:** pilih file → Unggah → tunjukkan foto tampil.

**BACAAN:**
> "Terakhir, **unggah foto bukti servis**. Saya buka insiden yang masih terbuka, ke bagian Foto Bukti Servis, pilih foto JPG dari komputer saya, lalu unggah. Foto **langsung tampil** di halaman detail. Sistem hanya menerima **JPG atau PNG maksimal dua megabyte** — tipe lain ditolak. Dan foto ini ikut terhapus otomatis kalau insidennya dihapus, jadi tidak ada file yatim."

---

## Adegan 9 — Penutup (±20 dtk) — *layar: detail insiden dengan foto + catatan resolved*

**BACAAN:**
> "Jadi, dengan fitur ini: teknisi operasional **langsung tahu** ada anomali lewat alarm, **menangani** insidennya lewat alur Acknowledge, In Progress, dan Resolved dengan **catatan wajib**, dan menyimpan **bukti servis berupa foto**. Semua alur ini dijaga **dua puluh empat pengujian otomatis** — mencakup daftar, transisi, validasi, unggah, notifikasi, dan keamanan akses peran. Terima kasih sudah menonton."

---

## Ringkasan Tak Jalan (shot list)

| # | Adegan | Layar | Durasi |
| - | ------ | ----- | ------ |
| 1 | Pembukaan | Login | 0:25 |
| 2 | Login | Form | 0:15 |
| 3 | Kartu menu | Dasbor | 0:15 |
| 4 | Notifikasi alarm | /notifications | 0:40 |
| 5 | Daftar insiden | /teknisi/insiden | 0:25 |
| 6 | Detail | /teknisi/insiden/{id} | 0:15 |
| 7 | Transisi status | detail (3 klik) | 1:00 |
| 8 | Unggah foto | detail, form unggah | 0:40 |
| 9 | Penutup | detail, kondisi akhir | 0:20 |

## Tips perekaman

- Rekam per adegan, bukan take panjang — lebih mudah retake kalau salah ucap.
- Klik dulu, bicara kemudian (biar kursor dan kata sinkron).
- Adegan 7 jangan di-cut — itu inti user story.
- Nama tombol di layar bahasa Inggris (Acknowledge/Start Progress/Resolve) — saat dibacakan cukup sebut istilahnya, jelaskan maknanya sekali.
