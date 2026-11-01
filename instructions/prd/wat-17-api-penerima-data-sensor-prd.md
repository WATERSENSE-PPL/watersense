# Product Requirements Document: WAT-17 API Penerima Data Sensor

**Version**: 1.0 (disusun dari `feature/WAT-16-token-api-perangkat` @ `11e9ad5`)
**Date**: 2026-11-01
**Author**: Sarah (Product Owner)
**Quality Score**: 91/100
**Backlog**: WAT-17
**Branch**: `feature/WAT-17-api-penerima-data-sensor`
**Metode**: Test-Driven Development (Red, Green, Refactor)

> **Perubahan setelah v1.0:** Halaman monitoring WAT-6 kini ikut dikerjakan. Setiap perangkat terdaftar tampil di monitoring real-time dengan data dari `sensor_data`, form input manual EC dihapus, dan Histori Data memakai `sensor_data`. Bagian PRD yang menyatakan WAT-6 tidak diubah sudah tidak berlaku. Kolom EC belum ditambahkan, dan tabel `sensor_readings` dibiarkan tanpa dipakai. Blocker WAT-16 berkurang karena branch-nya sudah ada di `origin`, tetapi WAT-17 tetap menunggu WAT-16 masuk `development`.

---

## Executive Summary

Perangkat sensor sudah punya token dari WAT-16, tetapi belum punya tempat untuk mengirim data. Saat ini data kualitas air hanya masuk lewat form Teknisi Operasional, sehingga pemantauan bergantung pada input manual.

WAT-17 menyediakan endpoint `POST /api/sensor-data`. Perangkat mengirim pembacaan dengan token Bearer, sistem menyimpannya ke `sensor_data`, lalu deteksi anomali dan notifikasi berjalan lewat event `SensorDataReceived` yang sudah ada.

WAT-17 hanya menerima data. Tiket ini tidak mengubah halaman Monitoring EC (WAT-6), karena halaman itu membaca tabel dan parameter yang berbeda. Lihat bagian Irisan dengan WAT-6.

---

## Problem Statement

**Current Situation**: Repo belum punya `routes/api.php`. `SensorDataController` hanya menerima form web dari pengguna yang login, dan tidak memperbarui `last_seen_at` atau `status` perangkat.

**Proposed Solution**: Endpoint API tanpa session yang mengenali perangkat dari token, memvalidasi data, menyimpannya, memicu event yang sudah ada, dan memperbarui status perangkat.

**Business Impact**: Data kualitas air masuk tanpa input manual, dan anomali bisa terdeteksi saat perangkat mengirim data, bukan saat teknisi sempat mencatat.

---

## Irisan dengan WAT-6

Kedua tiket berkaitan secara tujuan: WAT-17 memasok data, WAT-6 menampilkan data. Di kode, keduanya belum tersambung.

| Aspek | WAT-17 | WAT-6 (Monitoring EC) |
|---|---|---|
| Tabel | `sensor_data` | `sensor_readings` |
| Parameter | pH, turbidity, TDS, suhu | EC (µS/cm) |
| Sumber data | Perangkat lewat API | Form manual di halaman Monitoring EC |
| Identitas sumber | `device_id` | `sensor_name` teks bebas |

Akibatnya, data dari WAT-17 **tidak akan muncul** di Monitoring EC. Tiket WAT-6 meminta data real time, tetapi halamannya hanya memuat ulang nilai EC terakhir setiap 5 detik dari `sensor_readings`.

Keputusan untuk PRD ini:

- WAT-17 mengikuti acceptance criteria Jira dan tidak menambah kolom EC.
- `SensorReadingController`, `sensor_readings`, dan `ec-monitoring.blade.php` tidak diubah.
- Penyambungan keduanya dikerjakan di tiket terpisah setelah tim menjawab pertanyaan di bagian Asumsi.

---

## Success Metrics

**Primary KPI:**
- **Data masuk tanpa input manual**: saat demo sprint, satu perangkat mengirim 10 pembacaan lewat API dan semuanya tersimpan.

