<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">
                    Inventaris Perangkat
                </h1>
                <p class="mt-1 text-sm text-neutral-600">
                    {{ $devices->total() }} perangkat terdaftar · Identitas perangkat dan status siklus pemeliharaan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('teknisi.perbaikan.index') }}"
                    class="inline-flex items-center rounded-lg border border-primary-700 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-primary-700 transition hover:bg-primary-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    Daftar Pengajuan Perbaikan
                </a>

                <a href="{{ route('teknisi.dashboard') }}"
                    class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5" />
                        <path d="m12 19-7-7 7-7" />
                    </svg>
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif
            @if ($devices->total() === 0)
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="4" y="4" width="16" height="16" rx="2" />
                            <path d="M9 9h6v6H9z" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-lg text-neutral">Belum ada perangkat terdaftar</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Data inventaris akan muncul setelah perangkat sensor didaftarkan ke sistem.
                    </p>
                </section>
            @elseif ($devices->isEmpty())
                <section data-testid="empty-page-state" class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1.5 1.5" />
                            <path d="M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.5-1.5" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-lg text-neutral">Halaman tidak ditemukan</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Halaman {{ $devices->currentPage() }} tidak tersedia. Tersedia {{ $devices->total() }} perangkat
                        terdaftar dalam {{ $devices->lastPage() }} halaman.
                    </p>
                    <a href="{{ $devices->url(1) }}"
                        class="mt-5 inline-flex items-center rounded-lg bg-primary-700 px-4 py-2 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Kembali ke halaman pertama
                    </a>
                </section>
            @else
                <dl class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    @foreach ([
                        ['kunci' => 'total', 'label' => 'Total perangkat', 'border' => 'border-primary', 'testid' => 'summary-total'],
                        ['kunci' => 'not_due', 'label' => 'Belum Perlu Ditinjau', 'border' => 'border-tertiary', 'testid' => 'summary-not-due'],
                        ['kunci' => 'review', 'label' => 'Perlu Ditinjau', 'border' => 'border-secondary', 'testid' => 'summary-review'],
                        ['kunci' => 'inspect', 'label' => 'Perlu Diinspeksi', 'border' => 'border-amber-500', 'testid' => 'summary-inspect'],
                        ['kunci' => 'no_data', 'label' => 'Belum Ada Data', 'border' => 'border-neutral-400', 'testid' => 'summary-no-data'],
                    ] as $tile)
                        <div class="rounded-lg border-l-4 {{ $tile['border'] }} bg-white p-4 shadow-sm" data-testid="{{ $tile['testid'] }}">
                            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">{{ $tile['label'] }}</dt>
                            <dd class="mt-1 text-3xl font-bold text-neutral">{{ $summary[$tile['kunci']] }}</dd>
                        </div>
                    @endforeach
                </dl>

                <p class="text-sm text-neutral-600">
                    Status pemeliharaan dihitung dinamis berdasarkan inspeksi terakhir atau tanggal pemasangan
                    (&lt; 60 hari: Belum Perlu Ditinjau · 60–179 hari: Perlu Ditinjau · ≥ 180 hari: Perlu Diinspeksi).
                </p>

                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    {{-- Tampilan ringkas untuk layar kecil --}}
                    <ul class="divide-y divide-neutral-200 sm:hidden">
                        @foreach ($devices as $device)
                            @php($maintenance = $maintenanceStatuses[$device->id])
                            <li class="space-y-3 px-4 py-4 text-sm" data-testid="device-card-{{ $device->device_code }}" data-status="{{ $maintenance['status'] }}">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-mono font-medium text-neutral-900">{{ $device->device_code }}</p>
                                        <p class="text-neutral-700">{{ $device->name ?? '—' }}</p>
                                    </div>
                                    <span data-testid="status-{{ $device->device_code }}" class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $maintenance['badge_class'] }}">
                                        {{ $maintenance['status'] }}
                                    </span>
                                </div>

                                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                                    <div>
                                        <dt class="font-mono uppercase tracking-wider text-neutral-500">Bak Pemasangan</dt>
                                        <dd class="mt-0.5 text-neutral-700">
                                            @if ($device->tank)
                                                <span class="block font-medium text-neutral-900">{{ $device->tank->name }}</span>
                                                @if ($device->tank->code)
                                                    <span class="block font-mono text-[11px] text-neutral-500">{{ $device->tank->code }}</span>
                                                @endif
                                            @else
                                                <span class="text-neutral-500">Belum ditentukan</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="font-mono uppercase tracking-wider text-neutral-500">Tanggal pasang</dt>
                                        <dd class="mt-0.5 text-neutral-700">
                                            {{ $device->installed_at?->timezone(config('app.timezone'))->format('d-m-Y') ?? '—' }}
                                        </dd>
                                    </div>
                                    <div class="col-span-2">
                                        <dt class="font-mono uppercase tracking-wider text-neutral-500">Lokasi pemasangan</dt>
                                        <dd class="mt-0.5 text-neutral-700">
                                            <span class="block font-medium text-neutral-900">{{ $device->business?->name ?? '—' }}</span>
                                            @if ($device->installation_point || $device->tank?->location)
                                                <span class="block text-neutral-500">
                                                    {{ collect([$device->installation_point?->label(), $device->tank?->location])->filter()->implode(' · ') }}
                                                </span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="col-span-2">
                                        <dt class="font-mono uppercase tracking-wider text-neutral-500">Hasil inspeksi</dt>
                                        <dd class="mt-0.5 text-neutral-700">
                                            @if ($maintenance['inspection_result'] !== null)
                                                <span>{{ $maintenance['inspection_result'] }}</span>
                                                <span class="ml-1 font-medium {{ $maintenance['needs_repair'] ? 'text-amber-700' : 'text-emerald-700' }}">
                                                    ({{ $maintenance['repair_label'] }})
                                                </span>
                                            @else
                                                <span class="text-neutral-500">Belum ada data inspeksi</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="col-span-2">
                                        <dt class="font-mono uppercase tracking-wider text-neutral-500">Status pengajuan</dt>
                                        <dd class="mt-1 space-y-2">
                                            @php($latestRepair = $maintenance['latest_repair'])
                                            @if ($latestRepair)
                                                <div>
                                                    <a href="{{ route('teknisi.perbaikan.index') }}"
                                                        class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset transition hover:opacity-85 {{ $latestRepair->repairStageBadgeClass() }}">
                                                        {{ $latestRepair->repairStageLabel() }}
                                                    </a>
                                                    @if ($latestRepair->scheduled_at)
                                                        <span class="mt-1 block font-mono text-[11px] text-neutral-500">
                                                            {{ $latestRepair->scheduled_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif

                                            @if ($maintenance['can_request_repair'])
                                                <div>
                                                    @if ($maintenance['has_business_owner'])
                                                        <a href="{{ route('teknisi.perbaikan.create', $device) }}"
                                                            class="inline-flex items-center rounded-lg bg-primary-700 px-3 py-2 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                            Ajukan Perbaikan
                                                        </a>
                                                    @else
                                                        <span class="text-xs text-neutral-500">Relasi usaha belum lengkap.</span>
                                                    @endif
                                                </div>
                                            @elseif (! $latestRepair)
                                                <span class="text-neutral-500">Belum ada pengajuan</span>
                                            @endif
                                        </dd>
                                    </div>
                                </dl>
                            </li>
                        @endforeach
                    </ul>

                    <div class="hidden overflow-x-auto sm:block">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Inventaris perangkat sensor terdaftar</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Kode perangkat</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Nama perangkat</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Bak Pemasangan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Lokasi pemasangan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Tanggal pemasangan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Status pemeliharaan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Hasil inspeksi</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Status pengajuan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($devices as $device)
                                    @php($maintenance = $maintenanceStatuses[$device->id])
                                    <tr data-testid="device-row-{{ $device->device_code }}" data-status="{{ $maintenance['status'] }}">
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm font-medium text-neutral-900">
                                            {{ $device->device_code }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">
                                            {{ $device->name ?? '—' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">
                                            @if ($device->tank)
                                                <span class="block font-medium text-neutral-900">{{ $device->tank->name }}</span>
                                                @if ($device->tank->code)
                                                    <span class="mt-0.5 block font-mono text-xs text-neutral-500">{{ $device->tank->code }}</span>
                                                @endif
                                            @else
                                                <span class="text-neutral-500">Belum ditentukan</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">
                                            <span class="block font-medium text-neutral-900">
                                                {{ $device->business?->name ?? '—' }}
                                            </span>
                                            @if ($device->installation_point || $device->tank?->location)
                                                <span class="mt-0.5 block text-xs text-neutral-500">
                                                    {{ collect([$device->installation_point?->label(), $device->tank?->location])->filter()->implode(' · ') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">
                                            {{ $device->installed_at?->timezone(config('app.timezone'))->format('d-m-Y') ?? '—' }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span data-testid="status-{{ $device->device_code }}" class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $maintenance['badge_class'] }}">
                                                {{ $maintenance['status'] }}
                                            </span>
                                            @if ($maintenance['age_days'] !== null)
                                                <span class="mt-1 block text-xs text-neutral-500">
                                                    Usia {{ $maintenance['age_days'] }} hari
                                                    ({{ $maintenance['reference_source'] === 'inspection' ? 'sejak inspeksi' : 'sejak pemasangan' }})
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">
                                            @if ($maintenance['inspection_result'] !== null)
                                                <span class="block font-medium text-neutral-900">{{ $maintenance['inspection_result'] }}</span>
                                                <span data-testid="repair-label-{{ $device->device_code }}" class="block text-xs {{ $maintenance['needs_repair'] ? 'font-medium text-amber-700' : 'text-neutral-500' }}">
                                                    {{ $maintenance['repair_label'] }}
                                                </span>
                                                @if ($maintenance['inspection_date'])
                                                    <span class="block text-xs text-neutral-500">{{ $maintenance['inspection_date']->format('d-m-Y') }}</span>
                                                @endif
                                            @else
                                                <span class="text-neutral-500">Belum ada data inspeksi</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            @php($latestRepair = $maintenance['latest_repair'])
                                            @if ($latestRepair)
                                                <div>
                                                    <a href="{{ route('teknisi.perbaikan.index') }}"
                                                        class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset transition hover:opacity-85 {{ $latestRepair->repairStageBadgeClass() }}">
                                                        {{ $latestRepair->repairStageLabel() }}
                                                    </a>
                                                    @if ($latestRepair->scheduled_at)
                                                        <span class="mt-1 block font-mono text-xs text-neutral-500">
                                                            {{ $latestRepair->scheduled_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif

                                            @if ($maintenance['can_request_repair'])
                                                <div class="{{ $latestRepair ? 'mt-2' : '' }}">
                                                    @if ($maintenance['has_business_owner'])
                                                        <a href="{{ route('teknisi.perbaikan.create', $device) }}"
                                                            class="inline-flex items-center rounded-lg bg-primary-700 px-3 py-1.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                            Ajukan Perbaikan
                                                        </a>
                                                    @else
                                                        <span class="text-xs text-neutral-500">Relasi usaha belum lengkap.</span>
                                                    @endif
                                                </div>
                                            @elseif (! $latestRepair)
                                                <span class="text-neutral-500">Belum ada pengajuan</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($devices->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">{{ $devices->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
