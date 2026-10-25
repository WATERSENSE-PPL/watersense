<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function usahaDashboard()
    {
        // ------------------------------------------------------------------
        // DATA DUMMY SESUAI STRUKTUR TIKET JIRA & TAHAPAN EC
        // ------------------------------------------------------------------

        // Nilai awal air limbah sebelum masuk reaktor EC
        $dasar = [
            ['nama' => 'COD',            'satuan' => 'mg/L', 'nilai' => 900, 'tipe' => 'polutan'],
            ['nama' => 'BOD',            'satuan' => 'mg/L', 'nilai' => 480, 'tipe' => 'polutan'],
            ['nama' => 'TSS',            'satuan' => 'mg/L', 'nilai' => 420, 'tipe' => 'polutan'],
            ['nama' => 'Minyak & Lemak', 'satuan' => 'mg/L', 'nilai' => 60,  'tipe' => 'polutan'],
            ['nama' => 'Kekeruhan',      'satuan' => 'NTU',  'nilai' => 180, 'tipe' => 'polutan'],
            ['nama' => 'pH',             'satuan' => '',     'nilai' => 6.2, 'tipe' => 'netral'],
        ];

        // Sisa polutan setelah tiap tahap (1 = 100% masih ada)
        $sisa = [1, 0.85, 0.70, 0.50, 0.30];

        // Selisih hasil lab terhadap sensor
        $selisihLab = [0.02, -0.03, 0.04, 0.12, -0.01, 0.01];

        $tahap = [
            [
                'slug' => 'pembentukan-koagulan', 'tiket' => 'WAT-10',
                'nama' => 'Pembentukan Koagulan',
                'deskripsi' => 'Anoda terlarut dan menghasilkan ion logam (koagulan) secara elektrolitis.',
                'story' => 'Sebagai pelaku usaha kuliner, saya dapat melihat data awal dan akhir serta perbandingan pengukuran kualitas air limbah pada tahap pembentukan koagulan secara elektrolitis.',
            ],
            [
                'slug' => 'destabilisasi', 'tiket' => 'WAT-11',
                'nama' => 'Destabilisasi Kontaminan',
                'deskripsi' => 'Muatan partikel pencemar dinetralkan sehingga tidak lagi saling tolak.',
                'story' => 'Sebagai pelaku usaha kuliner, saya dapat melihat data awal dan akhir serta perbandingan pengukuran kualitas air limbah pada tahap Destabilisasi Kontaminan.',
            ],
            [
                'slug' => 'agregasi-flok', 'tiket' => 'WAT-12',
                'nama' => 'Agregasi & Flok',
                'deskripsi' => 'Partikel yang sudah netral menggumpal menjadi flok yang lebih besar.',
                'story' => 'Sebagai pelaku usaha kuliner, saya dapat melihat data awal dan akhir serta perbandingan pengukuran kualitas air limbah pada tahap Agregasi dan Pembentukan Flok.',
            ],
            [
                'slug' => 'pemisahan', 'tiket' => 'WAT-13',
                'nama' => 'Pemisahan',
                'deskripsi' => 'Flok dipisahkan dari air dengan cara mengendap atau mengapung.',
                'story' => 'Sebagai pelaku usaha kuliner, saya dapat melihat data awal dan akhir serta perbandingan pengukuran kualitas air limbah pada tahap Pemisahan.',
            ],
        ];

        $stages = [];
        foreach ($tahap as $i => $t) {
            $parameter = [];
            foreach ($dasar as $k => $d) {
                if ($d['tipe'] === 'polutan') {
                    $awal  = round($d['nilai'] * $sisa[$i], 2);
                    $akhir = round($d['nilai'] * $sisa[$i + 1], 2);
                } else { // pH naik perlahan
                    $awal  = round($d['nilai'] + $i * 0.25, 2);
                    $akhir = round($awal + 0.25, 2);
                }

                $parameter[] = [
                    'nama'   => $d['nama'],
                    'satuan' => $d['satuan'],
                    'tipe'   => $d['tipe'],
                    'awal'   => $awal,
                    'akhir'  => $akhir,
                    'lab'    => round($akhir * (1 + $selisihLab[$k]), 2),
                ];
            }

            $stages[] = [
                'slug'      => $t['slug'],
                'tiket'     => $t['tiket'],
                'tahap'     => $t['nama'],
                'deskripsi' => $t['deskripsi'],
                'story'     => $t['story'],
                'parameter' => $parameter,
            ];
        }

        // Disesuaikan agar memanggil view folder usaha dengan variabel $stages
        return view('usaha.dashboard', compact('stages'));
    }
}