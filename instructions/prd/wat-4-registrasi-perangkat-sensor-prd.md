# Product Requirements Document: WAT-4 Registrasi Perangkat Sensor

**Version**: 1.2 (disinkronkan dengan `origin/development` @ `a6eb6db`)
**Date**: 2026-10-26
**Author**: Sarah (Product Owner)
**Quality Score**: 92/100
**Backlog**: WAT-4
**Branch**: `feature/WAT-4`

> **Perubahan dari v1.0:** WAT-3/WAT-6 dan WAT-12/WAT-14 sudah di-merge ke `development`. Tabel sensor ternyata bernama `devices` (model `Device`). PRD ini disesuaikan dengan skema tersebut: field "jenis parameter" dihapus karena satu device mengukur banyak parameter, status memakai enum `devices` yang sudah ada, dan blocker skema sudah selesai.
>
> **Keputusan v1.2 (relasi Business, opsi A):** Secara fungsional, sensor WAT-4 **tidak terkait bisnis**. Tidak ada field, halaman, atau logika business yang terlihat pengguna. Kolom `devices.business_id` tetap ada karena wajib di skema WAT-12/WAT-14 dan dipakai alur anomali serta notifikasi (`incidents.business_id`, `NotifyBusinessOwnerListener`). Kolom itu diisi otomatis oleh server. Opsi lain yang ditolak: (B) melepas relasi, karena mengubah 5 file WAT-12/WAT-14 dan harus menjadi tiket refactor sendiri; (C) membuat tabel `sensors` baru, karena redundan dengan `devices`.

---

## Executive Summary

WaterSense memantau IPAL milik satu pelaku usaha kuliner. Perangkat sensor (device) mengirim pembacaan ke `sensor_data`, yang lalu dipakai untuk deteksi anomali (`AnomalyDetectionService`), notifikasi pemilik (WAT-14), dan perbandingan dengan data lab (WAT-12). Saat ini belum ada cara mendaftarkan device lewat aplikasi. Device hanya bisa dibuat lewat factory atau database.

WAT-4 memberi Teknisi Operasional halaman untuk **mendaftarkan device baru** dan **melihat daftar device terdaftar**, langsung di tabel `devices` yang sudah dipakai modul lain.

---

## Problem Statement

**Current Situation**: Tabel `devices` sudah ada dan menjadi rujukan `sensor_data`, `incidents`, dan `lab_data`. Namun belum ada UI untuk mengisinya, sehingga device baru tidak bisa masuk ke sistem tanpa akses database.

**Proposed Solution**: Halaman "Perangkat Sensor" khusus Teknisi Operasional, berisi daftar device dan form pendaftaran.

**Business Impact**: Device yang terpasang tercatat dengan kode unik. Data sensor, incident, dan data lab bisa langsung dikaitkan ke device tersebut.

---

## Success Metrics

**Primary KPI:**
- **Device terpakai lintas modul**: device yang didaftarkan lewat WAT-4 bisa dipakai `sensor_data` (lewat `device_id`) dan muncul sebagai pilihan `device_id` di modul lain tanpa input ulang. Diukur saat demo integrasi sprint.

**Indikator pendukung (diuji otomatis):**
- `device_code` duplikat ditolak.
- Seluruh test yang sudah ada (`RoleAccessTest`, `SensorReadingTest`, `LabDataTest`, `AnomalyNotificationTest`, `AnomalyDetectionServiceTest`) tetap lulus, ditambah test WAT-4.

---

## User Personas

### Primary: Teknisi Operasional
- **Role**: `Role::TeknisiOperasional`. Saat ini sudah punya menu "Monitoring EC Real-time".
- **Goals**: Mencatat setiap device yang baru dipasang di IPAL.
- **Pain Points**: Belum ada tempat mendaftarkan device.
- **Technical Level**: Intermediate.

### Secondary: Teknisi, Pelaku Usaha (konsumen data)
- Memakai data device secara tidak langsung, lewat data lab, incident, dan notifikasi. Tidak punya akses ke halaman pendaftaran.

---

## User Stories & Acceptance Criteria

### Story 1: Mendaftarkan device baru

**As a** Teknisi Operasional
**I want to** mendaftarkan perangkat sensor baru
**So that** perangkat dapat digunakan dalam sistem