**Indikator pendukung (diuji otomatis):**
- Pembacaan anomali lewat API menghasilkan insiden dan notifikasi pemilik.
- Tidak ada data yang tersimpan untuk perangkat selain pemilik token.
- Seluruh test yang sudah ada tetap lulus, ditambah test WAT-17.

**Validation**: Test otomatis di CI dan demo manual dengan curl saat sprint review.

---

## User Personas

### Primary: Perangkat sensor
- **Role**: Sistem non-manusia dengan satu token dari WAT-16.
- **Goals**: Mengirim pembacaan secara berkala dan mengetahui hasilnya dari status HTTP.
- **Pain Points**: Belum ada endpoint tujuan.
- **Technical Level**: Klien HTTP sederhana, kemungkinan tanpa jam yang akurat dan tanpa header `Accept`.

### Secondary: Teknisi Operasional
- Memasang token, lalu melihat `Online` dan "Terakhir terlihat" di halaman Perangkat Sensor.

### Secondary: Pelaku Usaha
- Menerima notifikasi anomali dari data perangkat miliknya.

---

## User Stories & Acceptance Criteria

Story induk dari Jira:

**Sebagai** perangkat sensor
**Saya ingin** mengirim hasil pembacaan ke API secara berkala
**Agar** sistem menerima data kualitas air tanpa input manual

Label AC1 sampai AC7 mengikuti urutan di Jira.

### Story 1: Menerima pembacaan (AC1, AC4)

- [ ] `POST /api/sensor-data` menerima `ph`, `turbidity`, `tds`, `temperature`, dan `recorded_at`.
- [ ] Data valid tersimpan ke `sensor_data` dan API membalas 201.
- [ ] `device_id` selalu berasal dari token. Nilai `device_id` di isi request diabaikan.
- [ ] Field di luar kontrak, termasuk `quality_status`, diabaikan.

### Story 2: Autentikasi perangkat (AC2)

- [ ] Token dibaca dari header `Authorization: Bearer`.
- [ ] Token kosong, salah, atau sudah dibuat ulang mendapat 401.
- [ ] Skema selain Bearer mendapat 401.

### Story 3: Validasi data (AC3)

- [ ] Request tanpa satu pun parameter kualitas air mendapat 422.
- [ ] Nilai di luar rentang atau bukan angka mendapat 422.
- [ ] `recorded_at` yang bukan tanggal, atau lebih dari 5 menit di masa depan, mendapat 422.
- [ ] Request 422 tidak menyimpan data, tidak memicu event, dan tidak mengubah perangkat.

### Story 4: Deteksi anomali (AC5)

- [ ] `SensorDataReceived` dipicu setelah data tersimpan.
- [ ] Pembacaan anomali membuat insiden dan notifikasi untuk pemilik usaha perangkat itu.
- [ ] Pembacaan normal tidak membuat insiden.

### Story 5: Status perangkat (AC6)

- [ ] Setelah data tersimpan, `last_seen_at` berisi waktu server dan `status` menjadi `online`.
- [ ] Perangkat berstatus `offline` atau `error` kembali `online`.

### Story 6: Rate limit (AC7)

- [ ] Setiap perangkat dibatasi 60 permintaan per menit.
- [ ] Kelebihan permintaan mendapat 429 dengan header `Retry-After`.
- [ ] Kuota satu perangkat tidak memengaruhi perangkat lain.

---

## Functional Requirements

### Kontrak API

```http
POST /api/sensor-data
Authorization: Bearer wsd_...
Content-Type: application/json
```

```json
{
  "ph": 7.2,
  "turbidity": 12.5,
  "tds": 450,
  "temperature": 28.4,
  "recorded_at": "2026-11-01T10:00:00+07:00"
}
```

