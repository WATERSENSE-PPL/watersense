@php
    $unreadCount = auth()->user()->unreadNotifications()->count();
    $recentNotifications = auth()->user()->notifications()->latest()->limit(4)->get();
@endphp

<x-app-layout>
    <div
        x-data="{
            search: '',
            openStages: [],
            stageSlugs: ['pembentukan', 'destabilisasi', 'agregasi', 'pemisahan'],
            toggleStage(slug) {
                this.openStages = this.openStages.includes(slug)
                    ? this.openStages.filter((stage) => stage !== slug)
                    : [...this.openStages, slug];
            },
            toggleStageAndNavigate(slug) {
                this.search = '';
                this.toggleStage(slug);
                this.$nextTick(() => {
                    const detail = document.getElementById('detail-' + slug);
                    if (detail) {
                        detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            },
            hasSearchResults() {
                const query = this.search.toLowerCase();
                return Array.from(document.querySelectorAll('[data-stage-search]'))
                    .some((stage) => stage.dataset.stageSearch.includes(query));
            },
            toggleAllStages() {
                this.openStages = this.openStages.length === this.stageSlugs.length
                    ? []
                    : [...this.stageSlugs];
            },
        }"
        class="min-h-screen bg-slate-50 py-8"
    >
        @php
            $parameters = [
                ['key' => 'ph', 'label' => 'pH', 'unit' => ''],
                ['key' => 'bod', 'label' => 'BOD', 'unit' => 'mg/L'],
                ['key' => 'cod', 'label' => 'COD', 'unit' => 'mg/L'],
                ['key' => 'tss', 'label' => 'TSS', 'unit' => 'mg/L'],
                ['key' => 'oil_grease', 'label' => 'Minyak dan lemak', 'unit' => 'mg/L'],
            ];
        @endphp

        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-6 border-b border-slate-200 pb-7 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="font-mono text-xs font-semibold uppercase tracking-wide text-primary-700">WATERSENSE / PEMANTAUAN</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-neutral-900 sm:text-4xl">Kualitas air limbah</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                        Ringkasan perangkat, pembacaan sensor, dan hasil laboratorium untuk usaha Anda.
                    </p>
                    @if ($businesses->isNotEmpty())
                        <p class="mt-3 text-sm font-semibold text-slate-700">
                            {{ $businesses->pluck('name')->join(', ') }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="#sensor" class="inline-flex min-h-11 items-center rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        Lihat data sensor
                    </a>
                    <a href="#hasil-lab" class="inline-flex min-h-11 items-center rounded-lg bg-secondary-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-secondary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary-700">
                        Lihat hasil lab
                    </a>
                    <a href="{{ route('usaha.jadwal-pembersihan.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-primary-700 px-4 py-2 text-sm font-semibold text-primary-700 transition hover:bg-primary-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        Jadwal pembersihan bak
                    </a>
                    <a href="{{ route('usaha.jadwal-data-lab.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-primary-700 px-4 py-2 text-sm font-semibold text-primary-700 transition hover:bg-primary-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        Jadwal data lab
                    </a>
                    <a href="{{ route('usaha.perbaikan.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-primary-700 px-4 py-2 text-sm font-semibold text-primary-700 transition hover:bg-primary-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        Persetujuan perbaikan
                    </a>
                </div>
            </header>

            <section aria-labelledby="notifications-title" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 id="notifications-title" class="font-semibold text-neutral-900">Pemberitahuan terbaru</h2>
                        <p class="mt-1 text-sm text-slate-600">Notifikasi belum dibaca: {{ $unreadCount }}</p>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-primary-700 hover:text-primary-800">Lihat semua</a>
                </div>

                @if ($recentNotifications->isEmpty())
                    <p class="px-5 py-6 text-sm text-slate-600">Belum ada pemberitahuan. Notifikasi akan muncul jika sistem mendeteksi pembacaan sensor di luar batas normal.</p>
                @else
                    <ul class="divide-y divide-slate-200">
                        @foreach ($recentNotifications as $notification)
                            @php
                                $severity = $notification->data['severity'] ?? 'warning';
                                $parameter = strtoupper($notification->data['parameter'] ?? 'parameter');
                            @endphp
                            <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between {{ $notification->read_at ? '' : 'bg-primary-50/40' }}">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold text-neutral-900">{{ $severity === 'critical' ? 'Anomali kritis' : 'Peringatan anomali' }} — {{ $parameter }}: {{ $notification->data['value'] ?? '—' }}</p>
                                        <x-severity-badge :severity="$severity" class="!px-2.5 !py-0.5 !text-xs" />
                                    </div>
                                    <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? 'Sistem mendeteksi pembacaan di luar batas normal.' }}</p>
                                </div>
                                <time class="whitespace-nowrap text-xs text-slate-500">{{ $notification->created_at->format('d M Y, H:i') }}</time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="ringkasan-title">
                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="ringkasan-title" class="text-lg font-bold text-neutral-900">Ringkasan keseluruhan</h2>
                        <p class="mt-1 text-sm text-slate-600">Angka berikut berasal dari data usaha dan perangkat yang tercatat.</p>
                    </div>
                    <p class="font-mono text-xs text-slate-500">
                        Pembacaan terakhir:
                        {{ $summary['latest_sensor_at']?->format('d M Y, H:i') ?? 'Belum ada data sensor' }}
                    </p>
                </div>

                <dl class="grid overflow-hidden rounded-xl border border-slate-200 bg-white sm:grid-cols-2">
                    <div class="border-b border-slate-200 p-5 sm:border-b-0 sm:border-r">
                        <dt class="text-sm font-medium text-slate-600">Perangkat online</dt>
                        <dd class="mt-2 font-mono text-3xl font-semibold text-neutral-900">
                            {{ $summary['online_device_count'] }}<span class="text-lg text-slate-500"> / {{ $summary['device_count'] }}</span>
                        </dd>
                    </div>
                    <div class="border-b border-slate-200 p-5 sm:border-b-0 sm:border-r">
                        <dt class="text-sm font-medium text-slate-600">Sampel laboratorium</dt>
                        <dd class="mt-2 font-mono text-3xl font-semibold text-neutral-900">{{ $summary['lab_sample_count'] }}</dd>
                        <p class="mt-1 text-xs text-slate-500">
                            Terakhir:
                            {{ $summary['latest_lab_at']?->format('d M Y') ?? 'Belum ada sampel' }}
                        </p>
                    </div>
                </dl>
            </section>

            <section id="tahapan" aria-labelledby="tahapan-title" class="scroll-mt-24">
                <div class="flex flex-col gap-4 border-b border-slate-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="tahapan-title" class="text-lg font-bold text-neutral-900">Tahapan pengolahan</h2>
                        <p class="mt-1 text-sm text-slate-600">Bandingkan hasil lab awal dan akhir untuk usaha yang sama. Perangkat input dan output dapat berbeda.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="toggleAllStages()" x-text="openStages.length === stageSlugs.length ? 'Tutup semua tahap' : 'Buka semua tahap'"
                            class="inline-flex min-h-10 items-center rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-neutral-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900">
                            Buka semua tahap
                        </button>
                        <button type="button" @click="search = ''; openStages = []"
                            class="inline-flex min-h-10 items-center rounded-lg border border-primary-700 bg-white px-4 py-2 text-sm font-semibold text-primary-800 transition hover:bg-primary-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                            Atur ulang
                        </button>
                    </div>
                </div>

                <ol class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($stages as $index => $stage)
                        <li>
                            <button
                                type="button"
                                @click="toggleStageAndNavigate('{{ $stage['slug'] }}')"
                                :aria-expanded="openStages.includes('{{ $stage['slug'] }}')"
                                aria-controls="detail-{{ $stage['slug'] }}"
                                class="group flex h-full w-full flex-col rounded-xl border border-slate-200 bg-white p-4 text-left transition hover:border-primary-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700"
                            >
                                <span class="flex items-center justify-between gap-3">
                                    <span class="flex items-center gap-3">
                                        <span aria-hidden="true" class="flex flex-col gap-1">
                                            <span class="h-1 w-8 rounded-sm bg-primary-700"></span>
                                            <span class="h-1 w-6 rounded-sm bg-primary-600"></span>
                                            <span class="h-1 w-4 rounded-sm bg-primary-500"></span>
                                        </span>
                                        <span class="font-mono text-sm font-semibold text-neutral-800">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    </span>
                                    <span class="text-xs font-medium text-slate-500">{{ $stage['samples']->count() }} usaha memiliki sampel</span>
                                </span>
                                <span class="mt-4 font-semibold text-neutral-900">{{ $stage['nama'] }}</span>
                                <span class="mt-1 text-sm leading-5 text-slate-600">{{ $stage['deskripsi'] }}</span>
                                <span class="mt-4 border-t border-slate-100 pt-3 text-xs font-semibold text-primary-800">
                                    <span x-show="!openStages.includes('{{ $stage['slug'] }}')">Lihat rincian</span>
                                    <span x-cloak x-show="openStages.includes('{{ $stage['slug'] }}')">Tutup rincian</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section id="sensor" aria-labelledby="sensor-title" class="scroll-mt-24">
                <div class="flex flex-col gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="sensor-title" class="text-lg font-bold text-neutral-900">Pembacaan sensor</h2>
                        <p class="mt-1 text-sm text-slate-600">Hijau = aman · amber = waspada · merah = kritis. Status koneksi perangkat ditampilkan terpisah.</p>
                    </div>
                    <a href="#dashboard-search" class="inline-flex min-h-10 items-center gap-2 self-start rounded-lg px-3 text-sm font-semibold text-primary-800 underline decoration-primary-300 underline-offset-4 hover:text-primary-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 sm:self-auto">
                        Cari tahapan
                    </a>
                </div>

                @forelse ($devices as $device)
                    @php
                        $reading = $latestSensorData->get($device->id);
                        $quality = $qualityAssessments->get($device->id);
                    @endphp
                    <article class="border-b border-slate-200 py-5 last:border-b-0">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="font-semibold text-neutral-900">{{ $device->device_code }}</h3>
                                <p class="mt-1 text-xs text-slate-600">
                                    Pembacaan:
                                    {{ $reading?->recorded_at?->format('d M Y, H:i') ?? 'Belum ada data sensor' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-status-mutu :status="$quality?->status" :stale="$quality?->stale ?? false" />
                                <x-status-perangkat :status="$device->connection_status" />
                            </div>
                        </div>

                        @if ($reading)
                            <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-4">
                                @foreach ([
                                    ['label' => 'pH', 'value' => $reading->ph, 'unit' => ''],
                                    ['label' => 'Kekeruhan', 'value' => $reading->turbidity, 'unit' => 'NTU'],
                                    ['label' => 'TDS', 'value' => $reading->tds, 'unit' => 'mg/L'],
                                    ['label' => 'Suhu', 'value' => $reading->temperature, 'unit' => '°C'],
                                ] as $metric)
                                    <div>
                                        <dt class="text-xs font-medium text-slate-600">{{ $metric['label'] }}</dt>
                                        <dd class="mt-1 font-mono text-sm font-semibold text-neutral-900">
                                            {{ $metric['value'] !== null ? $metric['value'] . ' ' . $metric['unit'] : 'Belum dicatat' }}
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p class="mt-4 text-sm text-slate-600">Perangkat belum mengirim pembacaan. Periksa koneksi perangkat untuk menerima data.</p>
                        @endif
                    </article>
                @empty
                    <p class="mt-5 rounded-lg border border-slate-200 bg-white p-5 text-sm leading-6 text-slate-600">
                        Belum ada perangkat pada usaha yang terhubung ke akun ini. Hubungi teknisi agar perangkat dapat didaftarkan.
                    </p>
                @endforelse
            </section>

            <section id="hasil-lab" aria-labelledby="hasil-lab-title" class="scroll-mt-24">
                <div class="flex flex-col gap-4 border-b border-slate-200 pb-4 md:flex-row md:items-end md:justify-between">
                    <div>
                        <h2 id="hasil-lab-title" class="text-lg font-bold text-neutral-900">Rincian hasil laboratorium</h2>
                        <p class="mt-1 text-sm text-slate-600">Catatan terbaru dipisahkan menurut tahap dan jenis sampel.</p>
                    </div>
                    <label class="relative block w-full md:max-w-xs">
                        <span class="sr-only">Search tahapan atau parameter</span>
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m16 16 4 4"></path>
                        </svg>
                        <input id="dashboard-search" type="search" x-model="search" placeholder="Search"
                            class="min-h-11 w-full rounded-lg border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-neutral-900 placeholder:text-slate-500 focus:border-primary-700 focus:ring-primary-700">
                    </label>
                </div>

                <div class="divide-y divide-slate-200">
                    @foreach ($stages as $index => $stage)
                        <section
                            data-stage-search="{{ strtolower($stage['nama'] . ' ' . $stage['deskripsi'] . ' pH BOD COD TSS minyak lemak') }}"
                            x-show="$el.dataset.stageSearch.includes(search.toLowerCase())"
                            class="py-2"
                        >
                            <button
                                type="button"
                                @click="toggleStage('{{ $stage['slug'] }}')"
                                :aria-expanded="openStages.includes('{{ $stage['slug'] }}')"
                                aria-controls="detail-{{ $stage['slug'] }}"
                                class="flex min-h-14 w-full items-center justify-between gap-4 py-3 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700"
                            >
                                <span class="flex items-center gap-3">
                                    <span class="font-mono text-xs font-semibold text-primary-800">0{{ $index + 1 }}</span>
                                    <span>
                                        <span class="block font-semibold text-neutral-900">{{ $stage['nama'] }}</span>
                                        <span class="mt-1 block text-xs text-slate-600">{{ $stage['samples']->count() }} usaha dengan catatan sampel</span>
                                    </span>
                                </span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5 shrink-0 text-slate-600 transition-transform" :class="openStages.includes('{{ $stage['slug'] }}') && 'rotate-180'">
                                    <path d="m4 7 6 6 6-6"></path>
                                </svg>
                            </button>

                            <div id="detail-{{ $stage['slug'] }}" x-cloak x-show="openStages.includes('{{ $stage['slug'] }}')" class="pb-5 pl-0 sm:pl-10">
                                @forelse ($stage['samples'] as $sample)
                                    <article class="mb-4 rounded-lg border border-slate-200 bg-white p-4 last:mb-0">
                                        <h4 class="font-semibold text-neutral-900">{{ $sample['business'] ?? 'Usaha' }}</h4>

                                        <div class="mt-4 grid gap-4 lg:grid-cols-2">
                                            @foreach ([
                                                ['key' => 'raw', 'title' => 'Sampel air limbah'],
                                                ['key' => 'treated', 'title' => 'Sampel air olahan'],
                                            ] as $sampleType)
                                                @php
                                                    $sampleRecord = $sample[$sampleType['key']];
                                                @endphp
                                                <div>
                                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                                        <h5 class="text-sm font-semibold text-slate-800">{{ $sampleType['title'] }}</h5>
                                                        <span class="font-mono text-xs text-slate-500">
                                                            {{ $sampleRecord?->sampled_at?->format('d M Y') ?? 'Belum dicatat' }}
                                                        </span>
                                                    </div>
                                                    @if ($sampleRecord)
                                                        <p class="mt-1 text-xs text-slate-600">
                                                            Perangkat:
                                                            {{ $sampleRecord->device?->device_code ?? 'Tidak dikaitkan ke perangkat' }}
                                                        </p>
                                                        <dl class="mt-3 grid grid-cols-2 gap-3">
                                                            @foreach ($parameters as $parameter)
                                                                <div class="border-t border-slate-100 pt-2">
                                                                    <dt class="text-xs text-slate-600">{{ $parameter['label'] }}</dt>
                                                                    <dd class="mt-1 font-mono text-sm font-semibold text-neutral-900">
                                                                        {{ $sampleRecord->{$parameter['key']} !== null ? $sampleRecord->{$parameter['key']} . ' ' . $parameter['unit'] : 'Belum dicatat' }}
                                                                    </dd>
                                                                </div>
                                                            @endforeach
                                                        </dl>
                                                    @else
                                                        @if ($sampleType['key'] === 'treated' && $sample['raw'] && ! $sample['treated'])
                                                            <p class="mt-3 text-sm text-slate-600">Sampel air limbah sudah dicatat. Belum ada catatan sampel air olahan untuk tahap ini.</p>
                                                        @endif
                                                    @endif

                                                    @php
                                                        $sensorReading = $sample[$sampleType['key'] . '_sensor'];
                                                    @endphp
                                                    <div class="mt-4 rounded-md bg-slate-50 p-3">
                                                        <h6 class="text-xs font-semibold text-slate-800">Perbandingan pH laboratorium dan sensor</h6>
                                                        @if ($sampleRecord && $sensorReading && $sampleRecord->ph !== null && $sensorReading->ph !== null)
                                                            @php
                                                                $sensorLabDifference = (float) $sensorReading->ph - (float) $sampleRecord->ph;
                                                            @endphp
                                                            <p class="mt-1 text-xs leading-5 text-slate-700">
                                                                Lab {{ $sampleRecord->ph }} — sensor {{ $sensorReading->ph }}
                                                                (selisih sensor − lab:
                                                                {{ $sensorLabDifference >= 0 ? '+' : '' }}{{ number_format($sensorLabDifference, 2, ',', '.') }})
                                                            </p>
                                                            <p class="mt-1 text-xs text-slate-500">
                                                                Perangkat {{ $sampleRecord->device?->device_code }} dan tanggal {{ $sensorReading->recorded_at->format('d M Y') }} cocok dengan sampel lab ini. Sensor tidak mencatat tahap proses.
                                                            </p>
                                                        @else
                                                            <p class="mt-1 text-xs leading-5 text-slate-600">
                                                                Perbandingan pH belum tersedia. Diperlukan hasil lab dan pembacaan sensor untuk perangkat sampel ini pada tanggal yang sama.
                                                            </p>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="mt-5 border-t border-slate-200 pt-4">
                                            <h5 class="text-sm font-semibold text-slate-800">Perbandingan pengukuran awal dan akhir</h5>
                                            @if ($sample['comparison'] !== null)
                                                <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                                                    @foreach ($parameters as $parameter)
                                                        @php
                                                            $difference = $sample['comparison'][$parameter['key']];
                                                        @endphp
                                                        <div class="border-t border-slate-100 pt-2">
                                                            <dt class="text-xs text-slate-600">{{ $parameter['label'] }}</dt>
                                                            <dd class="mt-1 font-mono text-sm font-semibold text-neutral-900">
                                                                {{ $difference !== null ? (($difference >= 0 ? '+' : '') . number_format($difference, 2, ',', '.') . ' ' . $parameter['unit']) : 'Data belum lengkap' }}
                                                            </dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            @endif
                                        </div>
                                    </article>
                                @empty
                                    <p class="rounded-lg bg-slate-100 p-4 text-sm leading-6 text-slate-700">
                                        Belum ada hasil laboratorium pada tahap ini. Minta teknisi mencatat sampel untuk menampilkan rincian.
                                    </p>
                                @endforelse
                            </div>
                        </section>
                    @endforeach
                </div>
                <p x-cloak x-show="search.trim() !== '' && !hasSearchResults()" role="status" class="mt-4 rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-700">
                    Tidak ada tahap atau parameter yang cocok.
                    <button type="button" @click="search = ''" class="font-semibold text-primary-800 underline underline-offset-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        Hapus pencarian
                    </button>
                </p>
            </section>
        </div>
    </div>
</x-app-layout>
