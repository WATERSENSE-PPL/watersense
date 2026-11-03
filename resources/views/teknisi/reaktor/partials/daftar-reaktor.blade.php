@php
    // Kelas Tailwind ditulis utuh di sini agar ikut terpindai saat build.
    $aksenKartu = [
        'green' => 'border-tertiary',
        'yellow' => 'border-amber-500',
        'red' => 'border-red-500',
        'none' => 'border-neutral-300',
    ];

    $latarAlasan = [
        'yellow' => 'bg-amber-50 text-amber-800',
        'red' => 'bg-red-50 text-red-700',
    ];

    $tileRingkasan = [
        ['kunci' => 'red', 'label' => 'Kritis', 'border' => 'border-red-500'],
        ['kunci' => 'yellow', 'label' => 'Waspada', 'border' => 'border-amber-500'],
        ['kunci' => 'green', 'label' => 'Aman', 'border' => 'border-tertiary'],
        ['kunci' => 'none', 'label' => 'Belum ada data', 'border' => 'border-neutral-300'],
    ];

    $angka = fn ($nilai) => number_format((float) $nilai, 2, ',', '.');
@endphp

@if ($reaktor->isEmpty())
    <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
        <h3 class="font-semibold text-lg text-neutral">Belum ada reaktor terdaftar</h3>
        <p class="mt-1 max-w-md text-sm text-neutral-600">
            Reaktor adalah perangkat sensor yang didaftarkan Teknisi Operasional. Setelah terdaftar dan mengirim data, statusnya tampil di sini.
        </p>
        <a href="{{ route('teknisi.perangkat.create') }}"
            class="mt-6 inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
            Daftarkan Perangkat
        </a>
    </section>
@else
    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($tileRingkasan as $tile)
            <div class="rounded-lg border-l-4 {{ $tile['border'] }} bg-white p-4 shadow-sm">
                <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">{{ $tile['label'] }}</dt>
                <dd class="mt-1 text-3xl font-bold text-neutral">{{ $ringkasan[$tile['kunci']] ?? 0 }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($reaktor as $item)
            @php
                $device = $item['device'];
                $penilaian = $item['penilaian'];
                $kunci = $penilaian->status?->value ?? 'none';
            @endphp

            <section data-status="{{ $kunci }}" aria-labelledby="reaktor-{{ $device->id }}"
                class="flex flex-col rounded-lg border-t-4 {{ $aksenKartu[$kunci] }} bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 id="reaktor-{{ $device->id }}" class="break-words font-mono text-sm font-medium text-neutral-900">{{ $device->device_code }}</h3>
                        <p class="mt-1 text-sm text-neutral-600">{{ $device->name ?? 'Tanpa nama' }}</p>
                        @if ($device->installation_point)
                            <p class="mt-0.5 text-xs text-neutral-500">{{ $device->installation_point->label() }}</p>
                        @endif
                    </div>
                    <x-status-mutu :status="$penilaian->status" />
                </div>

                @if ($penilaian->hasData())
                    <dl class="mt-5 grid grid-cols-3 gap-4">
                        @foreach ($penilaian->parameters as $parameter)
                            <div>
                                <dt class="flex items-center gap-1.5 font-mono text-xs uppercase tracking-widest text-neutral-500">
                                    <x-status-mutu :status="$parameter['status']" compact />
                                    {{ $parameter['label'] }}
                                </dt>
                                <dd class="mt-1 text-xl font-bold text-neutral">
                                    {{ $parameter['value'] !== null ? $angka($parameter['value']) : '—' }}
                                    @if ($parameter['value'] !== null && $parameter['unit'])
                                        <span class="text-xs font-medium text-neutral-600">{{ $parameter['unit'] }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($penilaian->alasan() !== [] && isset($latarAlasan[$kunci]))
                        <ul class="mt-5 space-y-1 rounded-lg p-3 text-sm {{ $latarAlasan[$kunci] }}">
                            @foreach ($penilaian->alasan() as $alasan)
                                <li>{{ $alasan }}</li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p class="mt-5 text-sm text-neutral-600">Belum ada data mutu air dari reaktor ini.</p>
                @endif

                <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-neutral-100 pt-4">
                    <p class="text-sm text-neutral-500">
                        @if ($penilaian->recordedAt)
                            Data terakhir {{ $penilaian->recordedAt->format('d-m-Y H:i:s') }}
                        @else
                            Belum pernah mengirim data
                        @endif
                    </p>
                    <x-status-perangkat :status="$device->connection_status" />
                </div>

                @if ($penilaian->stale)
                    <p class="mt-3 text-sm text-neutral-600">
                        Data sudah lebih dari {{ config('water_quality.stale_after_minutes', 30) }} menit. Periksa koneksi perangkat.
                    </p>
                @endif
            </section>
        @endforeach
    </div>
@endif