| Field | Aturan |
|---|---|
| `ph` | nullable, numeric, 0 sampai 14 |
| `turbidity` | nullable, numeric, 0 sampai 99999999.99 |
| `tds` | nullable, numeric, 0 sampai 99999999.99 |
| `temperature` | nullable, numeric, -10 sampai 100 |
| `recorded_at` | opsional, tanggal, paling lambat 5 menit setelah waktu server |

Minimal satu dari empat parameter wajib ada, sama seperti form teknisi.

| Status | Kondisi | Isi respons |
|---|---|---|
| 201 | Tersimpan | `{ "id": 1, "recorded_at": "2026-11-01T10:00:00+07:00" }` |
| 401 | Token tidak valid | `{ "message": "Token tidak valid." }` dan header `WWW-Authenticate: Bearer` |
| 422 | Data tidak valid | Format validasi JSON bawaan Laravel |
| 429 | Melewati batas | JSON dan header `Retry-After` |

Semua respons berupa JSON, termasuk saat perangkat tidak mengirim header `Accept`. Tanpa penanganan ini, Laravel mengarahkan (302) kegagalan validasi dan membalas 429 dalam bentuk HTML.

### Alur request

1. `ForceJsonResponse` membuat request diperlakukan sebagai JSON.
2. `AuthenticateDevice` memanggil `Device::findByApiToken($request->bearerToken())`. Hasil `null` langsung dibalas 401. Perangkat yang ditemukan disimpan di `$request->attributes`.
3. `throttle:sensor-data` menghitung kuota per `device_id`.
4. `StoreDeviceSensorDataRequest` memvalidasi data.
5. Di dalam `DB::transaction`, sistem menyimpan `SensorData` dan memperbarui `last_seen_at` serta `status`.
6. Setelah transaksi selesai, sistem memicu `SensorDataReceived` dan membalas 201.

Kuota dihitung setelah autentikasi, jadi request 422 ikut terhitung, sedangkan token salah tidak terhitung.

### Komponen

- `routes/api.php`: satu route bernama `api.sensor-data.store`, didaftarkan lewat `withRouting(api: ...)`.
- Jangan menjalankan `php artisan install:api`, karena perintah itu memasang Sanctum.
- `RateLimiter::for('sensor-data', ...)` di `AppServiceProvider::boot()`, dengan `Limit::perMinute(60)->by(device_id)`.
- Aturan parameter dipindah ke `StoreSensorDataRequest::parameterRules()` agar form dan API memakai aturan yang sama. Batas `max:99999999.99` untuk `turbidity` dan `tds` ditambahkan di sana karena mengikuti kolom `decimal(10,2)`.
- Saat menyimpan, gunakan `$request->safe()->only([...])`, seperti `SensorDataController`.

### Edge cases

| Kondisi | Perilaku |
|---|---|
| `recorded_at` tidak dikirim | Memakai waktu server |
| `recorded_at` memakai offset lain, misalnya `+00:00` | Dikonversi ke zona waktu aplikasi (`Asia/Jakarta`) sebelum disimpan, karena model menyimpan jam apa adanya tanpa konversi |
| `recorded_at` terlambat karena data sempat tertahan di perangkat | Diterima. `last_seen_at` tetap memakai waktu server |
| Hanya sebagian parameter dikirim | Diterima. Parameter kosong dilewati oleh deteksi anomali |
| Perangkat mengirim ulang setelah timeout | Tersimpan sebagai baris baru. Insiden tidak berlipat karena `AnomalyDetectionService` melewati insiden aktif yang sama |
| Token dibuat ulang saat perangkat aktif | Kiriman berikutnya mendapat 401 sampai token baru dipasang |
| Queue worker tidak berjalan | API tetap membalas 201. Anomali diproses saat worker berjalan |

### Out of Scope

- Perubahan halaman Monitoring EC, `sensor_readings`, dan parameter EC.
- Mengubah status perangkat menjadi `offline` saat berhenti mengirim. Setelah WAT-17, status `online` bertahan sampai ada tiket untuk ini.
- Menghapus data duplikat dan pengiriman banyak pembacaan dalam satu request.
- Pengisian `quality_status`.
- Versi API (`/api/v1`). AC Jira memakai `/api/sensor-data`, jadi catatan `/api/v1/sensor-data` di PRD WAT-16 tidak berlaku.
- Rate limit untuk token yang salah. Token 64 karakter acak tidak realistis untuk ditebak.

