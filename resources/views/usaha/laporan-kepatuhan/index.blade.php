@php
    $angka = fn ($n) => number_format((float) $n, 2, ',', '.');
    $tahap = [
        'pembentukan' => 'Pembentukan koagulan',
        'destabilisasi' => 'Destabilisasi kontaminan',
        'agregasi' => 'Agregasi dan pembentukan flok',
        'pemisahan' => 'Pemisahan',
    ];
@endphp

<x-app-layout>
    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-slate-900">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-primary-700">Pelaku Usaha Kuliner</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Laporan Kepatuhan Baku Mutu</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                Hasil uji laboratorium air limbah olahan usaha Anda dibandingkan dengan baku mutu lingkungan,
                supaya kinerja pengolahan limbah terlihat jelas.
            </p>
        </div>

        @if ($businesses->isEmpty())
            <div class="rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <p class="font-semibold text-slate-900">Belum ada usaha terdaftar</p>
                <p class="mt-1 text-sm text-slate-600">Hubungi teknisi atau pengawas kawasan untuk mendaftarkan usaha Anda.</p>
            </div>
        @else
            {{-- Filter: GET biasa agar tetap berfungsi tanpa JavaScript --}}
            <form method="GET" action="{{ route('usaha.laporan-kepatuhan.index') }}"
                  class="flex flex-wrap items-end gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                @if ($businesses->count() > 1)
                    <div>
                        <label for="usaha" class="block font-mono text-xs font-semibold text-slate-600">Usaha</label>
                        <select id="usaha" name="usaha" class="mt-1 rounded-xl border-slate-300 text-sm focus:border-primary-700 focus:ring-primary-700">
                            @foreach ($businesses as $business)
                                <option value="{{ $business->id }}" @selected($selected?->id === $business->id)>{{ $business->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <p class="font-mono text-xs font-semibold text-slate-600">Usaha</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $selected->name }}</p>
                    </div>
                @endif
                <div>
                    <label for="periode" class="block font-mono text-xs font-semibold text-slate-600">Periode</label>
                    <select id="periode" name="periode" class="mt-1 rounded-xl border-slate-300 text-sm focus:border-primary-700 focus:ring-primary-700">
                        @foreach ($periods as $period)
                            <option value="{{ $period }}" @selected($days === $period)>{{ $period }} hari terakhir</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="min-h-11 rounded-xl bg-primary-700 px-5 font-mono text-xs font-semibold text-white transition hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                    Tampilkan
                </button>
            </form>

            @if ($errors->any())
                <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            @if ($report['total'] === 0)
                <div class="rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                    <p class="font-semibold text-slate-900">Belum ada hasil uji lab untuk {{ $selected->name }}</p>
                    <p class="mt-1 text-sm text-slate-600">
                        Tidak ada hasil uji air olahan dalam {{ $days }} hari terakhir. Teknisi akan menginput hasil lab,
                        atau coba perluas periode.
                    </p>
                </div>
            @else
                @php
                    $patuh = $report['status'] === 'patuh';
                    $latest = $report['latest'];
                @endphp

                {{-- Ringkasan --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-3xl border-2 p-5 shadow-sm {{ $patuh ? 'border-tertiary bg-tertiary-100' : 'border-red-300 bg-red-50' }}">
                        <p class="font-mono text-xs font-semibold uppercase tracking-wide {{ $patuh ? 'text-tertiary-800' : 'text-red-700' }}">Status terkini</p>
                        <p class="mt-2 flex items-center gap-2 text-xl font-bold {{ $patuh ? 'text-tertiary-800' : 'text-red-700' }}">
                            <svg class="h-6 w-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @if ($patuh)
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" /><path d="M22 4 12 14.01l-3-3" />
                                @else
                                    <circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" />
                                @endif
                            </svg>
                            {{ $patuh ? 'Memenuhi baku mutu' : 'Tidak memenuhi baku mutu' }}
                        </p>
                        <p class="mt-2 text-sm text-slate-700">Berdasarkan sampel {{ $latest['sample']->sampled_at->translatedFormat('d F Y') }}.</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-500">Tingkat kepatuhan</p>
                        <p class="mt-2 text-3xl font-bold text-slate-950">{{ $report['percentage'] }}%</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $report['compliant'] }} dari {{ $report['total'] }} sampel memenuhi baku mutu ({{ $days }} hari terakhir).</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-500">Sampel terakhir</p>
                        <p class="mt-2 text-xl font-bold text-slate-950">{{ $latest['sample']->sampled_at->translatedFormat('d F Y') }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $latest['sample']->lab_name ?: 'Laboratorium tidak dicatat' }}</p>
                    </div>
                </div>

                {{-- Parameter sampel terakhir --}}
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="judul-parameter">
                    <h2 id="judul-parameter" class="font-bold text-slate-900">Hasil uji terakhir vs baku mutu</h2>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 font-mono text-xs uppercase tracking-wide text-slate-500">
                                    <th scope="col" class="py-2 pr-4">Parameter</th>
                                    <th scope="col" class="py-2 pr-4">Hasil uji</th>
                                    <th scope="col" class="py-2 pr-4">Baku mutu</th>
                                    <th scope="col" class="py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($latest['evaluation']['parameters'] as $p)
                                    <tr>
                                        <th scope="row" class="py-3 pr-4 font-semibold text-slate-900">{{ $p['label'] }}</th>
                                        <td class="py-3 pr-4 font-mono">{{ $p['value'] === null ? '–' : trim($angka($p['value']).' '.$p['unit']) }}</td>
                                        <td class="py-3 pr-4 font-mono text-slate-600">{{ $p['limit_text'] }}</td>
                                        <td class="py-3">
                                            @if ($p['status'] === 'memenuhi')
                                                <span class="inline-flex items-center gap-1 rounded-full bg-tertiary-100 px-3 py-1 font-mono text-xs font-semibold text-tertiary-800">Memenuhi</span>
                                            @elseif ($p['status'] === 'melebihi')
                                                <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-3 py-1 font-mono text-xs font-semibold text-red-700">
                                                    Melebihi {{ $angka($p['excess']) }} {{ $p['unit'] }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-neutral-100 px-3 py-1 font-mono text-xs font-semibold text-neutral-700">Tidak diuji</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- Efisiensi pengolahan --}}
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="judul-efisiensi">
                    <h2 id="judul-efisiensi" class="font-bold text-slate-900">Efisiensi pengolahan</h2>
                    @if ($report['efficiency'])
                        <p class="mt-1 text-sm text-slate-600">Penurunan kadar dari air limbah mentah ke air olahan (sampel tahap dan tanggal yang sama).</p>
                        <dl class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
                            @foreach ($report['efficiency'] as $e)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <dt class="font-mono text-xs font-semibold text-slate-500">{{ $e['label'] }}</dt>
                                    <dd class="mt-1 text-2xl font-bold text-slate-950">{{ number_format($e['percent'], 1, ',', '.') }}%</dd>
                                    <dd class="text-xs text-slate-600">{{ $angka($e['raw']) }} → {{ $angka($e['treated']) }} mg/L</dd>
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p class="mt-1 text-sm text-slate-600">
                            Efisiensi belum dapat dihitung: belum ada sampel mentah dengan tahap dan tanggal yang sama dengan sampel olahan terakhir.
                        </p>
                    @endif
                </section>

                {{-- Riwayat --}}
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="judul-riwayat">
                    <h2 id="judul-riwayat" class="font-bold text-slate-900">Riwayat sampel ({{ $days }} hari terakhir)</h2>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 font-mono text-xs uppercase tracking-wide text-slate-500">
                                    <th scope="col" class="py-2 pr-4">Tanggal</th>
                                    <th scope="col" class="py-2 pr-4">Tahap</th>
                                    <th scope="col" class="py-2 pr-4">Hasil</th>
                                    <th scope="col" class="py-2">Parameter melebihi batas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($report['rows'] as $row)
                                    <tr>
                                        <td class="py-3 pr-4 font-mono">{{ $row['sample']->sampled_at->format('d/m/Y') }}</td>
                                        <td class="py-3 pr-4 text-slate-600">{{ $tahap[$row['sample']->process_stage] ?? '–' }}</td>
                                        <td class="py-3 pr-4">
                                            @if ($row['evaluation']['compliant'])
                                                <span class="rounded-full bg-tertiary-100 px-3 py-1 font-mono text-xs font-semibold text-tertiary-800">Memenuhi</span>
                                            @else
                                                <span class="rounded-full bg-red-100 px-3 py-1 font-mono text-xs font-semibold text-red-700">Tidak memenuhi</span>
                                            @endif
                                        </td>
                                        <td class="py-3 text-slate-700">
                                            {{ collect($row['evaluation']['violations'])->pluck('label')->implode(', ') ?: '–' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <p class="text-xs leading-5 text-slate-500">
                Baku mutu mengacu pada nilai acuan sistem WaterSense dan bukan keputusan hukum resmi.
                Hubungi pengawas kawasan atau teknisi untuk penjelasan lebih lanjut.
            </p>
        @endif
    </div>
</x-app-layout>
