<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white/85 backdrop-blur-md px-6 py-4 rounded-2xl shadow-xs border border-gray-100">
            <div>
                <span class="text-[10px] font-extrabold tracking-widest uppercase text-[#0D9488] bg-teal-50 px-2.5 py-1 rounded-md">Enterprise IoT Intelligence</span>
                <h2 class="font-black text-2xl text-[#0F172A] tracking-tight mt-1">
                    Dashboard Operasional Reaktor EC
                </h2>
                <p class="text-xs text-gray-500">Sistem Pemantauan Kualitas Air Limbah Sektor Rumah Makan & UMKM</p>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2 bg-emerald-50/80 border border-emerald-200/60 px-4 py-2 rounded-xl shadow-2xs">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                    </span>
                    <span class="text-xs font-bold text-emerald-700">IoT Active & Synced</span>
                </div>
                <div class="hidden sm:flex items-center gap-2 bg-slate-900 text-white px-4 py-2 rounded-xl shadow-2xs">
                    <span class="text-xs font-semibold">🛡️ Kepatuhan: Standar AQS</span>
                </div>
            </div>
        </div>
    </x-slot>

    @php
        // ---------- Helper & kalkulasi (aman terhadap data kosong / non-numerik) ----------
        $num = function ($v) {
            if ($v === null || $v === '') {
                return null;
            }
            $s = str_replace(',', '.', trim((string) $v));
            return is_numeric($s) ? (float) $s : null;
        };

        $stages = collect($stages ?? [])->values()->all();

        // Tema warna per tahap (hanya palet: #0D9488, #0284C7, #10B981, #0F172A)
        $themes = [
            ['text' => 'text-[#0D9488]', 'bg' => 'bg-[#0D9488]', 'soft' => 'bg-teal-50',    'border' => 'border-teal-200',    'grad' => 'from-teal-50/70',    'ring' => 'ring-teal-200'],
            ['text' => 'text-[#0284C7]', 'bg' => 'bg-[#0284C7]', 'soft' => 'bg-sky-50',     'border' => 'border-sky-200',     'grad' => 'from-sky-50/70',     'ring' => 'ring-sky-200'],
            ['text' => 'text-[#10B981]', 'bg' => 'bg-[#10B981]', 'soft' => 'bg-emerald-50', 'border' => 'border-emerald-200', 'grad' => 'from-emerald-50/70', 'ring' => 'ring-emerald-200'],
            ['text' => 'text-[#0F172A]', 'bg' => 'bg-[#0F172A]', 'soft' => 'bg-slate-100',  'border' => 'border-slate-300',   'grad' => 'from-slate-100/80',  'ring' => 'ring-slate-300'],
        ];

        $stageIcons = ['⚡', '🧪', '🫧', '💧'];

        $totalParam = 0;
        $reds = [];
        $accs = [];
        $labRows = [];
        $stageSummary = [];

        foreach ($stages as $i => $stage) {
            $stageReds = [];
            foreach (($stage['parameter'] ?? []) as $p) {
                $totalParam++;
                $a = $num($p['awal'] ?? null);
                $b = $num($p['akhir'] ?? null);
                $l = $num($p['lab'] ?? null);

                if ($a !== null && $b !== null && $a != 0) {
                    $r = (($a - $b) / abs($a)) * 100;
                    $reds[] = $r;
                    $stageReds[] = $r;
                }

                $dev = null;
                if ($b !== null && $l !== null && $l != 0) {
                    $dev = (abs($b - $l) / abs($l)) * 100;
                    $accs[] = max(0, 100 - $dev);
                }

                $labRows[] = [
                    'tahap'  => $stage['tahap'] ?? ('Tahap ' . ($i + 1)),
                    'index'  => $i,
                    'nama'   => $p['nama'] ?? '-',
                    'satuan' => $p['satuan'] ?? '',
                    'akhir'  => $p['akhir'] ?? '-',
                    'lab'    => $p['lab'] ?? '-',
                    'akhirN' => $b,
                    'labN'   => $l,
                    'dev'    => $dev,
                ];
            }
            $stageSummary[$i] = count($stageReds) ? array_sum($stageReds) / count($stageReds) : null;
        }

        $avgRed = count($reds) ? array_sum($reds) / count($reds) : null;
        $avgAcc = count($accs) ? array_sum($accs) / count($accs) : null;
        $validCount = collect($labRows)->filter(fn ($r) => $r['dev'] !== null && $r['dev'] <= 10)->count();
        $labCount = collect($labRows)->filter(fn ($r) => $r['dev'] !== null)->count();
    @endphp

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <div class="py-8 bg-slate-50/50 min-h-screen scroll-smooth" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            <!-- ============ HERO + RINGKASAN ============ -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0F172A] via-slate-900 to-[#0F172A] p-8 md:p-10 text-white shadow-xl border border-slate-800">
                <div class="absolute -top-20 -right-16 w-80 h-80 bg-[#0D9488]/25 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-10 w-72 h-72 bg-[#0284C7]/25 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 text-[10px] font-extrabold tracking-widest uppercase text-teal-300 bg-white/5 border border-white/10 px-3 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#10B981] animate-pulse"></span> Elektrokoagulasi Full-Cycle
                        </span>
                        <h3 class="text-3xl md:text-4xl font-black tracking-tight mt-4 leading-tight">
                            Pantau kualitas air limbah dari <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#0D9488] via-[#10B981] to-[#0284C7]">hulu ke hilir</span>
                        </h3>
                        <p class="text-sm text-slate-300 mt-3 leading-relaxed">
                            Lihat data awal, data akhir, dan perbandingan pengukuran di setiap tahap pengolahan, lalu bandingkan hasil sensor dengan uji laboratorium.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @foreach($stages as $index => $stage)
                            <a href="#tahap-{{ $index + 1 }}" class="group flex items-center gap-2 bg-white/5 hover:bg-white/10 border border-white/10 hover:border-[#10B981]/60 px-4 py-2.5 rounded-xl transition">
                                <span class="text-base">{{ $stageIcons[$index % 4] }}</span>
                                <span class="text-xs font-bold">Tahap {{ $index + 1 }}</span>
                            </a>
                        @endforeach
                        <a href="#perbandingan-lab" class="flex items-center gap-2 bg-[#10B981] hover:bg-[#0D9488] text-white px-4 py-2.5 rounded-xl transition shadow-lg">
                            <span class="text-base">🔬</span>
                            <span class="text-xs font-bold">Sensor vs Lab</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- ============ KARTU STATISTIK ============ -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="bg-gradient-to-br from-white to-teal-50/40 p-6 rounded-3xl shadow-2xs border border-teal-100/60 relative overflow-hidden group hover:shadow-md transition duration-300">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-teal-100/50 rounded-full blur-xl group-hover:scale-125 transition"></div>
                    <span class="text-[11px] font-bold text-[#0D9488] uppercase tracking-wider">Arsitektur Proses</span>
                    <div class="text-3xl font-black text-[#0F172A] mt-2 tracking-tight">{{ count($stages) }} Tahap EC</div>
                    <p class="text-xs text-gray-500 mt-1 font-medium">{{ $totalParam }} parameter dipantau</p>
                </div>

                <div class="bg-gradient-to-br from-white to-blue-50/40 p-6 rounded-3xl shadow-2xs border border-blue-100/60 relative overflow-hidden group hover:shadow-md transition duration-300">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-blue-100/50 rounded-full blur-xl group-hover:scale-125 transition"></div>
                    <span class="text-[11px] font-bold text-[#0284C7] uppercase tracking-wider">Akurasi Sensor IoT</span>
                    <div class="text-3xl font-black text-[#0F172A] mt-2 tracking-tight">{{ $avgAcc !== null ? number_format($avgAcc, 1) . '%' : '-' }}</div>
                    <p class="text-xs text-gray-500 mt-1 font-medium">Validasi silang dengan uji lab</p>
                </div>

                <div class="bg-gradient-to-br from-white to-emerald-50/40 p-6 rounded-3xl shadow-2xs border border-emerald-100/60 relative overflow-hidden group hover:shadow-md transition duration-300">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-emerald-100/50 rounded-full blur-xl group-hover:scale-125 transition"></div>
                    <span class="text-[11px] font-bold text-[#10B981] uppercase tracking-wider">Rata-rata Perubahan</span>
                    <div class="text-3xl font-black text-[#10B981] mt-2 tracking-tight">{{ $avgRed !== null ? number_format(abs($avgRed), 1) . '%' : '-' }}</div>
                    <p class="text-xs text-gray-500 mt-1 font-medium">Awal → akhir seluruh tahap</p>
                </div>

                <div class="bg-gradient-to-br from-white to-slate-100/60 p-6 rounded-3xl shadow-2xs border border-slate-200/70 relative overflow-hidden group hover:shadow-md transition duration-300">
                    <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-slate-200/60 rounded-full blur-xl group-hover:scale-125 transition"></div>
                    <span class="text-[11px] font-bold text-[#0F172A] uppercase tracking-wider">Parameter Sesuai Lab</span>
                    <div class="text-3xl font-black text-[#0F172A] mt-2 tracking-tight">{{ $validCount }}<span class="text-lg text-gray-400 font-bold">/{{ $labCount }}</span></div>
                    <p class="text-xs text-gray-500 mt-1 font-medium">Deviasi sensor ≤ 10%</p>
                </div>
            </div>

            <!-- ============ TAHAP 1–4 : DATA AWAL, AKHIR & PERBANDINGAN ============ -->
            @foreach($stages as $index => $stage)
                @php
                    $t = $themes[$index % 4];
                    $params = $stage['parameter'] ?? [];
                    $sum = $stageSummary[$index] ?? null;
                @endphp

                <section id="tahap-{{ $index + 1 }}" class="bg-white rounded-3xl shadow-2xs border border-gray-100 overflow-hidden scroll-mt-24">
                    <!-- Header tahap -->
                    <div class="bg-gradient-to-r {{ $t['grad'] }} to-white p-7 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <div class="shrink-0 w-14 h-14 rounded-2xl {{ $t['bg'] }} text-white flex items-center justify-center text-2xl shadow-lg ring-4 {{ $t['ring'] }}">
                                {{ $stageIcons[$index % 4] }}
                            </div>
                            <div>
                                <span class="text-[10px] font-extrabold tracking-widest uppercase {{ $t['text'] }} {{ $t['soft'] }} px-2.5 py-1 rounded-md">Tahap {{ $index + 1 }} dari {{ count($stages) }}</span>
                                <h3 class="text-xl font-black text-[#0F172A] tracking-tight mt-2">{{ $stage['tahap'] ?? 'Tahap ' . ($index + 1) }}</h3>
                                <p class="text-xs text-gray-500 mt-1 max-w-2xl leading-relaxed">{{ $stage['deskripsi'] ?? '' }}</p>
                            </div>
                        </div>

                        <div class="shrink-0 flex items-center gap-3 bg-white border {{ $t['border'] }} rounded-2xl px-5 py-3 shadow-2xs">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Rata-rata Perubahan</div>
                                <div class="text-2xl font-black {{ $t['text'] }}" style="font-family: 'JetBrains Mono', monospace;">
                                    {{ $sum !== null ? ($sum >= 0 ? '↓ ' : '↑ ') . number_format(abs($sum), 1) . '%' : '-' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu parameter -->
                    <div class="p-7 grid grid-cols-1 lg:grid-cols-2 gap-5">
                        @forelse($params as $param)
                            @php
                                $a = $num($param['awal'] ?? null);
                                $b = $num($param['akhir'] ?? null);
                                $selisih = ($a !== null && $b !== null) ? $a - $b : null;
                                $persen = ($a !== null && $b !== null && $a != 0) ? (($a - $b) / abs($a)) * 100 : null;
                                $wAkhir = ($a !== null && $b !== null && $a != 0) ? max(2, min(100, abs($b / $a) * 100)) : 0;
                            @endphp

                            <div class="border border-gray-200/70 rounded-2xl p-5 hover:border-[#0D9488] hover:shadow-lg transition-all duration-300 bg-gradient-to-b from-gray-50/50 to-white">
                                <div class="flex items-center justify-between mb-4">
                                    <h4 class="font-extrabold text-[#0F172A] text-sm">{{ $param['nama'] ?? '-' }}</h4>
                                    @if($persen !== null)
                                        <span class="text-xs font-bold px-2.5 py-1 rounded-full border {{ $persen >= 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-sky-50 text-sky-700 border-sky-200/70' }}" style="font-family: 'JetBrains Mono', monospace;">
                                            {{ $persen >= 0 ? '↓' : '↑' }} {{ number_format(abs($persen), 1) }}%
                                        </span>
                                    @endif
                                </div>

                                <!-- Awal vs Akhir -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="bg-white rounded-xl border border-gray-100 p-3.5 shadow-2xs">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Data Awal</div>
                                        <div class="mt-1 text-lg font-bold text-gray-700" style="font-family: 'JetBrains Mono', monospace;">{{ $param['awal'] ?? '-' }}</div>
                                        <div class="text-[10px] text-gray-400">{{ $param['satuan'] ?? '' }}</div>
                                    </div>
                                    <div class="bg-white rounded-xl border border-emerald-100 p-3.5 shadow-2xs">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-[#10B981]">Data Akhir</div>
                                        <div class="mt-1 text-lg font-extrabold text-[#10B981]" style="font-family: 'JetBrains Mono', monospace;">{{ $param['akhir'] ?? '-' }}</div>
                                        <div class="text-[10px] text-gray-400">{{ $param['satuan'] ?? '' }}</div>
                                    </div>
                                </div>

                                <!-- Bar perbandingan -->
                                <div class="mt-4 space-y-2.5">
                                    <div>
                                        <div class="flex justify-between text-[10px] font-semibold text-gray-400 mb-1"><span>Awal</span><span>100%</span></div>
                                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-slate-400" style="width: 100%"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-[10px] font-semibold text-gray-400 mb-1"><span>Akhir</span><span>{{ $a !== null && $b !== null && $a != 0 ? number_format($wAkhir, 1) . '% dari awal' : '-' }}</span></div>
                                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-gradient-to-r from-[#0D9488] to-[#10B981]" style="width: {{ $wAkhir }}%"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                                    <span class="text-gray-400 font-medium">Selisih (awal − akhir)</span>
                                    <span class="font-bold text-[#0F172A]" style="font-family: 'JetBrains Mono', monospace;">
                                        {{ $selisih !== null ? number_format($selisih, 2) . ' ' . ($param['satuan'] ?? '') : '-' }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="lg:col-span-2 text-center text-sm text-gray-400 py-8">Belum ada data parameter untuk tahap ini.</div>
                        @endforelse
                    </div>
                </section>
            @endforeach

            <!-- ============ PERBANDINGAN SENSOR IoT vs UJI LAB ============ -->
            <section id="perbandingan-lab" class="bg-white p-7 rounded-3xl shadow-2xs border border-gray-100 space-y-6 scroll-mt-24">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <span class="text-[10px] font-extrabold tracking-widest uppercase text-[#0284C7] bg-sky-50 px-2.5 py-1 rounded-md">Validasi Kalibrasi</span>
                        <h3 class="text-lg font-black text-[#0F172A] tracking-tight mt-2">Perbandingan Sensor IoT vs Uji Laboratorium</h3>
                        <p class="text-xs text-gray-400">Bandingkan hasil akhir sensor dengan hasil lab untuk setiap parameter.</p>
                    </div>
                    <button onclick="alert('Mengunduh laporan audit compliance resmi...')" class="bg-slate-900 hover:bg-black text-white px-5 py-2.5 rounded-xl text-xs font-bold transition shadow-md flex items-center gap-2">
                        <span>📥 Unduh Laporan Audit</span>
                    </button>
                </div>

                <!-- Panel grafik batang berpasangan -->
                <div class="bg-gradient-to-br from-slate-950 via-[#0F172A] to-slate-900 p-6 md:p-8 rounded-3xl text-white shadow-2xl relative overflow-hidden border border-slate-800">
                    <div class="absolute -top-24 -right-24 w-72 h-72 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-24 -left-24 w-72 h-72 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4 relative z-10">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-teal-400 animate-ping"></span>
                                <span class="text-[10px] tracking-widest text-teal-400 uppercase font-bold" style="font-family: 'JetBrains Mono', monospace;">Live Telemetry Stream</span>
                            </div>
                            <h4 class="text-base font-extrabold text-white mt-1">Sensor Akhir vs Hasil Lab per Parameter</h4>
                        </div>
                        <div class="flex items-center gap-5 text-xs font-semibold bg-slate-900/80 px-4 py-2 rounded-xl border border-slate-800">
                            <span class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#0284C7] ring-4 ring-blue-500/20"></span> Sensor IoT</span>
                            <span class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#10B981] ring-4 ring-emerald-500/20"></span> Uji Lab</span>
                        </div>
                    </div>

                    <div class="relative z-10 grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
                        @forelse($labRows as $row)
                            @php
                                $maxV = max(abs($row['akhirN'] ?? 0), abs($row['labN'] ?? 0));
                                $wS = $maxV > 0 && $row['akhirN'] !== null ? max(2, abs($row['akhirN']) / $maxV * 100) : 0;
                                $wL = $maxV > 0 && $row['labN'] !== null ? max(2, abs($row['labN']) / $maxV * 100) : 0;
                            @endphp
                            <div class="group">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="text-xs font-bold text-slate-200">{{ $row['nama'] }}
                                        <span class="text-[10px] font-semibold text-slate-500 ml-1">· Tahap {{ $row['index'] + 1 }}</span>
                                    </div>
                                    @if($row['dev'] !== null)
                                        <span class="text-[10px] font-bold text-teal-300" style="font-family: 'JetBrains Mono', monospace;">Δ {{ number_format($row['dev'], 1) }}%</span>
                                    @endif
                                </div>
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1 h-3 rounded-full bg-slate-800/80 overflow-hidden">
                                            <div class="h-full rounded-full bg-gradient-to-r from-[#0284C7] to-sky-400 shadow-[0_0_10px_rgba(2,132,199,0.6)] transition-all duration-500 group-hover:brightness-125" style="width: {{ $wS }}%"></div>
                                        </div>
                                        <span class="w-24 text-right text-[11px] text-sky-300" style="font-family: 'JetBrains Mono', monospace;">{{ $row['akhir'] }} {{ $row['satuan'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1 h-3 rounded-full bg-slate-800/80 overflow-hidden">
                                            <div class="h-full rounded-full bg-gradient-to-r from-[#10B981] to-emerald-300 shadow-[0_0_10px_rgba(16,185,129,0.6)] transition-all duration-500 group-hover:brightness-125" style="width: {{ $wL }}%"></div>
                                        </div>
                                        <span class="w-24 text-right text-[11px] text-emerald-300" style="font-family: 'JetBrains Mono', monospace;">{{ $row['lab'] }} {{ $row['satuan'] }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="md:col-span-2 text-center text-sm text-slate-400 py-6">Belum ada data pembanding.</div>
                        @endforelse
                    </div>

                    <div class="mt-8 pt-4 border-t border-slate-800/80 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-400 gap-2 relative z-10">
                        <span>💡 <strong class="text-white">Cara membaca:</strong> batang biru = sensor IoT, batang hijau = uji lab. Semakin sama panjangnya, semakin akurat sensor.</span>
                        <span class="text-teal-400 font-semibold" style="font-family: 'JetBrains Mono', monospace;">
                            Status Kalibrasi: {{ $avgAcc !== null ? number_format($avgAcc, 1) . '% sinkron' : '-' }}
                        </span>
                    </div>
                </div>

                <!-- Tabel rinci -->
                <div class="overflow-x-auto rounded-2xl border border-gray-100 shadow-2xs">
                    <table class="w-full text-left border-collapse min-w-[760px]">
                        <thead>
                            <tr class="bg-[#0F172A] text-white text-xs font-semibold">
                                <th class="p-4">Tahapan Pengolahan</th>
                                <th class="p-4">Parameter</th>
                                <th class="p-4">Sensor Awal</th>
                                <th class="p-4">Sensor Akhir</th>
                                <th class="p-4">Hasil Lab</th>
                                <th class="p-4">Deviasi</th>
                                <th class="p-4">Status Akurasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @foreach($stages as $index => $stage)
                                @foreach(($stage['parameter'] ?? []) as $param)
                                    @php
                                        $tb = $num($param['akhir'] ?? null);
                                        $tl = $num($param['lab'] ?? null);
                                        $tdev = ($tb !== null && $tl !== null && $tl != 0) ? (abs($tb - $tl) / abs($tl)) * 100 : null;
                                        if ($tdev === null) {
                                            $badge = ['bg-gray-50 text-gray-600 border-gray-200', 'bg-gray-400', 'Belum Ada Data Lab'];
                                        } elseif ($tdev <= 5) {
                                            $badge = ['bg-emerald-50 text-emerald-700 border-emerald-200/60', 'bg-emerald-500', 'Valid & Akurat'];
                                        } elseif ($tdev <= 10) {
                                            $badge = ['bg-sky-50 text-sky-700 border-sky-200/60', 'bg-sky-500', 'Dalam Toleransi'];
                                        } else {
                                            $badge = ['bg-amber-50 text-amber-700 border-amber-200/60', 'bg-amber-500', 'Perlu Kalibrasi Ulang'];
                                        }
                                    @endphp
                                    <tr class="hover:bg-teal-50/30 transition">
                                        <td class="p-4 font-bold text-[#0284C7] text-xs">
                                            <span class="inline-flex items-center gap-2">
                                                <span class="w-5 h-5 rounded-md {{ $themes[$index % 4]['bg'] }} text-white text-[10px] flex items-center justify-center">{{ $index + 1 }}</span>
                                                {{ $stage['tahap'] ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="p-4 text-gray-800 font-semibold text-xs">{{ $param['nama'] ?? '-' }}</td>
                                        <td class="p-4 text-gray-500 text-xs" style="font-family: 'JetBrains Mono', monospace;">{{ $param['awal'] ?? '-' }} {{ $param['satuan'] ?? '' }}</td>
                                        <td class="p-4 font-bold text-[#10B981] text-xs" style="font-family: 'JetBrains Mono', monospace;">{{ $param['akhir'] ?? '-' }} {{ $param['satuan'] ?? '' }}</td>
                                        <td class="p-4 text-gray-800 font-medium text-xs" style="font-family: 'JetBrains Mono', monospace;">{{ $param['lab'] ?? '-' }} {{ $param['satuan'] ?? '' }}</td>
                                        <td class="p-4 text-xs font-semibold text-gray-600" style="font-family: 'JetBrains Mono', monospace;">{{ $tdev !== null ? number_format($tdev, 1) . '%' : '-' }}</td>
                                        <td class="p-4">
                                            <span class="{{ $badge[0] }} border px-3 py-1 rounded-full text-xs font-bold inline-flex items-center gap-1.5 shadow-2xs whitespace-nowrap">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $badge[1] }}"></span>
                                                {{ $badge[2] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>
</x-app-layout>