<?php

return [
    'kontak_default' => [
        'nama' => env('PANDUAN_KONTAK_NAMA', 'Tim Teknisi WaterSense'),
        'wa' => env('PANDUAN_KONTAK_WA', ''),
        'email' => env('PANDUAN_KONTAK_EMAIL', ''),
        'jam' => env('PANDUAN_KONTAK_JAM', 'Senin-Sabtu, 08.00-17.00'),
    ],
    'prinsip' => [
        'Pengolahan limbah dijalankan dan dirawat oleh teknisi, bukan oleh pemilik usaha.',
        'Tugas Anda: memantau status, menyetujui jadwal, dan melaporkan kejanggalan.',
        'Jangan membuka, menyentuh, atau mengubah pengaturan reaktor dan sensor.',
        'Jika ada yang tidak biasa (bau menyengat, air keruh, alarm), hubungi teknisi.',
    ],
    'alur' => [
        ['judul' => 'Limbah masuk', 'isi' => 'Air sisa cucian dan minyak dari dapur dialirkan ke bak penampungan awal.'],
        ['judul' => 'Pengolahan', 'isi' => 'Air diolah di reaktor elektrokoagulasi yang memakai listrik untuk menggumpalkan kotoran.'],
        ['judul' => 'Pengukuran hasil', 'isi' => 'Air hasil olahan diukur di bak akhir lalu dibandingkan dengan baku mutu.'],
        ['judul' => 'Pelaporan kepatuhan', 'isi' => 'Sistem menampilkan apakah kualitas air sudah memenuhi baku mutu lingkungan.'],
    ],
    'peran' => [
        ['peran' => 'Pelaku Usaha (Anda)', 'tugas' => 'Memantau status, melihat laporan kepatuhan, menyetujui jadwal perbaikan, melaporkan kejanggalan.'],
        ['peran' => 'Teknisi Operasional', 'tugas' => 'Mengoperasikan dan merawat reaktor EC, membersihkan bak, menangani peringatan sensor.'],
        ['peran' => 'Pengawas DLH', 'tugas' => 'Memeriksa data historis dan kepatuhan, dapat mengirim surat peringatan atau rekomendasi.'],
    ],
    'fitur' => [
        ['nama' => 'Status Operasional', 'pengertian' => 'Menampilkan kondisi pengolahan limbah di usaha Anda: aktif, idle, atau sedang maintenance.', 'langkah' => ['Buka menu Dashboard.', 'Lihat label status pada kartu reaktor.', 'Jika status maintenance, teknisi sedang bekerja.']],
        ['nama' => 'Laporan Kepatuhan Baku Mutu', 'pengertian' => 'Ringkasan apakah air olahan sudah memenuhi batas yang ditetapkan peraturan lingkungan.', 'langkah' => ['Buka menu Laporan Kepatuhan.', 'Pilih periode laporan.', 'Perhatikan status Memenuhi atau Tidak Memenuhi pada tiap parameter.', 'Jika Tidak Memenuhi, hubungi teknisi.']],
        ['nama' => 'Jadwal Pembersihan Siklus Bak', 'pengertian' => 'Daftar jadwal teknisi membersihkan bak pengolahan.', 'langkah' => ['Buka menu Jadwal Pembersihan.', 'Lihat tanggal dan status tiap jadwal.', 'Pastikan area bak mudah dijangkau pada hari pembersihan.']],
        ['nama' => 'Persetujuan Jadwal Perbaikan', 'pengertian' => 'Teknisi mengusulkan jadwal perbaikan untuk persetujuan Anda.', 'langkah' => ['Buka menu Persetujuan Jadwal.', 'Baca tanggal, jam, dan alasan perbaikan.', 'Pilih Setujui atau minta penjadwalan ulang.']],
        ['nama' => 'Panduan Baku Mutu', 'pengertian' => 'Informasi umum tentang baku mutu, cara membaca laporan, dan kontak teknisi.', 'langkah' => ['Gunakan tab di atas untuk berpindah topik.', 'Gunakan tombol WhatsApp atau email di kartu kontak untuk menghubungi teknisi.']],
    ],
    'baku_mutu' => [
        ['param' => 'pH', 'satuan' => '-', 'batas' => '6 - 9', 'arti' => 'Tingkat keasaman air. Terlalu asam atau basa merusak lingkungan perairan.'],
        ['param' => 'BOD', 'satuan' => 'mg/L', 'batas' => '30', 'arti' => 'Kebutuhan oksigen untuk menguraikan bahan organik.'],
        ['param' => 'COD', 'satuan' => 'mg/L', 'batas' => '100', 'arti' => 'Total bahan yang dapat dioksidasi secara kimia.'],
        ['param' => 'TSS', 'satuan' => 'mg/L', 'batas' => '30', 'arti' => 'Padatan tersuspensi yang membuat air keruh.'],
        ['param' => 'Minyak dan lemak', 'satuan' => 'mg/L', 'batas' => '5', 'arti' => 'Sisa minyak goreng dan lemak dapur.'],
        ['param' => 'Amonia', 'satuan' => 'mg/L', 'batas' => '10', 'arti' => 'Berasal dari sisa makanan dan protein.'],
        ['param' => 'Total coliform', 'satuan' => 'jumlah/100 mL', 'batas' => '3.000', 'arti' => 'Indikator pencemaran bakteri.'],
    ],
    'sensor' => [
        ['param' => 'pH', 'arti' => 'Keasaman air. Idealnya stabil di kisaran netral.'],
        ['param' => 'Turbidity', 'arti' => 'Tingkat kekeruhan (NTU). Setelah pengolahan nilainya seharusnya turun.'],
        ['param' => 'TDS', 'arti' => 'Zat terlarut dalam air (mg/L). Membantu menilai efektivitas pengolahan.'],
        ['param' => 'Suhu', 'arti' => 'Suhu air limbah. Suhu ekstrem memengaruhi proses pengolahan.'],
        ['param' => 'Tegangan dan arus', 'arti' => 'Daya listrik reaktor EC. Dipantau teknisi, bukan oleh pemilik usaha.'],
    ],
    'hubungi_teknisi' => [
        'Status reaktor menunjukkan maintenance lebih lama dari jadwal.',
        'Laporan kepatuhan menunjukkan parameter Tidak Memenuhi.',
        'Air hasil olahan tampak keruh, berbau menyengat, atau berminyak.',
        'Ada alarm, lampu indikator, atau bunyi tidak biasa dari perangkat.',
        'Ada kebocoran, genangan, atau bak meluap.',
        'Anda menerima surat peringatan dari DLH dan butuh bantuan menindaklanjuti.',
    ],
    'faq' => [
        ['q' => 'Apakah saya perlu merawat alat sendiri?', 'a' => 'Tidak. Perawatan dilakukan teknisi sesuai jadwal. Anda cukup memantau dan menyetujui jadwal.'],
        ['q' => 'Apa arti status Tidak Memenuhi?', 'a' => 'Ada parameter air olahan yang melewati batas. Segera hubungi teknisi agar diperiksa.'],
        ['q' => 'Kenapa data tidak berubah?', 'a' => 'Perangkat mungkin berhenti mengirim data. Laporkan ke teknisi.'],
        ['q' => 'Apakah data saya dilihat orang lain?', 'a' => 'Data usaha dapat diaudit Dinas Lingkungan Hidup untuk memeriksa kepatuhan.'],
    ],
];
