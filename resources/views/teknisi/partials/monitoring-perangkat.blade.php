@php
    $parameter = [
        'ph' => ['label' => 'pH', 'satuan' => ''],
        'turbidity' => ['label' => 'Kekeruhan', 'satuan' => 'NTU'],
        'tds' => ['label' => 'TDS', 'satuan' => 'ppm'],
        'temperature' => ['label' => 'Suhu', 'satuan' => '°C'],
    ];
@endphp

@if ($devices->isEmpty())
    <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="4" width="16" height="16" rx="2" />
                <rect x="9" y="9" width="6" height="6" />
                <path d="M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2" />
            </svg>
        </span>
        <h3 class="mt-4 font-semibold text-lg text-neutral">Belum ada perangkat terdaftar</h3>
        <p class="mt-1 max-w-md text-sm text-neutral-600">
            Perangkat yang didaftarkan akan langsung muncul di halaman ini.
        </p>
        <a href="{{ route('teknisi.perangkat.create') }}"
            class="mt-6 inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
            Daftarkan Perangkat
        </a>
    </section>
@else
    <div class="space-y-6">
        @foreach ($devices->groupBy(fn ($device) => $device->tank_id ?? 0) as $group)
            @php($tank = $group->first()->tank)
            <section class="rounded-2xl border border-neutral-200 bg-neutral-50 p-4 sm:p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-lg text-neutral-900">{{ $tank?->name ?? 'Belum dipasang ke bak' }}</h3>
                        @if ($tank)
                            <p class="font-mono text-xs text-neutral-600">{{ $tank->code }} · {{ $tank->type_label }}</p>
                        @endif
                    </div>
                    @if ($tank)
                        <span class="rounded-full px-3 py-1 font-mono text-xs {{ config("bak.statuses.{$tank->status}.class", 'bg-slate-200 text-slate-700') }}">
                            {{ config("bak.statuses.{$tank->status}.label", 'Status tidak diketahui') }}
                        </span>
                    @endif
                </div>

                <div class="grid gap-6 {{ $group->count() > 1 ? 'md:grid-cols-2 xl:grid-cols-3' : '' }}">
                    @foreach ($group as $device)
                        @php($quality = $qualityAssessments[$device->id])
                        <article class="flex flex-col rounded-lg bg-white p-6 shadow-sm" aria-labelledby="perangkat-{{ $device->id }}">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <h4 id="perangkat-{{ $device->id }}" class="break-words font-mono text-sm font-medium text-neutral-900">{{ $device->device_code }}</h4>
                                    <p class="mt-1 text-sm text-neutral-600">{{ $device->name ?? 'Tanpa nama' }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2 sm:justify-end">
                                    <x-status-mutu :status="$quality->status" :stale="$quality->stale" />
                                    <x-status-perangkat :status="$device->connection_status" />
                                </div>
                            </div>

                            @if ($device->latestSensorData)
                                <dl class="mt-5 grid grid-cols-2 gap-4 {{ $group->count() === 1 ? 'sm:grid-cols-4' : '' }}">
                                    @foreach ($parameter as $kolom => $info)
                                        @php($nilai = $device->latestSensorData->{$kolom})
                                        <div>
                                            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">{{ $info['label'] }}</dt>
                                            <dd class="mt-1 text-2xl font-bold text-neutral">
                                                {{ $nilai !== null ? number_format((float) $nilai, 2, ',', '.') : '—' }}
                                                @if ($nilai !== null && $info['satuan'])
                                                    <span class="text-sm font-medium text-neutral-600">{{ $info['satuan'] }}</span>
                                                @endif
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                                <p class="mt-5 text-sm text-neutral-500">
                                    Data terakhir {{ $device->latestSensorData->recorded_at->format('d-m-Y H:i:s') }}
                                </p>
                            @else
                                <p class="mt-5 text-sm text-neutral-600">Belum ada data dari perangkat ini.</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endif
