# Product Requirements Document: WAT-16 Token API Perangkat Sensor

**Version**: 1.1 (disusun dari `origin/development` @ `bea3063`)
**Date**: 2026-10-31
**Author**: Sarah (Product Owner)
**Quality Score**: 91/100
**Backlog**: [WAT-16](https://sucioktaviani433.atlassian.net/browse/WAT-16)
**Branch**: `feature/WAT-16-token-api-perangkat`
**Metode**: Test-Driven Development (Red, Green, Refactor)

> **Perubahan dari v1.0:** AC4 Jira (token untuk perangkat lama) dihapus karena sistem belum masuk production, jadi belum ada perangkat lama yang perlu didukung. Data lokal cukup di-reset dengan `php artisan migrate:fresh`.

---

## Executive Summary

WaterSense sudah bisa mendaftarkan perangkat sensor (WAT-4), tetapi perangkat fisik belum punya identitas untuk masuk ke sistem. Sebelum sistem bisa menerima data dari sensor, setiap perangkat perlu kredensial sendiri yang aman.

WAT-16 memberi setiap perangkat satu token API. Token dibuat otomatis saat pendaftaran, ditampilkan sekali kepada Teknisi Operasional, dan disimpan sebagai hash. Teknisi Operasional dapat membuat ulang token jika token hilang atau bocor.

WAT-16 hanya menyediakan token dan cara memverifikasinya. Endpoint penerima data sensor dikerjakan di tiket terpisah dan akan memakai `Device::findByApiToken()` dari tiket ini.

---

## Problem Statement

**Current Situation**: Tabel `devices` belum punya kredensial. Repo juga belum punya `routes/api.php`, sehingga perangkat fisik belum punya cara yang aman untuk membuktikan identitasnya.

**Proposed Solution**: Token acak per perangkat, disimpan sebagai hash SHA-256, dengan tampilan sekali pakai dan aksi buat ulang di halaman "Perangkat Sensor".

**Business Impact**: Tiket API penerima data bisa langsung dikerjakan. Jika satu token bocor, hanya satu perangkat yang terdampak dan aksesnya bisa dicabut tanpa mengganggu perangkat lain.

---

## Success Metrics

**Primary KPI:**
- **Perangkat siap terhubung**: 100% perangkat yang didaftarkan di demo sprint memiliki token.

**Indikator pendukung (diuji otomatis):**
- Tidak ada teks asli token di database setelah token dibuat.
- Token lama langsung ditolak setelah token dibuat ulang.
- Seluruh test yang sudah ada tetap lulus, ditambah test WAT-16.

**Validation**: Test otomatis di CI dan demo manual saat sprint review.

---

## User Personas

### Primary: Teknisi Operasional
- **Role**: `Role::TeknisiOperasional`. Sudah memakai halaman "Perangkat Sensor" dari WAT-4.
- **Goals**: Memasang token ke perangkat fisik saat instalasi dan mengganti token saat diperlukan.
- **Pain Points**: Belum ada kredensial untuk dipasang di perangkat.
- **Technical Level**: Intermediate.

### Secondary: Perangkat sensor
- Sistem non-manusia yang akan memakai token di tiket API penerima data. Tidak mengakses halaman web.

---

## User Stories & Acceptance Criteria

Story induk dari Jira:

**Sebagai** Teknisi Operasional
**Saya ingin** mendapatkan token API untuk setiap perangkat yang didaftarkan
**Agar** perangkat fisik dapat mengirim data ke sistem secara aman

Story di bawah memecah acceptance criteria Jira menjadi kriteria yang bisa diuji. Label AC1 sampai AC3 mengikuti urutan di Jira. AC4 dihapus (lihat catatan perubahan v1.1).

### Story 1: Token dibuat saat pendaftaran (AC1)

- [ ] Pendaftaran perangkat yang berhasil langsung membuat satu token.
- [ ] Setelah pendaftaran, pengguna tetap diarahkan ke daftar perangkat dengan pesan "Perangkat berhasil didaftarkan."
- [ ] Daftar perangkat menampilkan panel berisi kode perangkat, token, dan peringatan "Salin token ini sekarang. Token tidak akan ditampilkan lagi."
- [ ] Token hilang dari halaman setelah halaman dimuat ulang atau dibuka kembali.
- [ ] Pendaftaran yang gagal validasi, atau gagal karena data usaha belum ada, tidak menghasilkan token.

### Story 2: Token disimpan aman (AC2)

- [ ] Database hanya menyimpan hash SHA-256 dari token.
- [ ] Teks asli token tidak ada di kolom `devices`, tidak ada di data session yang tersimpan, dan tidak ditulis ke log.
- [ ] Hash token tidak ikut keluar saat model `Device` diubah menjadi array atau JSON.
- [ ] Hash token tidak dapat diisi lewat input form (mass assignment).
- [ ] Halaman daftar tidak pernah menampilkan hash.

### Story 3: Membuat ulang token (AC3)

- [ ] Setiap baris perangkat memiliki aksi "Buat Ulang Token".
- [ ] Sebelum membuat ulang, pengguna melihat konfirmasi bahwa perangkat akan berhenti terhubung sampai token baru dipasang.
- [ ] Setelah dikonfirmasi, token lama langsung tidak berlaku dan token baru ditampilkan sekali memakai panel yang sama.
- [ ] Pesan status: "Token perangkat berhasil dibuat ulang."
- [ ] Data perangkat lain, termasuk tokennya, tidak berubah.

### Story 4: Pembatasan akses

- [ ] Aksi membuat ulang token hanya untuk `teknisi_operasional`. Role lain mendapat 403 dan tamu diarahkan ke login.
- [ ] ID perangkat yang tidak ada mendapat 404.

---

## Functional Requirements

### Route

Ditambahkan ke grup `role:teknisi_operasional` yang sudah ada di `routes/web.php`:

| Method | URL | Name | Aksi |
|---|---|---|---|
| POST | `/teknisi/perangkat/{device}/token` | `teknisi.perangkat.token` | buat ulang token |

Token pertama dibuat di `DeviceController@store`, jadi route ini hanya untuk pembuatan ulang.

### Model data

Migration baru `add_api_token_to_devices_table`:

| Kolom | Tipe | Catatan |
|---|---|---|
| `api_token_hash` | string(64), nullable, unique | hash SHA-256 dalam format hex; nullable karena `DeviceFactory` dan test yang ada tidak mengisinya |
| `api_token_generated_at` | timestamp, nullable | ditampilkan di kolom Token API |

Kedua kolom tidak masuk `$fillable`. `api_token_hash` masuk `$hidden`.

### Kontrak `Device`

```php
// Membuat token baru, menyimpan hash-nya, dan mengembalikan teks asli satu kali.
public function issueApiToken(): string;

// Mencari perangkat dari teks asli token. Hasilnya null jika token kosong atau tidak cocok.
public static function findByApiToken(?string $token): ?self;
```

- Format token: `wsd_` diikuti `Str::random(60)`.
- Hash: `hash('sha256', $token)`.
- SHA-256 dipilih karena token sudah acak dengan entropi tinggi. Hash yang deterministik juga memungkinkan pencarian lewat index unik, sedangkan bcrypt akan memaksa sistem memeriksa perangkat satu per satu pada setiap kiriman data.
- Tiket API penerima data memakai `findByApiToken()`, bukan menulis logika verifikasi sendiri.

### Alur tampilan sekali pakai

1. `DeviceController` memanggil `issueApiToken()` dan menerima teks asli.
2. Teks asli dienkripsi dengan `encrypt()` lalu disimpan sebagai flash session, bersama kode perangkat.
3. Pengguna diarahkan ke `teknisi.perangkat.index`.
4. Halaman mendekripsi flash dan menampilkan panel token. Saat token tampil, respons diberi header `Cache-Control: no-store`.
5. Flash terhapus pada request berikutnya.

Enkripsi diperlukan karena flash session disimpan di session store. Tanpa enkripsi, teks asli token akan sempat tersimpan apa adanya, yang melanggar AC2.

### Tampilan

Perubahan di `resources/views/teknisi/perangkat/index.blade.php`:

- Kolom baru "Token API": "Aktif sejak dd-mm-YYYY", atau "—" jika kolomnya kosong.
- Kolom aksi: "Buat Ulang Token".
- Panel token memakai token warna yang sudah ada, dengan tombol salin. Teks token tetap bisa dipilih manual jika clipboard browser tidak tersedia.
- Konfirmasi buat ulang memakai `<x-modal>` dan `<x-danger-button>`.

### Edge cases

| Kondisi | Perilaku |
|---|---|
| Halaman dimuat ulang setelah token tampil | Panel hilang, token tidak bisa dilihat lagi |
| Teknisi lupa menyalin token | Buat ulang token |
| Browser menolak akses clipboard | Tampil "Token belum tersalin. Pilih teks token, lalu salin manual." |
| Dua teknisi membuat ulang bersamaan | Token dari permintaan terakhir yang berlaku |
| Token kosong atau `null` di `findByApiToken()` | Mengembalikan `null` tanpa query |
| Daftar perangkat terpaginasi | Panel tetap tampil di halaman 1 setelah redirect |

### Out of Scope

- Endpoint `POST /api/v1/sensor-data`, `routes/api.php`, rate limit API, dan pembaruan `status` atau `last_seen_at`.
- Masa kedaluwarsa token dan token ganda per perangkat.
- Mencabut token tanpa membuat token baru.
- Riwayat atau audit siapa yang membuat ulang token.
- Mengubah, menghapus, atau menonaktifkan perangkat.
- Dukungan perangkat yang didaftarkan sebelum fitur ini ada.

---

## Metode TDD

### Aturan kerja

1. **Red**: tulis satu test, jalankan, dan pastikan gagal karena fitur belum ada. Test yang gagal karena salah ketik atau salah setup belum dihitung Red.
2. **Green**: tulis kode paling sedikit sampai test itu lulus.
3. **Refactor**: rapikan kode dengan seluruh test tetap hijau.
4. Satu siklus dikerjakan sampai selesai sebelum mengambil test berikutnya.

Perintah per siklus:

```bash
php artisan test --filter=DeviceApiTokenTest
```

Perintah sebelum push:

```bash
php artisan test
```

```bash
vendor/bin/pint --dirty
```

### Urutan siklus

Semua test berada di `tests/Feature/DeviceApiTokenTest.php`. Test memakai `RefreshDatabase` karena semuanya menyentuh database.

| # | Test | AC | Alasan gagal saat Red | Implementasi Green |
|---|---|---|---|---|
| 1 | `test_token_baru_disimpan_sebagai_hash` | AC2 | kolom dan `issueApiToken()` belum ada | migration, `issueApiToken()` |
| 2 | `test_perangkat_ditemukan_dari_token_yang_benar` | AC2 | `findByApiToken()` belum ada | `findByApiToken()` |
| 3 | `test_token_salah_atau_kosong_tidak_menemukan_perangkat` | AC2 | token kosong masih memicu pencarian atau error | pengecekan awal |
| 4 | `test_token_lama_tidak_berlaku_setelah_token_baru_dibuat` | AC3 | harus langsung lulus; jika lulus, catat sebagai test karakterisasi | tidak ada, atau perbaiki `issueApiToken()` |
| 5 | `test_hash_token_tidak_ikut_keluar_dari_model` | AC2 | `$hidden` belum diisi | isi `$hidden` |
| 6 | `test_hash_token_tidak_dapat_diisi_massal` | AC2 | harus langsung lulus; menjaga `$fillable` | tidak ada |
| 7 | `test_pendaftaran_menampilkan_token_sekali` | AC1 | panel belum ada | `store`, flash, panel di index |
| 8 | `test_token_hilang_setelah_halaman_dimuat_ulang` | AC1 | flash belum disimpan dengan benar | sesuaikan alur flash |
| 9 | `test_teks_asli_token_tidak_tersimpan_di_session` | AC2 | flash belum dienkripsi | `encrypt()` dan `decrypt()` |
| 10 | `test_halaman_yang_menampilkan_token_tidak_disimpan_cache` | AC2 | header belum ada | header `no-store` |
| 11 | `test_pendaftaran_gagal_tidak_membuat_token` | AC1 | harus langsung lulus; menjaga jalur gagal | tidak ada |
| 12 | `test_teknisi_operasional_dapat_membuat_ulang_token` | AC3 | route belum ada | route, `regenerateToken()` |
| 13 | `test_buat_ulang_tidak_mengubah_perangkat_lain` | AC3 | harus langsung lulus; menjaga cakupan update | tidak ada |
| 14 | `test_daftar_menampilkan_status_token_tanpa_hash` | AC2 | kolom Token API belum ada | kolom Token API |
| 15 | `test_role_lain_tidak_dapat_membuat_ulang_token` | Akses | route belum diuji | pastikan route ada di grup role |
| 16 | `test_tamu_diarahkan_ke_login_saat_membuat_ulang_token` | Akses | route belum diuji | pastikan route ada di grup `auth` |
| 17 | `test_perangkat_tidak_ada_mendapat_404` | Akses | route model binding belum diuji | route model binding |
| 18 | `test_panel_token_menyiapkan_pesan_jika_salin_gagal` | AC1 | pesan gagal salin belum ada | pesan dan penanganan gagal di panel token |

Test yang tertulis "harus langsung lulus" tidak menjalani Red yang sebenarnya. Untuk membuktikan test tersebut bisa gagal, rusak sementara kode terkait, pastikan test gagal, lalu kembalikan kodenya.

### Aturan khusus untuk test

- `test_role_lain_tidak_dapat_membuat_ulang_token` memakai `Role::PelakuUsaha` dan `Role::PengawasKawasan`, bukan `Role::Teknisi`, karena `refactor/gabung-role-teknisi` menghapus role tersebut.
- Token diambil dari isi halaman dengan pola `wsd_[A-Za-z0-9]{60}`, lalu diverifikasi lewat `findByApiToken()`.
- `DeviceFactory` tidak diubah. Test memanggil `issueApiToken()` secara langsung jika butuh perangkat bertoken.
- Konfirmasi `<x-modal>` diuji manual. `RoleAccessTest` tidak perlu diubah karena `izinPerUrl()` berisi URL halaman, sedangkan route baru adalah POST yang diuji di `DeviceApiTokenTest`.

### Commit

Commit dibuat per siklus atau per kelompok kecil siklus:

- `test(WAT-16): ...` untuk test yang masih Red
- `feat(WAT-16): ...` untuk implementasi Green
- `refactor(WAT-16): ...` untuk Refactor

CI berjalan di setiap push, jadi commit Red hanya disimpan lokal. Push dilakukan setelah semua test hijau.

### Definition of Done

- [ ] Semua siklus selesai dan `php artisan test` lulus.
- [ ] `vendor/bin/pint --dirty` tidak menyisakan perubahan pada file WAT-16.
- [ ] Alur dicoba manual setelah `php artisan migrate:fresh`: daftar perangkat, salin token, muat ulang, dan buat ulang token.
- [ ] `contracts.md` memuat kolom baru dan kontrak `findByApiToken()`.
- [ ] PR diarahkan ke `development`.

---

## Aturan Kolaborasi & Batas Perubahan Kode

### File baru

- `database/migrations/2026_10_31_xxxxxx_add_api_token_to_devices_table.php`
- `tests/Feature/DeviceApiTokenTest.php`

### File yang diubah

| File | Perubahan yang diizinkan |
|---|---|
| `app/Models/Device.php` | Tambah `$hidden`, cast `api_token_generated_at`, `issueApiToken()`, `findByApiToken()`. Relasi tidak diubah. |
| `app/Http/Controllers/DeviceController.php` | Ubah `index` dan `store` untuk alur token, tambah `regenerateToken()`. |
| `routes/web.php` | Tambah 1 route di grup `role:teknisi_operasional`. |
| `resources/views/teknisi/perangkat/index.blade.php` | Tambah panel, kolom Token API, kolom aksi, dan modal. |
| `instructions/prd/contracts.md` | Tambah catatan kolom dan kontrak token. |

**Tidak diubah:** migration yang sudah di-merge, `DeviceFactory`, `StoreDeviceRequest`, `Role.php`, dan `CheckRole.php`.

### Alur git

- Buat branch dari `origin/development` terbaru, bukan dari `development` lokal yang tertinggal.
- Rebase atau merge `origin/development` lagi sebelum membuka PR.
- Format commit mengikuti bagian Metode TDD.

---

## Technical Constraints

### Performance
- `findByApiToken()` memakai index unik `api_token_hash`.
- Daftar perangkat tetap `paginate(15)`.

### Security
- Token dibuat dengan `Str::random()`, yang memakai sumber acak kriptografis.
- Route baru berada di grup `auth` + `role:teknisi_operasional`. Form memakai `@csrf`.
- Teks asli token tidak boleh masuk database, log, query string, atau session tanpa enkripsi.
- Respons yang menampilkan token memakai `Cache-Control: no-store`.

### Integration
- **Tiket API penerima data**: memakai `Device::findByApiToken()`.
- **`sensor_data`, `incidents`, `lab_data`, anomali, notifikasi**: tidak terpengaruh.

### Technology Stack
- Laravel 12, PHP ^8.2, Blade + Breeze, Tailwind 3, SQLite, PHPUnit 11. Seluruh label UI berbahasa Indonesia. Tidak ada dependency baru, termasuk Sanctum.

---

## MVP Scope & Phasing

### Phase 1: MVP (WAT-16)
- Migration, `issueApiToken()`, dan `findByApiToken()`.
- Token otomatis saat pendaftaran dan tampilan sekali pakai.
- Buat ulang token.
- Test seluruh acceptance criteria.

### Phase 2: Tiket API penerima data
- `routes/api.php`, autentikasi Bearer, penyimpanan `sensor_data`, dan event `SensorDataReceived`.

### Future Considerations
- Masa kedaluwarsa token.
- Pencabutan token tanpa penggantian.
- Audit pembuatan ulang token.

---

## Risk Assessment

| Risk | Probability | Impact | Mitigation Strategy |
|------|------------|--------|---------------------|
| Conflict dengan `refactor/gabung-role-teknisi` di `routes/web.php` | Med | Med | Hanya menambah 1 baris route. Test tidak memakai `Role::Teknisi`. |
| Teknisi membuat ulang token tanpa sengaja dan perangkat terputus | Med | Med | Konfirmasi wajib sebelum membuat ulang. |
| Teknisi tidak menyalin token | Med | Low | Peringatan jelas dan aksi buat ulang tersedia. |
| Token bocor lewat session atau cache browser | Low | High | Flash terenkripsi, header `no-store`, dan test #9 serta #10. |
| Tiket berikutnya membuat logika verifikasi sendiri | Low | Med | `findByApiToken()` dicatat di `contracts.md`. |

---

## Dependencies & Blockers

**Dependencies:**
- `devices`, `Device`, dan halaman perangkat dari WAT-4 sudah ada di `development`.
- Satu baris data `Business` diperlukan untuk mencoba pendaftaran di aplikasi, karena `DatabaseSeeder` belum membuatnya. Di test cukup `Business::factory()->create()`.

**Known Blockers:** tidak ada.

---

## Appendix

### Asumsi yang perlu dikonfirmasi tim

Tiket Jira tidak menyebut hal berikut, jadi keputusan ini dibuat dari kode yang ada:

- WAT-16 tidak mencakup endpoint penerima data.
- Satu perangkat hanya punya satu token aktif.
- Token tidak memiliki masa kedaluwarsa.
- Token ditampilkan di halaman daftar perangkat, bukan halaman terpisah.

### Glossary
- **Token API**: kredensial rahasia yang dipasang di perangkat fisik.
- **Hash**: hasil satu arah dari token. Teks asli tidak bisa didapat kembali dari hash.
- **Flash session**: data session yang hanya tersedia untuk satu request berikutnya.

### References
- `instructions/prd/wat-4-registrasi-perangkat-sensor-prd.md`
- `instructions/prd/contracts.md`
- `app/Models/Device.php`, `app/Http/Controllers/DeviceController.php`, `routes/web.php`