**Acceptance Criteria:**
- [ ] Form dibuka dari kartu "Perangkat Sensor" di dashboard Teknisi Operasional, di samping kartu "Monitoring EC Real-time".
- [ ] Field wajib: kode perangkat, nama perangkat, titik pemasangan, dan tanggal pemasangan.
- [ ] Titik pemasangan dipilih dari daftar tetap: Inlet, Bak Ekualisasi, Bak Pengolahan, Outlet.
- [ ] Form dan daftar tidak menampilkan apa pun tentang business. `business_id` diisi otomatis oleh server (lihat "Penanganan `business_id`").
- [ ] Device baru tersimpan dengan `status = offline` dan `last_seen_at = null`. Status berubah menjadi `online` setelah device mengirim data (di luar WAT-4).
- [ ] Setelah berhasil, pengguna diarahkan ke daftar device dengan pesan "Perangkat berhasil didaftarkan."
- [ ] Kode perangkat yang sudah terdaftar ditolak dengan pesan "Kode perangkat sudah terdaftar." Input lain tetap terisi.
- [ ] Tanggal pemasangan setelah hari ini ditolak.
- [ ] Jika data usaha belum ada di database, form tidak bisa disubmit dan tampil pesan "Data usaha belum tersedia. Hubungi admin."

### Story 2: Melihat daftar device

**As a** Teknisi Operasional
**I want to** melihat semua device yang sudah didaftarkan
**So that** saya tidak mendaftarkan perangkat yang sama dua kali

**Acceptance Criteria:**
- [ ] Tabel menampilkan kode, nama, titik pemasangan, tanggal pemasangan, status (online/offline/error), dan terakhir terlihat (`last_seen_at`, atau "—" jika kosong).
- [ ] Urutan: device terbaru di atas. Paginasi 15 per halaman.
- [ ] Jika belum ada device, tampil empty state dengan tombol "Daftarkan Perangkat".
- [ ] Device lama yang kolom barunya kosong (dibuat sebelum WAT-4) tetap tampil, dengan "—" pada kolom kosong.

### Story 3: Pembatasan akses

**As a** sistem
**I want to** membatasi halaman ini hanya untuk Teknisi Operasional
**So that** data master device tidak diubah role lain

**Acceptance Criteria:**
- [ ] Role selain `teknisi_operasional` mendapat 403, dan tamu diarahkan ke login.
- [ ] URL WAT-4 ditambahkan ke `izinPerUrl()` di `RoleAccessTest`.

---

## Functional Requirements

### Route

Route ditambahkan **ke grup `role:teknisi_operasional` yang sudah ada** di `routes/web.php` (grup yang berisi `monitoring-ec`, dengan prefix `teknisi` dan name `teknisi.`):

| Method | URL | Name | Aksi |
|---|---|---|---|
| GET | `/teknisi/perangkat` | `teknisi.perangkat.index` | daftar device |
| GET | `/teknisi/perangkat/daftar` | `teknisi.perangkat.create` | form |
| POST | `/teknisi/perangkat` | `teknisi.perangkat.store` | simpan |

### Model data

**Tabel `devices` yang sudah ada (milik WAT-12/WAT-14, jangan diubah strukturnya):**

| Kolom | Dipakai WAT-4 |
|---|---|
| `business_id` | diisi otomatis (single-tenant) |
| `device_code` (unique) | = kode perangkat |
| `status` (`online`/`offline`/`error`, default `offline`) | tidak diisi, memakai default |
| `last_seen_at` | tidak diisi |

**Kolom baru (migration terpisah `add_registration_fields_to_devices_table`):**

| Kolom | Tipe | Catatan |
|---|---|---|
| `name` | string(100), nullable | nullable agar `DeviceFactory` dan test yang ada tetap jalan; wajib di level validasi form |
| `installation_point` | string, nullable | nilai dari enum `App\Enums\InstallationPoint`: `inlet`, `equalization`, `treatment`, `outlet` |
| `installed_at` | date, nullable | wajib di level validasi form, ≤ hari ini |

Kolom baru dibuat nullable karena device lama dan `DeviceFactory` tidak mengisinya. Kewajiban isi ditegakkan oleh Form Request, bukan oleh database.

### Penanganan `business_id` (detail teknis tersembunyi)

Sistem single-tenant, jadi dari sisi pengguna sensor tidak punya relasi bisnis. Satu-satunya kode WAT-4 yang menyentuh business adalah pengisian otomatis di `DeviceController@store`:

