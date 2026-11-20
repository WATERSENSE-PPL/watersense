# Schema Database WaterSense (MySQL)

Sumber kebenaran schema adalah migrasi di `database/migrations`. Dokumen ini
merangkumnya. Migrasi redesign memakai prefix `2026_11_20_*` dan hanya
**menambah** ke schema lama, jadi nama tabel yang sudah dipakai kode
(`devices`, `sensor_data`, `lab_data`, `incidents`) tetap sama.

Aplikasi berjalan di MySQL (`.env.example`). Test tetap memakai SQLite in-memory
(`phpunit.xml`).

## Hierarki

```
Kawasan (areas) ◄── pengawas (area_user, satu pengawas bisa banyak kawasan)
  └─ Usaha (businesses) ◄── pemilik (users)
       └─ Bak (tanks)  inlet → ekualisasi → pengolahan/reaktor EC → outlet
            ├─ Perangkat sensor (devices) ─► Data sensor (sensor_data) ─► Insiden (incidents) ─► Foto (incident_photos)
            └─ Perawatan (maintenances)
       ├─ Data lab (lab_data)
       └─ Surat peringatan (warning_letters)
Panduan (guides) berdiri sendiri. Teknisi melihat semua usaha → sensor.
```

## ERD

```mermaid
erDiagram
    areas ||--o{ area_user : ""
    users ||--o{ area_user : pengawas
    areas |o--o{ businesses : memuat
    users ||--o{ businesses : memiliki
    businesses ||--o{ tanks : punya
    businesses ||--o{ devices : punya
    tanks |o--o{ devices : "terpasang di"
    devices ||--o{ sensor_data : mengirim
    devices ||--o{ incidents : memicu
    sensor_data |o--o{ incidents : sumber
    incidents ||--o{ incident_photos : bukti
    businesses ||--o{ lab_data : ""
    tanks ||--o{ maintenances : dirawat
    businesses ||--o{ warning_letters : menerima
    users ||--o{ warning_letters : menerbitkan
```

## Tabel

| Tabel | Isi | PBI | Status |
|---|---|---|---|
| `users` | Akun + `role` | #1–#3 | lama |
| `areas` | Kawasan | #3, #24, #25 | **baru** |
| `area_user` | Kawasan yang dipegang pengawas | #3, #24 | **baru** |
| `businesses` | Usaha kuliner; `area_code` diganti `area_id`, tambah `address` | semua | diubah |
| `tanks` | Bak; `type` = nilai `App\Enums\InstallationPoint` | #6, #13, #17, #24 | **baru** |
| `devices` | Perangkat sensor; tambah `tank_id` | #4, #5, #16 | diubah |
| `sensor_data` | pH, kekeruhan, TDS, suhu; tambah `ec` | #6, #13, #22 | diubah |
| `lab_data` | Hasil lab raw (awal) / treated (akhir) per tahap | #7–#12 | lama |
| `incidents` | Anomali + status penanganan | #14, #15 | lama |
| `incident_photos` | Foto bukti servis | #15 | lama |
| `maintenances` | Jadwal, persetujuan, dan pengingat perawatan bak | #17–#19, #21 | **baru** |
| `warning_letters` | Surat peringatan/rekomendasi, terkait insiden (dari WAT-28) | #25 | dari main |
| `maintenance_logs` | Catatan hasil perbaikan per perangkat; satu-satunya tempat hasil pekerjaan (dari WAT-23) | #20 | dari main |
| `guides` | Panduan baku mutu & SOP (Markdown) | #26 | **baru** |
| ~~`sensor_readings`~~ | Tabel EC manual lama, tidak dipakai kode | — | **dihapus** |

`devices.tank_id` diisi otomatis oleh model `Device` dari `business_id` +
`installation_point`, jadi form registrasi perangkat tidak berubah. Bak dibuat
otomatis bila belum ada (`Tank::forPoint`).

## Ambang alarm dan baku mutu

Keduanya ada di `config/water_quality.php`:
- `thresholds`: batas alarm hijau/kuning/merah dari data sensor (#13).
- `quality_standards`: baku mutu untuk laporan kepatuhan (#23) dari `lab_data`
  bertipe `treated`. Nilai demo: pH 6–9, BOD 30, COD 100, TSS 30, minyak &
  lemak 5 mg/L. Mengikuti angka umum air limbah domestik (Permen LH 11/2025,
  pengganti P.68/2016), tidak divalidasi secara hukum.

## Belum dikerjakan

Tabel untuk Sprint 2 sudah ada, tetapi fiturnya belum: jadwal maintenance
(`maintenances`), panduan, laporan kepatuhan, serta pembatasan data pengawas per
kawasan (#24).
