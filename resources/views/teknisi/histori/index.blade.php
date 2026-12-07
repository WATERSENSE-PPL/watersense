<x-app-layout>
    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-slate-900">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
            <div>
                <p class="font-mono text-xs uppercase tracking-[0.18em] text-slate-500">Teknisi Operasional</p>
                <h1 class="mt-1 text-2xl sm:text-3xl font-bold text-slate-950">Histori Data Sensor</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau tren sensor per bak dan tahap pengolahan.</p>
            </div>
            <p class="inline-flex self-start sm:self-auto items-center rounded-full bg-teal-50 px-3 py-1.5 text-sm font-semibold text-teal-900 ring-1 ring-teal-200">
                {{ $range[0]->format('d/m/Y') }} - {{ $range[1]->format('d/m/Y') }}
            </p>
        </div>

        <form method="GET" x-data="{ period: '{{ $filters['period'] }}' }}" class="rounded-3xl border border-slate-200 bg-slate-50 p-4 sm:p-5 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-3 items-end">
                <label class="space-y-1 text-sm font-semibold text-slate-700">
                    <span>Periode</span>
                    <select name="period" x-model="period" class="w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 focus:border-teal-600 focus:ring-teal-600">
                        <option value="today">Hari ini</option>
                        <option value="week">7 hari terakhir</option>
                        <option value="month">30 hari terakhir</option>
                        <option value="custom">Rentang kustom</option>
                    </select>
                </label>
                <label class="space-y-1 text-sm font-semibold text-slate-700">
                    <span>Perusahaan</span>
                    <select id="history-business" name="business_id" data-dependent-select="history-tank" class="w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 focus:border-teal-600 focus:ring-teal-600">
                        <option value="">Semua perusahaan</option>
                        @foreach($businesses as $business)
                            <option value="{{ $business->id }}" @selected((string) $filters['businessId'] === (string) $business->id)>{{ $business->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1 text-sm font-semibold text-slate-700">
                    <span>Bak</span>
                    <select id="history-tank" name="tank_id"
                        data-dependent-placeholder="Pilih perusahaan terlebih dahulu"
                        data-dependent-empty="Semua bak"
                        data-dependent-none="Belum ada bak untuk perusahaan ini"
                        class="w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 focus:border-teal-600 focus:ring-teal-600">
                        <option value="">{{ $filters['businessId'] ? 'Semua bak' : 'Pilih perusahaan terlebih dahulu' }}</option>
                        @foreach($baks as $bak)
                            <option value="{{ $bak->id }}" data-depends-on="{{ $bak->business_id }}" @selected((string) $filters['tankId'] === (string) $bak->id)>
                                {{ $bak->code }} - {{ $bak->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1 text-sm font-semibold text-slate-700">
                    <span>Tahap pengolahan</span>
                    <select name="stage" class="w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 focus:border-teal-600 focus:ring-teal-600">
                        <option value="">Semua tahap</option>
                        @foreach($stages as $key => $label)
                            <option value="{{ $key }}" @selected($filters['stage'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1 text-sm font-semibold text-slate-700">
                    <span>Parameter grafik</span>
                    <select name="parameter" class="w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 focus:border-teal-600 focus:ring-teal-600">
                        @foreach($parameters as $key => $label)
                            <option value="{{ $key }}" @selected($filters['parameter'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex gap-2">
                    <button class="flex-1 rounded-xl bg-teal-700 px-4 py-2.5 font-mono text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">Terapkan</button>
                    <a href="{{ route('teknisi.histori.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 font-mono text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Reset</a>
                </div>
            </div>
            <div x-show="period === 'custom'" x-cloak class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="space-y-1 text-sm font-semibold text-slate-700">
                    <span>Tanggal mulai</span>
                    <input type="date" name="start_at" value="{{ $filters['start_at'] }}" class="w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 focus:border-teal-600 focus:ring-teal-600">
                </label>
                <label class="space-y-1 text-sm font-semibold text-slate-700">
                    <span>Tanggal selesai</span>
                    <input type="date" name="end_at" value="{{ $filters['end_at'] }}" class="w-full rounded-xl border-slate-300 bg-white text-sm text-slate-900 focus:border-teal-600 focus:ring-teal-600">
                </label>
            </div>
        </form>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-medium text-red-900">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-3xl border border-slate-200 border-l-4 border-l-sky-600 bg-white p-5 shadow-sm">
                <p class="font-mono text-xs uppercase tracking-wide text-slate-600">Total pembacaan</p>
                <p class="mt-2 text-3xl font-bold text-slate-950">{{ number_format($summary['total']) }}</p>
            </div>
            <div class="rounded-3xl border border-slate-200 border-l-4 border-l-teal-600 bg-white p-5 shadow-sm">
                <p class="font-mono text-xs uppercase tracking-wide text-slate-600">Penurunan turbidity</p>
                <p class="mt-2 text-3xl font-bold text-teal-700">{{ $summary['turbidity_reduction'] !== null ? $summary['turbidity_reduction'].'%' : '-' }}</p>
            </div>
            <div class="rounded-3xl border border-slate-200 border-l-4 border-l-emerald-600 bg-white p-5 shadow-sm">
                <p class="font-mono text-xs uppercase tracking-wide text-slate-600">Penurunan TDS</p>
                <p class="mt-2 text-3xl font-bold text-sky-700">{{ $summary['tds_reduction'] !== null ? $summary['tds_reduction'].'%' : '-' }}</p>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-bold text-slate-950">Tren {{ $parameters[$filters['parameter']] }}</h2>
                    <p class="text-sm text-slate-600">Rata-rata {{ $trend['interval_label'] }} berdasarkan jarak waktu pembacaan.</p>
                </div>
                <span class="font-mono text-xs text-slate-500">{{ count($trend['labels']) }} titik waktu</span>
            </div>
            @if(count($trend['labels']))
                <div class="h-72 rounded-2xl bg-slate-50 p-3 sm:p-4"><canvas id="trendChart" aria-label="Grafik tren sensor" role="img"></canvas></div>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center">
                    <p class="font-semibold text-slate-800">Belum ada data untuk digrafikkan</p>
                    <p class="mt-1 text-sm text-slate-600">Coba pilih rentang waktu yang lebih panjang atau parameter lain.</p>
                </div>
            @endif
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-bold text-slate-950">Rincian pembacaan</h2>
                    <p class="text-sm text-slate-600">Urut terbaru terlebih dahulu.</p>
                </div>
                <span class="text-xs font-medium text-slate-500">{{ $readings->total() }} data ditemukan</span>
            </div>
            <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-slate-100 text-left">
                        @foreach(['Waktu','Perangkat','Bak','pH','Turbidity (NTU)','TDS (mg/L)','Suhu (°C)','EC'] as $heading)
                            <th class="whitespace-nowrap px-4 py-3 font-mono text-[11px] font-semibold uppercase tracking-wide text-slate-700">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                @forelse($readings as $row)
                    <tr class="border-t border-slate-200 text-slate-800 odd:bg-white even:bg-slate-50 hover:bg-teal-50">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ $row->recorded_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $row->device?->device_code ?? 'Perangkat tidak tersedia' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if($row->device?->tank)
                                <span class="font-semibold">{{ $row->device->tank->name }}</span>
                                <span class="block font-mono text-xs text-slate-500">{{ $row->device->tank->code }} · {{ $row->device->tank->type_label }}</span>
                            @else
                                <span class="text-slate-500">Belum dipasang ke bak</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-mono tabular-nums">{{ $row->ph ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-mono tabular-nums">{{ $row->turbidity ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-mono tabular-nums">{{ $row->tds ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-mono tabular-nums">{{ $row->temperature ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-mono tabular-nums">{{ $row->ec ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-6 text-center text-slate-500">Data tidak ditemukan.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>
        {{ $readings->links() }}
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const trend = @json($trend);
        const el = document.getElementById('trendChart');
        if (el) {
            new Chart(el, {
                type: 'line',
                data: {
                    labels: trend.labels,
                    datasets: [
                        ...trend.series.map((series) => ({
                            label: series.label,
                            data: series.data,
                            borderColor: series.color,
                            backgroundColor: series.color,
                            borderWidth: 2,
                            pointRadius: 3,
                            pointHoverRadius: 5,
                            tension: .25,
                            spanGaps: false,
                        })),
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#334155', usePointStyle: true } },
                        tooltip: { backgroundColor: '#0F172A', titleColor: '#FFFFFF', bodyColor: '#FFFFFF' },
                    },
                    scales: {
                        x: { ticks: { color: '#475569', maxRotation: 45, minRotation: 0 }, grid: { color: '#E2E8F0' } },
                        y: { beginAtZero: false, ticks: { color: '#475569' }, grid: { color: '#E2E8F0' } },
                    },
                },
            });
        }
    </script>
</x-app-layout>
