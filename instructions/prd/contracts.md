# Kontrak WAT-12 & WAT-14

## Tabel utama
- `businesses`: relasi owner, device, dan incident.
- `devices`: perangkat yang terhubung ke sebuah usaha.
- `sensor_data`: data sensor masuk dari device dengan `device_id` + `recorded_at`.
- `lab_data`: data lab dari teknisi untuk perbandingan dengan sensor; pH sampel `raw` dan `treated` juga diperiksa untuk anomali.
- `incidents`: sumber tunggal anomali untuk semua listener dan notifikasi.

## Event bersama
- `SensorDataReceived`: dipicu setelah `sensor_data` berhasil ditulis. Listener anomali WAT-14 dan WAT-15 tinggal subscribe ke event ini.
- `LabDataRecorded`: dipicu setelah `lab_data` berhasil ditulis. Sampel dengan pH di luar ambang memakai alur incident dan notifikasi yang sama, dengan insiden aktif dipisahkan per jenis limbah.
- `AnomalyDetected`: dipicu saat `AnomalyDetectionService` menghasilkan satu atau lebih incident aktif baru.

## Konsistensi threshold
- Threshold anomali disimpan di `config/water_quality.php` untuk dipakai bersama oleh WAT-13, WAT-14, dan WAT-15.
- Deteksi lab saat ini hanya memakai threshold pH yang sama; BOD, COD, TSS, dan minyak/lemak tidak menghasilkan anomali sampai threshold-nya ditetapkan.
- Jangan hardcode nilai ambang batas di controller/listener.

## Catatan join data lab vs sensor
- `lab_data` dapat di-join dengan `sensor_data` lewat `business_id`, `device_id`, serta tanggal `sampled_at` vs `recorded_at`.
- Kolom `sensor_data` dan `incidents` dipakai sesuai kontrak yang sudah disepakati.
