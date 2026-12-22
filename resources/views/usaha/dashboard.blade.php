@php
    $unreadCount = auth()->user()->unreadNotifications()->count();
    $recentNotifications = auth()->user()->notifications()->latest()->limit(4)->get();
@endphp

<x-app-layout>
    <div
        x-data="{
            openStages: [],
            openSensor: null,
            toggleStage(slug) {
                this.openStages = this.openStages.includes(slug)
                    ? this.openStages.filter((stage) => stage !== slug)
                    : [...this.openStages, slug];
            },
            toggleSensor(id) {
                this.openSensor = this.openSensor === id ? null : id;
            },
        }"
        class="min-h-screen bg-slate-50 py-3"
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

        <div class="mx-auto max-w-7xl space-y-3 px-4 sm:px-6 lg:px-8">
            <header class="relative isolate overflow-hidden rounded-xl border border-primary-100 bg-gradient-to-br from-white via-primary-50/70 to-secondary-50/80 px-4 py-3 shadow-sm">
                <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-12 h-40 w-40 rounded-full bg-secondary-200/40 blur-3xl"></span>
                <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 right-1/3 h-32 w-32 rounded-full bg-primary-200/40 blur-3xl"></span>

                <div class="relative grid gap-3 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:items-center">
                    <div>
                        <p class="inline-flex items-center gap-1.5 rounded-full border border-primary-100 bg-white/80 px-2 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-wide text-primary-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-primary-600" aria-hidden="true"></span>
                            WATERSENSE / PEMANTAUAN
                        </p>
                        <div class="mt-1.5 flex flex-col gap-1.5 lg:flex-row lg:items-end lg:gap-3">
                            <div class="min-w-0">
                                <h1 class="text-xl font-bold tracking-tight text-neutral-900 sm:text-2xl">Kualitas Air Limbah</h1>
                                @if ($businesses->isNotEmpty())
                                    <p class="mt-2 flex w-fit max-w-full flex-wrap items-center gap-1.5 break-words rounded-lg border border-primary-100 bg-white/80 px-2 py-1 text-xs font-semibold text-neutral-800 shadow-sm">
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-primary-700">
                                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                                            <circle cx="12" cy="10" r="2.5" />
                                        </svg>
                                        {{ $businesses->pluck('name')->join(', ') }}
                                    </p>
                                @endif
                            </div>
                            <p class="min-w-0 flex-1 rounded-lg border-l-2 border-primary-500/70 bg-gradient-to-r from-cyan-50/80 to-teal-50/50 px-2 py-1.5 text-xs leading-4 text-slate-600 shadow-sm backdrop-blur-sm">
                                Ringkasan perangkat, pembacaan sensor, dan tahapan pengolahan untuk usaha Anda.
                            </p>
                        </div>
                    </div>

                    <nav aria-label="Navigasi dashboard usaha" class="ml-auto grid w-fit shrink-0 grid-cols-1 gap-1.5 sm:grid-cols-2 lg:justify-self-end lg:self-end">
                        <a href="#sensor" class="group inline-flex w-auto items-center justify-center gap-1.5 rounded-lg border border-primary-200 bg-white/85 px-2.5 py-1 text-center text-[11px] font-semibold leading-4 text-primary-800 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-primary-300 hover:bg-primary-50 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:scale-110">
                                <path d="M12 3c-2 3-6 7-6 11a6 6 0 0 0 12 0c0-4-4-8-6-11Z" />
                                <path d="M9 14a3 3 0 0 0 3 3" />
                            </svg>
                            Lihat data sensor
                        </a>
                        <a href="#tahapan" class="group inline-flex w-auto items-center justify-center gap-1.5 rounded-lg border border-secondary-200 bg-white/85 px-2.5 py-1 text-center text-[11px] font-semibold leading-4 text-secondary-800 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-secondary-300 hover:bg-secondary-50 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary-700">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:translate-x-0.5">
                                <path d="M4 5h16M4 12h16M4 19h16" />
                                <circle cx="8" cy="5" r="1.5" fill="currentColor" />
                                <circle cx="15" cy="12" r="1.5" fill="currentColor" />
                                <circle cx="10" cy="19" r="1.5" fill="currentColor" />
                            </svg>
                            Lihat tahapan pengolahan
                        </a>
                        <a href="{{ route('usaha.jadwal-pembersihan.index') }}" class="group inline-flex w-auto items-center justify-center gap-1.5 rounded-lg border border-primary-200 bg-white/85 px-2.5 py-1 text-center text-[11px] font-semibold leading-4 text-primary-800 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-primary-300 hover:bg-primary-50 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:rotate-[-8deg]">
                                <path d="M14 7 7 14m0 0-3 1 1-3m2 2 4 4 3-3-4-4m3-3 3-3 4 4-3 3" />
                            </svg>
                            Jadwal pembersihan bak
                        </a>
                        <a href="{{ route('usaha.jadwal-data-lab.index') }}" class="group inline-flex w-auto items-center justify-center gap-1.5 rounded-lg border border-secondary-200 bg-white/85 px-2.5 py-1 text-center text-[11px] font-semibold leading-4 text-secondary-800 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-secondary-300 hover:bg-secondary-50 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary-700">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:scale-110">
                                <rect x="3" y="5" width="18" height="16" rx="2" />
                                <path d="M16 3v4M8 3v4M3 10h18" />
                                <path d="m9 15 2 2 4-4" />
                            </svg>
                            Jadwal data lab
                        </a>
                        <a href="{{ route('usaha.perbaikan.index') }}" class="group inline-flex w-auto items-center justify-center gap-1.5 rounded-lg border border-primary-200 bg-white/85 px-2.5 py-1 text-center text-[11px] font-semibold leading-4 text-primary-800 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-primary-300 hover:bg-primary-50 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:scale-110">
                                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />
                            </svg>
                            Persetujuan perbaikan
                        </a>
                    </nav>
                </div>
            </header>

            <section x-data="{ notificationsOpen: false }" aria-labelledby="notifications-title" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center justify-between gap-3 px-4 py-2">
                    <button
                        type="button"
                        @click="notificationsOpen = !notificationsOpen"
                        :aria-expanded="notificationsOpen"
                        aria-controls="recent-notifications"
                        class="flex min-w-0 flex-1 items-center justify-between gap-3 rounded-lg text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700"
                    >
                        <span class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                            <span id="notifications-title" class="font-semibold text-sm text-neutral-900">Pemberitahuan terbaru</span>
                            <span class="rounded-full bg-primary-50 px-2 py-0.5 text-[11px] font-medium text-primary-800">Notifikasi belum dibaca: {{ $unreadCount }}</span>
                        </span>
                        <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 shrink-0 text-primary-700 transition-transform duration-300 ease-in-out" :class="notificationsOpen && 'rotate-180'">
                            <path d="m4 7 6 6 6-6"></path>
                        </svg>
                    </button>
                    <a
                        href="{{ route('notifications.index') }}"
                        @click.stop
                        class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-primary-700 transition hover:bg-primary-50 hover:text-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700"
                    >Lihat semua</a>
                </div>

                <div
                    id="recent-notifications"
                    x-cloak
                    :aria-hidden="!notificationsOpen"
                    :class="notificationsOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                    class="grid grid-rows-[0fr] opacity-0 transition-all duration-300 ease-in-out"
                >
                    <div class="min-h-0 overflow-hidden">
                        @if ($recentNotifications->isEmpty())
                            <p class="border-t border-slate-200 px-5 py-6 text-sm text-slate-600">Belum ada pemberitahuan. Notifikasi akan muncul jika sistem mendeteksi pembacaan sensor di luar batas normal.</p>
                        @else
                            <ul class="divide-y divide-slate-200 border-t border-slate-200">
                                @foreach ($recentNotifications as $notification)
                                    @php
                                        $isLetter = isset($notification->data['letter_id']);
                                        $severity = $notification->data['severity'] ?? 'warning';
                                        $parameter = strtoupper($notification->data['parameter'] ?? 'parameter');
                                    @endphp
                                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-start sm:justify-between {{ $notification->read_at ? '' : 'bg-primary-50/40' }}">
                                        <div>
                                            @if ($isLetter)
                                                <p class="font-semibold text-neutral-900">Surat dari pengawas</p>
                                                <p class="mt-1 text-sm font-semibold text-slate-700">{{ $notification->data['subject'] ?? 'Surat baru' }}</p>
                                                <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? 'Ada surat baru dari pengawas kawasan.' }}</p>
                                                <a href="{{ route('usaha.surat.show', $notification->data['letter_id']) }}" class="mt-2 inline-flex text-sm font-semibold text-primary-700 hover:text-primary-800">Buka surat</a>
                                            @else
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="font-semibold text-neutral-900">{{ $severity === 'critical' ? 'Anomali kritis' : 'Peringatan anomali' }} — {{ $parameter }}: {{ $notification->data['value'] ?? '—' }}</p>
                                                    <x-severity-badge :severity="$severity" class="!px-2.5 !py-0.5 !text-xs" />
                                                </div>
                                                <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? 'Sistem mendeteksi pembacaan sensor di luar batas normal.' }}</p>
                                            @endif
                                        </div>
                                        <time class="whitespace-nowrap text-xs text-slate-500">{{ $notification->created_at->format('d M Y, H:i') }}</time>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </section>

            <div class="grid items-stretch gap-3 lg:grid-cols-12 lg:gap-6">
                <section aria-labelledby="ringkasan-title" class="relative isolate flex min-w-0 flex-col overflow-hidden rounded-2xl border border-primary-100 bg-gradient-to-br from-white via-primary-50/70 to-secondary-50/80 p-4 shadow-sm lg:col-span-5">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-12 h-40 w-40 rounded-full bg-secondary-200/40 blur-3xl"></span>
                    <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 right-1/3 h-32 w-32 rounded-full bg-primary-200/40 blur-3xl"></span>

                    <div class="relative z-10 mb-3 flex min-h-[3.25rem] flex-col justify-between gap-1 border-b border-primary-200/70 pb-2 sm:flex-row sm:items-end">
                        <div class="min-w-0">
                            <h2 id="ringkasan-title" class="text-base font-bold text-neutral-900">Ringkasan keseluruhan</h2>
                            <p class="mt-0.5 text-xs text-slate-600">Data usaha dan perangkat yang tercatat.</p>
                        </div>
                        <p class="font-mono text-[10px] text-slate-500 sm:max-w-[45%] sm:text-right">
                            Pembacaan terakhir:
                            {{ $summary['latest_sensor_at']?->format('d M Y, H:i') ?? 'Belum ada data sensor' }}
                        </p>
                    </div>

                    <dl class="relative z-10 grid flex-1 gap-2 sm:grid-cols-2">
                        <div class="rounded-xl border border-white/80 bg-white/85 p-3 shadow-sm backdrop-blur-sm">
                            <dt class="text-xs font-medium text-slate-600">Perangkat online</dt>
                            <dd class="mt-1.5 font-mono text-2xl font-semibold text-neutral-900">
                                {{ $summary['online_device_count'] }}<span class="text-base text-slate-500"> / {{ $summary['device_count'] }}</span>
                            </dd>
                        </div>
                        <div class="rounded-xl border border-white/80 bg-white/85 p-3 shadow-sm backdrop-blur-sm">
                            <dt class="text-xs font-medium text-slate-600">Sampel laboratorium</dt>
                            <dd class="mt-1.5 font-mono text-2xl font-semibold text-neutral-900">{{ $summary['lab_sample_count'] }}</dd>
                            <p class="mt-0.5 text-[10px] text-slate-500">
                                Terakhir:
                                {{ $summary['latest_lab_at']?->format('d M Y') ?? 'Belum ada sampel' }}
                            </p>
                        </div>
                    </dl>
                </section>

                <section id="sensor" aria-labelledby="sensor-title" class="relative isolate flex min-w-0 scroll-mt-24 flex-col overflow-hidden rounded-2xl border border-primary-100 bg-gradient-to-br from-white via-primary-50/70 to-secondary-50/80 p-4 shadow-sm lg:col-span-7">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-12 h-40 w-40 rounded-full bg-secondary-200/40 blur-3xl"></span>
                    <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 right-1/3 h-32 w-32 rounded-full bg-primary-200/40 blur-3xl"></span>

                    <div class="relative z-10 mb-3 min-h-[3.25rem] border-b border-primary-200/70 pb-2">
                        <div class="min-w-0">
                            <h2 id="sensor-title" class="text-base font-bold text-neutral-900">Pembacaan sensor</h2>
                            <p class="mt-0.5 text-xs text-slate-600">Pilih perangkat untuk melihat pembacaan terbaru dan statusnya.</p>
                        </div>
                    </div>

                    <div class="relative z-10 flex flex-1 flex-col gap-2 {{ $devices->count() > 2 ? 'max-h-44 overflow-y-auto pr-1' : '' }}">
                    @forelse ($devices as $device)
                        @php
                            $reading = $latestSensorData->get($device->id);
                            $quality = $qualityAssessments->get($device->id);
                        @endphp
                        <article class="flex shrink-0 flex-col overflow-hidden rounded-xl border border-white/80 bg-white/85 shadow-sm backdrop-blur-sm transition hover:border-primary-300">
                            <button
                                type="button"
                                @click="toggleSensor({{ $device->id }})"
                                :aria-expanded="openSensor === {{ $device->id }}"
                                aria-controls="sensor-detail-{{ $device->id }}"
                                class="flex w-full flex-1 items-center justify-between gap-2 p-3 text-left focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-700"
                            >
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-neutral-900">{{ $device->device_code }}</span>
                                        <x-status-mutu :status="$quality?->status" :stale="$quality?->stale ?? false" />
                                        <x-status-perangkat :status="$device->connection_status" />
                                    </span>
                                    <span class="mt-1 block text-xs text-slate-600">
                                        Pembacaan terakhir: {{ $reading?->recorded_at?->format('d M Y, H:i') ?? 'Belum ada data sensor' }}
                                    </span>
                                </span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5 shrink-0 text-slate-600 transition-transform" :class="openSensor === {{ $device->id }} && 'rotate-180'">
                                    <path d="m4 7 6 6 6-6"></path>
                                </svg>
                            </button>

                            <div id="sensor-detail-{{ $device->id }}" x-cloak x-show="openSensor === {{ $device->id }}" class="border-t border-slate-200 px-3 py-2">
                                @if ($reading)
                                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 sm:grid-cols-4">
                                        @foreach ([
                                            ['label' => 'pH', 'value' => $reading->ph, 'unit' => ''],
                                            ['label' => 'Kekeruhan', 'value' => $reading->turbidity, 'unit' => 'NTU'],
                                            ['label' => 'TDS', 'value' => $reading->tds, 'unit' => 'mg/L'],
                                            ['label' => 'Suhu', 'value' => $reading->temperature, 'unit' => '°C'],
                                        ] as $metric)
                                            <div>
                                                <dt class="text-xs font-medium text-slate-600">{{ $metric['label'] }}</dt>
                                                <dd class="mt-0.5 font-mono text-xs font-semibold text-neutral-900">
                                                    {{ $metric['value'] !== null ? $metric['value'] . ' ' . $metric['unit'] : 'Belum dicatat' }}
                                                </dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @else
                                    <p class="text-sm text-slate-600">Perangkat belum mengirim pembacaan. Periksa koneksi perangkat untuk menerima data.</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-white/80 bg-white/85 p-3 text-xs leading-5 text-slate-600 shadow-sm backdrop-blur-sm">
                            Belum ada perangkat pada usaha yang terhubung ke akun ini. Hubungi teknisi agar perangkat dapat didaftarkan.
                        </p>
                    @endforelse
                    </div>
                </section>
            </div>

            <section id="tahapan" aria-labelledby="tahapan-title" class="relative isolate scroll-mt-24 overflow-hidden rounded-2xl border border-primary-100 bg-gradient-to-br from-white via-primary-50/70 to-secondary-50/80 p-4 shadow-sm">
                <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-12 h-40 w-40 rounded-full bg-secondary-200/40 blur-3xl"></span>
                <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 right-1/3 h-32 w-32 rounded-full bg-primary-200/40 blur-3xl"></span>

                <div class="relative z-10 border-b border-primary-200/70 pb-2">
                    <div>
                        <h2 id="tahapan-title" class="text-base font-bold text-neutral-900">Tahapan pengolahan</h2>
                        <p class="mt-0.5 text-xs text-slate-600">Rincian sampel laboratorium dan perbandingan hasil tiap tahap.</p>
                    </div>
                </div>

                <ol class="relative z-10 mt-3 grid items-start gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($stages as $index => $stage)
                        <li
                            class="flex flex-col overflow-hidden rounded-xl border border-white/80 bg-white/85 shadow-sm backdrop-blur-sm transition hover:border-primary-300"
                        >
                            <button
                                type="button"
                                @click="toggleStage('{{ $stage['slug'] }}')"
                                :aria-expanded="openStages.includes('{{ $stage['slug'] }}')"
                                aria-controls="detail-{{ $stage['slug'] }}"
                                class="group flex w-full flex-col justify-between p-3 text-left focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-700"
                            >
                                <span class="flex items-center justify-between gap-3">
                                    <span class="flex items-center gap-3">
                                        <span aria-hidden="true" class="flex flex-col gap-1">
                                            <span class="h-1 w-8 rounded-sm bg-primary-700"></span>
                                            <span class="h-1 w-6 rounded-sm bg-primary-600"></span>
                                            <span class="h-1 w-4 rounded-sm bg-primary-500"></span>
                                        </span>
                                        <span class="font-mono text-xs font-semibold text-neutral-800">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    </span>
                                    <span class="text-[10px] font-medium text-slate-500">{{ $stage['samples']->count() }} usaha memiliki sampel</span>
                                </span>
                                <span class="mt-2 font-semibold text-sm text-neutral-900">{{ $stage['nama'] }}</span>
                                <span class="mt-1 text-xs leading-4 text-slate-600">{{ $stage['deskripsi'] }}</span>
                                <span class="mt-auto border-t border-slate-100 pt-2 text-[11px] font-semibold text-primary-800">
                                    <span x-show="!openStages.includes('{{ $stage['slug'] }}')">Rincian keseluruhan</span>
                                    <span x-cloak x-show="openStages.includes('{{ $stage['slug'] }}')">Tutup rincian</span>
                                </span>
                            </button>

                            <div id="detail-{{ $stage['slug'] }}" x-cloak x-show="openStages.includes('{{ $stage['slug'] }}')" class="border-t border-slate-200 p-3">
                                @forelse ($stage['samples'] as $sample)
                                    <article x-data="{ selectedDetail: '{{ $sample['raw'] ? 'raw' : 'treated' }}' }" class="mb-3 rounded-lg bg-slate-50 p-3 last:mb-0">
                                        <h4 class="font-semibold text-neutral-900">{{ $sample['business'] ?? 'Usaha' }}</h4>

                                        <div role="group" aria-label="Pilih rincian" class="mt-3 grid grid-cols-2 gap-2">
                                            <button type="button" @click="selectedDetail = 'raw'" :aria-pressed="selectedDetail === 'raw'" :class="selectedDetail === 'raw' ? 'border-primary-700 bg-primary-50 text-primary-800' : 'border-slate-200 bg-white text-slate-700'" class="min-h-10 rounded-lg border px-3 py-2 text-left text-xs font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Sampel limbah</button>
                                            <button type="button" @click="selectedDetail = 'treated'" :aria-pressed="selectedDetail === 'treated'" :class="selectedDetail === 'treated' ? 'border-primary-700 bg-primary-50 text-primary-800' : 'border-slate-200 bg-white text-slate-700'" class="min-h-10 rounded-lg border px-3 py-2 text-left text-xs font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Sampel olahan</button>
                                            <button type="button" @click="selectedDetail = 'sensor'" :aria-pressed="selectedDetail === 'sensor'" :class="selectedDetail === 'sensor' ? 'border-primary-700 bg-primary-50 text-primary-800' : 'border-slate-200 bg-white text-slate-700'" class="min-h-10 rounded-lg border px-3 py-2 text-left text-xs font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Lab vs sensor</button>
                                            <button type="button" @click="selectedDetail = 'comparison'" :aria-pressed="selectedDetail === 'comparison'" :class="selectedDetail === 'comparison' ? 'border-primary-700 bg-primary-50 text-primary-800' : 'border-slate-200 bg-white text-slate-700'" class="min-h-10 rounded-lg border px-3 py-2 text-left text-xs font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Awal vs olahan</button>
                                        </div>

                                        <div class="mt-3 space-y-3">
                                            @foreach ([
                                                ['key' => 'raw', 'title' => 'Sampel air limbah'],
                                                ['key' => 'treated', 'title' => 'Sampel air olahan'],
                                            ] as $sampleType)
                                                @php
                                                    $sampleRecord = $sample[$sampleType['key']];
                                                @endphp
                                                <div x-show="selectedDetail === '{{ $sampleType['key'] }}'">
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
                                                        <dl class="mt-2 grid grid-cols-2 gap-2">
                                                            @foreach ($parameters as $parameter)
                                                                <div class="border-t border-slate-200 pt-2">
                                                                    <dt class="text-xs text-slate-600">{{ $parameter['label'] }}</dt>
                                                                    <dd class="mt-1 font-mono text-sm font-semibold text-neutral-900">
                                                                        {{ $sampleRecord->{$parameter['key']} !== null ? $sampleRecord->{$parameter['key']} . ' ' . $parameter['unit'] : 'Belum dicatat' }}
                                                                    </dd>
                                                                </div>
                                                            @endforeach
                                                        </dl>
                                                    @else
                                                        <p class="mt-2 text-xs text-slate-600">Belum ada data untuk sampel ini.</p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>

                                        <div x-show="selectedDetail === 'sensor'" class="mt-3 space-y-3">
                                            @foreach ([
                                                ['key' => 'raw', 'title' => 'Sampel air limbah'],
                                                ['key' => 'treated', 'title' => 'Sampel air olahan'],
                                            ] as $sampleType)
                                                @php
                                                    $sampleRecord = $sample[$sampleType['key']];
                                                    $sensorReading = $sample[$sampleType['key'] . '_sensor'];
                                                @endphp
                                                <div class="rounded-md bg-white p-3">
                                                    <h5 class="text-xs font-semibold text-slate-800">pH — {{ $sampleType['title'] }}</h5>
                                                    @if ($sampleRecord && $sensorReading && $sampleRecord->ph !== null && $sensorReading->ph !== null)
                                                        @php
                                                            $sensorLabDifference = (float) $sensorReading->ph - (float) $sampleRecord->ph;
                                                        @endphp
                                                        <p class="mt-1 text-xs leading-5 text-slate-700">
                                                            Lab {{ $sampleRecord->ph }} — sensor {{ $sensorReading->ph }}
                                                            (selisih sensor − lab: {{ $sensorLabDifference >= 0 ? '+' : '' }}{{ number_format($sensorLabDifference, 2, ',', '.') }})
                                                        </p>
                                                        <p class="mt-1 text-xs text-slate-500">
                                                            Perangkat {{ $sampleRecord->device?->device_code }} · {{ $sensorReading->recorded_at->format('d M Y') }}
                                                        </p>
                                                        <p class="mt-1 text-xs text-slate-500">Pembacaan sensor dicocokkan berdasarkan perangkat dan tanggal, bukan tahap proses.</p>
                                                    @else
                                                        <p class="mt-1 text-xs leading-5 text-slate-600">Perbandingan belum tersedia untuk sampel dan sensor pada tanggal yang sama.</p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>

                                        <div x-show="selectedDetail === 'comparison'" class="mt-3">
                                            <h5 class="text-sm font-semibold text-slate-800">Perbandingan pengukuran awal dan akhir</h5>
                                            <p class="mt-1 text-xs text-slate-600">
                                                Sampel limbah: {{ $sample['raw']?->sampled_at?->format('d M Y') ?? 'Belum dicatat' }} · {{ $sample['raw']?->device?->device_code ?? 'Tidak dikaitkan ke perangkat' }}.
                                                Sampel olahan: {{ $sample['treated']?->sampled_at?->format('d M Y') ?? 'Belum dicatat' }} · {{ $sample['treated']?->device?->device_code ?? 'Tidak dikaitkan ke perangkat' }}.
                                            </p>
                                            @if ($sample['comparison_context'])
                                                <p class="mt-1 text-xs text-slate-600">{{ $sample['comparison_context'] }}</p>
                                            @endif
                                            @if ($sample['comparison'] !== null)
                                                <dl class="mt-2 grid grid-cols-2 gap-2">
                                                    @foreach ($parameters as $parameter)
                                                        @php
                                                            $difference = $sample['comparison'][$parameter['key']];
                                                            $differenceText = 'Data belum lengkap';
                                                            if ($difference !== null) {
                                                                $sign = $difference >= 0 ? '+' : '';
                                                                $differenceText = $sign . number_format($difference, 2, ',', '.') . ' ' . $parameter['unit'];
                                                            }
                                                        @endphp
                                                        <div class="border-t border-slate-200 pt-2">
                                                            <dt class="text-xs text-slate-600">{{ $parameter['label'] }}</dt>
                                                            <dd class="mt-1 font-mono text-sm font-semibold text-neutral-900">
                                                                {{ $differenceText }}
                                                            </dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            @else
                                                <p class="mt-1 text-xs text-slate-600">
                                                    @if ($sample['raw'] && !$sample['treated'])
                                                        Sampel air limbah sudah dicatat. Belum ada catatan sampel air olahan untuk tahap ini. Minta teknisi mencatat sampel air olahan.
                                                    @else
                                                        Minta teknisi mencatat sampel limbah dan sampel olahan untuk melihat perbandingan.
                                                    @endif
                                                </p>
                                            @endif
                                        </div>
                                    </article>
                                @empty
                                    <p class="text-sm leading-5 text-slate-600">
                                        Belum ada hasil laboratorium pada tahap ini.
                                    </p>
                                @endforelse
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>