---

## Metode TDD

### Aturan kerja

1. **Red**: tulis satu test, jalankan, dan pastikan gagal karena fitur belum ada.
2. **Green**: tulis kode paling sedikit sampai test itu lulus.
3. **Refactor**: rapikan kode dengan seluruh test tetap hijau.
4. Satu siklus dikerjakan sampai selesai sebelum mengambil test berikutnya.

Perintah per siklus:

```bash
php artisan test --filter=SensorDataApiTest
```

Perintah sebelum push:

```bash
php artisan test
```

```bash
vendor/bin/pint --dirty
```

### Urutan siklus

Semua test berada di `tests/Feature/SensorDataApiTest.php` dan memakai `RefreshDatabase`.

| # | Test | AC | Alasan gagal saat Red | Implementasi Green |
|---|---|---|---|---|
| 1 | `test_data_valid_tersimpan_dan_mendapat_201` | AC1, AC4 | route belum ada | `routes/api.php`, controller, penyimpanan |
| 2 | `test_tanpa_token_mendapat_401` | AC2 | request masih diterima | `AuthenticateDevice` |
| 3 | `test_token_salah_mendapat_401` | AC2 | harus langsung lulus; menjaga middleware | tidak ada |
| 4 | `test_token_lama_ditolak_setelah_dibuat_ulang` | AC2 | harus langsung lulus; menjaga kontrak WAT-16 | tidak ada |
| 5 | `test_skema_selain_bearer_mendapat_401` | AC2 | harus langsung lulus; menjaga `bearerToken()` | tidak ada |
| 6 | `test_device_id_dari_token_bukan_dari_isi_request` | AC4 | harus langsung lulus jika #1 memakai perangkat dari middleware | perbaiki controller jika gagal |
| 7 | `test_field_di_luar_kontrak_diabaikan` | AC4 | `quality_status` ikut tersimpan | `safe()->only()` |
| 8 | `test_semua_parameter_kosong_mendapat_422` | AC3 | validasi belum ada | Form Request, `parameterRules()` |
| 9 | `test_nilai_tidak_valid_mendapat_422` (data provider) | AC3 | aturan belum lengkap | lengkapi aturan |
| 10 | `test_sebagian_parameter_diterima` | AC1 | harus langsung lulus; menjaga aturan minimal satu | tidak ada |
| 11 | `test_recorded_at_kosong_memakai_waktu_server` | AC1 | waktu belum diisi | nilai bawaan `now()` |
| 12 | `test_recorded_at_masa_depan_mendapat_422` | AC3 | aturan belum ada | aturan batas 5 menit |
| 13 | `test_recorded_at_dengan_offset_dikonversi_ke_zona_aplikasi` | AC1 | waktu tersimpan tanpa konversi | konversi zona waktu |
| 14 | `test_kesalahan_tetap_json_tanpa_header_accept` | AC2, AC3 | 422 masih menjadi redirect | `ForceJsonResponse` |
| 15 | `test_event_dipicu_setelah_data_tersimpan` | AC5 | event belum dipicu | `event(new SensorDataReceived(...))` |
| 16 | `test_anomali_membuat_insiden_dan_notifikasi_pemilik` | AC5 | harus langsung lulus setelah #15 | tidak ada |
| 17 | `test_data_normal_tidak_membuat_insiden` | AC5 | harus langsung lulus setelah #15 | tidak ada |
| 18 | `test_last_seen_dan_status_diperbarui` | AC6 | perangkat belum diperbarui | update di transaksi |
| 19 | `test_perangkat_error_kembali_online` | AC6 | harus langsung lulus setelah #18 | tidak ada |
| 20 | `test_data_tidak_valid_tidak_mengubah_apa_pun` | AC3, AC6 | harus langsung lulus; menjaga urutan alur | tidak ada |
| 21 | `test_kelebihan_permintaan_mendapat_429` | AC7 | throttle belum ada | named limiter |
| 22 | `test_batas_permintaan_dihitung_per_perangkat` | AC7 | kunci kuota masih per IP | `by(device_id)` |