- Ambil satu record `Business` yang ada (`Business::query()->first()`), lalu isi `business_id` device dengan id-nya.
- Jika tabel `businesses` kosong, halaman form menampilkan pesan "Data usaha belum tersedia. Hubungi admin." dan `store` menolak penyimpanan tanpa error 500.
- WAT-4 **tidak** membuat model, factory, form, atau halaman Business, dan tidak mengubah relasi `Device::business()`.

### Out of Scope
- Mengubah, menghapus, atau mengganti status device (Phase 2).
- Mengubah status `online`/`offline`/`error` dan `last_seen_at`. Itu ranah penerimaan data sensor.
- Token API dan integrasi device IoT fisik.
- Membuat data `Business` dari UI.
- Menyatukan `sensor_readings` (EC, WAT-3/WAT-6) dengan `devices` (lihat Risiko).

---

## Aturan Kolaborasi & Batas Perubahan Kode

### 1. Pakai yang sudah ada, jangan buat ulang

| Kebutuhan | Gunakan | Jangan |
|---|---|---|
| Tabel & model perangkat | `devices` + `App\Models\Device` | Tabel atau model `sensors` baru |
| Relasi usaha | `App\Models\Business`, `Device::business()` | Kolom atau relasi pemilik baru |
| Factory | `DeviceFactory`, `BusinessFactory` | Factory baru untuk device |
| Status device | Enum kolom `status` yang ada | Status `aktif`/`nonaktif` baru |
| Grup route | Grup `role:teknisi_operasional` yang sudah ada | Grup middleware baru dengan role yang sama |
| Pembatasan role | Middleware `role:` | Pengecekan role manual di controller |
| Komponen form | `<x-input-label>`, `<x-text-input>`, `<x-input-error>`, `<x-primary-button>`, `<x-secondary-button>` | Komponen input baru |
| Warna | Token `primary`/`secondary`/`tertiary`/`neutral` | Warna hex baru |

### 2. File baru WAT-4

Penamaan mengikuti konvensi yang ada di project (`LabDataController`, `StoreLabDataRequest`, `SensorReadingController`):

- `app/Http/Controllers/DeviceController.php` (`index`, `create`, `store`)
- `app/Http/Requests/StoreDeviceRequest.php`
- `app/Enums/InstallationPoint.php` (dengan method `label()` untuk teks Indonesia)
- `database/migrations/2026_10_26_xxxxxx_add_registration_fields_to_devices_table.php`
- `resources/views/teknisi/perangkat/index.blade.php`, `resources/views/teknisi/perangkat/create.blade.php`
- `tests/Feature/DeviceRegistrationTest.php`

### 3. File bersama yang diubah (rawan conflict, ubah seminimal mungkin)

| File | Perubahan yang diizinkan |
|---|---|
| `routes/web.php` | Tambah `use DeviceController` dan 3 baris route di dalam grup `role:teknisi_operasional` yang ada. Route lain tidak disentuh. |
| `app/Models/Device.php` | Tambah `name`, `installation_point`, `installed_at` ke `$fillable`, serta cast `installed_at => date` dan `installation_point => InstallationPoint::class`. Relasi yang ada tidak diubah. |
| `resources/views/teknisi/dashboard.blade.php` | Ubah `$menuMonitoringEc` (satu item) menjadi array menu Teknisi Operasional (Monitoring EC + Perangkat Sensor), lalu render dengan `@foreach` di blok `TeknisiOperasional` yang ada, supaya markup kartu tidak diduplikasi lagi. Blok menu Teknisi tidak disentuh. |
| `tests/Feature/RoleAccessTest.php` | Tambah 2 baris URL di `izinPerUrl()`. |
| `docs/contracts.md` | Tambah catatan kolom baru `devices` agar tim lain tahu. |

**Tidak diubah:** migration yang sudah di-merge, `DeviceFactory`, `DatabaseSeeder`, `Role.php`, `CheckRole.php`, layout, dan navigasi.

### 4. Alur git
- Sebelum coding, update `feature/WAT-4` ke `origin/development` terbaru (`a6eb6db`). Saat PRD v1.1 ditulis, branch masih di `df3ae42`.
- Rebase atau merge `origin/development` lagi sebelum membuka PR. PR diarahkan ke `development`.
- Format commit: `feat(WAT-4): ...`
- Jangan commit `package-lock.json` yang berubah hanya karena perbedaan versi npm.

---

## Technical Constraints

### Performance
- Daftar memakai `paginate(15)`.