Test yang tertulis "harus langsung lulus" tidak menjalani Red yang sebenarnya. Untuk membuktikan test tersebut bisa gagal, rusak sementara kode terkait, pastikan test gagal, lalu kembalikan kodenya.

### Aturan khusus untuk test

- Test #2 sampai #5 dan #14 memakai `post()` tanpa header `Accept`, bukan `postJson()`, agar perilaku perangkat asli ikut teruji.
- Token dibuat dengan `$device->issueApiToken()` dan dikirim lewat `withToken()`.
- Test #15 memakai `Event::fake([SensorDataReceived::class])`.
- Test #16 memakai `Notification::fake()`. `phpunit.xml` memakai `QUEUE_CONNECTION=sync`, jadi listener berjalan di dalam test.
- Test #21 mengirim 60 request yang lulus, lalu memastikan request ke-61 mendapat 429.

### Commit

- `test(WAT-17): ...` untuk test yang masih Red
- `feat(WAT-17): ...` untuk implementasi Green
- `refactor(WAT-17): ...` untuk Refactor

CI berjalan di setiap push, jadi commit Red hanya disimpan lokal. Push dilakukan setelah semua test hijau.

### Definition of Done

- [ ] Semua siklus selesai dan `php artisan test` lulus.
- [ ] `vendor/bin/pint --dirty` tidak menyisakan perubahan pada file WAT-17.
- [ ] Alur dicoba manual dengan curl: 201, 401, 422, dan 429.
- [ ] Pembacaan anomali lewat curl menghasilkan notifikasi saat queue worker berjalan.
- [ ] `contracts.md` memuat kontrak endpoint.
- [ ] PR diarahkan ke `development`.

---

## Aturan Kolaborasi & Batas Perubahan Kode

### File baru

- `routes/api.php`
- `app/Http/Controllers/Api/SensorDataController.php`
- `app/Http/Middleware/AuthenticateDevice.php`
- `app/Http/Middleware/ForceJsonResponse.php`
- `app/Http/Requests/StoreDeviceSensorDataRequest.php`
- `tests/Feature/SensorDataApiTest.php`

### File yang diubah

| File | Perubahan yang diizinkan |
|---|---|
| `bootstrap/app.php` | Daftarkan `routes/api.php`, alias middleware, dan `ForceJsonResponse` di grup `api`. |
| `app/Providers/AppServiceProvider.php` | Tambah named rate limiter di `boot()`. `disableEventDiscovery()` tidak diubah. |
| `app/Http/Requests/StoreSensorDataRequest.php` | Pindahkan aturan parameter ke `parameterRules()` dan tambah batas maksimum. |
| `instructions/prd/contracts.md` | Tambah kontrak endpoint dan kontrak token WAT-16 yang belum tercatat. |

**Tidak diubah:** `SensorDataController` (web), `SensorReadingController`, `AnomalyDetectionService`, listener, `Device.php`, seluruh migration, dan view.

### Alur git

- Buat branch dari `feature/WAT-16-token-api-perangkat`, atau dari `origin/development` jika WAT-16 sudah di-merge.
- Merge `origin/development` lagi sebelum membuka PR.

---

## Technical Constraints

### Performance
- Pencarian token memakai index unik `api_token_hash`.
- Deteksi anomali berjalan di queue, jadi tidak memperlambat respons API.
- `CACHE_STORE=database` berarti setiap request menulis ke tabel cache untuk rate limit. Ini cukup untuk skala demo.

### Security
- Endpoint memakai token perangkat, bukan session atau CSRF.
- Teks asli token tidak boleh masuk log atau respons.
- Respons 401 sama untuk token kosong dan token salah.
- Di luar pengembangan lokal, endpoint wajib memakai HTTPS karena token dikirim di header.