### Security
- Route berada di dalam grup `auth` + `role:teknisi_operasional`. Form memakai `@csrf`.
- Simpan lewat `$request->validated()`. `business_id` dan `status` diisi oleh server, bukan dari input form.
- Validasi: `device_code` → `required|string|max:50|unique:devices,device_code`; `installation_point` → `Rule::enum(InstallationPoint::class)`; `installed_at` → `required|date|before_or_equal:today`.

### Integration
- **`sensor_data`, `incidents`, `lab_data`**: merujuk `devices.id`. WAT-4 hanya menambah baris device dan tidak mengubah alurnya.
- **`AnomalyDetectionService` / event `SensorDataReceived`**: tidak terpengaruh.

### Technology Stack
- Laravel 12, PHP ^8.2, Blade + Breeze, Tailwind 3, SQLite, PHPUnit 11. Seluruh label UI berbahasa Indonesia.

---

## MVP Scope & Phasing

### Phase 1: MVP (WAT-4)
- Migration kolom baru, enum `InstallationPoint`, dan update `Device`.
- Halaman daftar beserta empty state dan paginasi.
- Form pendaftaran dengan validasi.
- Kartu menu di dashboard Teknisi Operasional.
- Test akses dan test fitur.

### Phase 2: Enhancements
- Ubah data device dan ubah status secara manual.
- Filter berdasarkan titik pemasangan dan status.

### Future Considerations
- Token API per device untuk pengiriman data IoT.
- Menyatukan `sensor_readings` (EC) ke `sensor_data`/`devices`.

---

## Risk Assessment

| Risk | Probability | Impact | Mitigation Strategy |
|------|------------|--------|---------------------|
| Conflict di `routes/web.php`, dashboard teknisi, dan `RoleAccessTest` (tiga backlog sudah menyentuhnya) | High | Med | Perubahan berupa penambahan baris di grup yang ada. Rebase ke `development` sebelum PR. |
| Kolom baru `NOT NULL` merusak `DeviceFactory` dan test tim lain | Med | High | Kolom baru wajib nullable. Kewajiban isi ditegakkan di Form Request. |
| Belum ada record `Business` sehingga insert gagal (FK) | Med | Med | Form diblokir dengan pesan jelas, bukan error 500. Penambahan seeder `Business` disepakati dengan tim, bukan diubah sepihak. |
| Dua sumber data sensor: `sensor_readings` (EC, `sensor_name` teks) dan `sensor_data` (`device_id`) | High | Med | Di luar scope WAT-4. Diangkat ke tim sebagai catatan teknis. |

---

## Dependencies & Blockers

**Dependencies:**
- `devices`, `businesses`, `Device`, `Business`, dan `DeviceFactory` dari WAT-12/WAT-14 sudah tersedia di `development`.
- **Satu baris data `Business` di database lokal/demo.** Ini kebutuhan data, bukan fitur: belum ada tiket yang menyediakan data business, dan `DatabaseSeeder` belum membuatnya.
  - **Di test:** cukup `Business::factory()->create()`. Tidak bergantung pada siapa pun.
  - **Di aplikasi:** usulkan ke tim (riis-mk, pembuat `Business`) agar `DatabaseSeeder` membuat satu Business milik akun demo `usaha@watersense.test`. Jika disetujui, penambahan beberapa baris itu boleh masuk PR WAT-4 dan disebutkan di deskripsi PR.

**Known Blockers:** tidak ada. Implementasi bisa dimulai. Seeder hanya dibutuhkan untuk mencoba aplikasi secara manual.

**Catatan untuk tim (di luar WAT-4):** Desain `Business` dari WAT-12/WAT-14 mendukung multi-usaha, sedangkan sistem dipakai satu pelaku usaha. Jika tim ingin menghapus konsep Business, ajukan sebagai tiket refactor terpisah.

---

## Appendix

### Glossary
- **Device / perangkat sensor**: unit sensor fisik di IPAL. Satu device mengirim beberapa parameter (pH, turbidity, TDS, suhu) ke `sensor_data`.
- **Titik pemasangan**: lokasi device di alur IPAL (Inlet → Bak Ekualisasi → Bak Pengolahan → Outlet).
- **Single-tenant**: satu instalasi sistem melayani satu pelaku usaha.

### References
- `docs/contracts.md`: kontrak tabel dan event bersama
- `database/migrations/2026_10_25_120000_create_watersense_core_tables.php`
- `app/Models/Device.php`, `app/Models/Business.php`, `routes/web.php`, `tests/Feature/RoleAccessTest.php`