### Integration
- **WAT-16**: `Device::findByApiToken()`.
- **WAT-14, WAT-15**: `SensorDataReceived`, `AnomalyDetectionService`, dan listener tanpa perubahan.
- **WAT-4**: halaman Perangkat Sensor menampilkan `status` dan `last_seen_at` tanpa perubahan.

### Technology Stack
- Laravel 12, PHP ^8.2, SQLite, PHPUnit 11. Tidak ada dependency baru, termasuk Sanctum.

---

## MVP Scope & Phasing

### Phase 1: MVP (WAT-17)
- Seluruh AC1 sampai AC7.

### Phase 2: Tiket lanjutan
- Menyambungkan data perangkat ke pemantauan real time WAT-6.
- Menandai perangkat `offline` setelah lama tidak mengirim data.

### Future Considerations
- Pengiriman banyak pembacaan dalam satu request.
- Pencegahan data duplikat.
- Versi API.

---

## Risk Assessment

| Risk | Probability | Impact | Mitigation Strategy |
|------|------------|--------|---------------------|
| Tim mengira data API akan muncul di Monitoring EC | High | Med | Dicatat di bagian Irisan dengan WAT-6 dan di Out of Scope. |
| Status `online` menyesatkan setelah perangkat berhenti mengirim | High | Med | "Terakhir terlihat" tetap tampil. Tiket lanjutan menangani `offline`. |
| 60 permintaan per menit tidak cocok dengan interval perangkat | Low | Med | Nilai ada di satu tempat dan perlu dikonfirmasi tim. |
| Anomali tidak diproses karena worker mati | Med | High | Demo menjalankan `queue:work`, sesuai README. |
| Conflict dengan `refactor/gabung-role-teknisi` | Low | Low | Endpoint tidak memakai role. |

---

## Dependencies & Blockers

**Dependencies:**
- `sensor_data`, `SensorDataReceived`, dan deteksi anomali sudah ada di `development`.

**Known Blockers:**
- WAT-16 belum ada di `origin`. WAT-17 tidak bisa di-merge ke `development` sebelum WAT-16 masuk, karena membutuhkan `api_token_hash` dan `findByApiToken()`.

---

## Appendix

### Asumsi yang perlu dikonfirmasi tim

Tiket Jira tidak menyebut hal berikut, jadi keputusan ini dibuat dari kode yang ada:

- Batas 60 permintaan per menit, karena interval kirim perangkat belum ditentukan.
- `recorded_at` opsional, karena perangkat mungkin tidak punya jam yang akurat.
- Toleransi `recorded_at` di masa depan adalah 5 menit.
- Minimal satu parameter wajib ada, mengikuti form teknisi.

Pertanyaan untuk tiket lanjutan WAT-6:

- Apakah "EC" di WAT-6 berarti reaktor Electrocoagulation? Halaman saat ini menampilkan nilai dalam µS/cm, yang merupakan satuan konduktivitas listrik.
- Apakah perangkat fisik akan mengirim nilai EC? Jika ya, `sensor_data` perlu kolom baru atau `sensor_readings` perlu terhubung ke `devices`.
- Apakah WAT-6 harus menampilkan pH, turbidity, TDS, dan suhu dari `sensor_data`?

### Glossary
- **Bearer token**: token yang dikirim di header `Authorization`.
- **Rate limit**: batas jumlah permintaan dalam periode tertentu.
- **Queue worker**: proses latar yang menjalankan deteksi anomali dan notifikasi.

### References
- `instructions/prd/wat-16-token-api-perangkat-prd.md`
- `instructions/prd/contracts.md`
- `app/Http/Controllers/SensorDataController.php`, `app/Http/Requests/StoreSensorDataRequest.php`
- `app/Http/Controllers/SensorReadingController.php`, `resources/views/teknisi/ec-monitoring.blade.php`
