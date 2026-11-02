<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-neutral leading-tight">
                    Perangkat Sensor
                </h2>
                <p class="mt-1 text-sm text-neutral-500">
                    {{ $devices->total() }} perangkat terdaftar
                </p>
            </div>

            @if ($devices->total() > 0)
                <a href="{{ route('teknisi.perangkat.create') }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Daftarkan Perangkat
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="flex items-center gap-3 rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <path d="M22 4 12 14.01l-3-3" />
                    </svg>
                    {{ session('status') }}
                </div>
            @endif

            @if ($tokenBaru)
                <section aria-labelledby="token-baru-judul" class="flex gap-3 rounded-lg bg-secondary-50 p-4 text-sm text-secondary-800 sm:p-6"
                    x-data="{
                        dapatSalin: Boolean(navigator.clipboard),
                        tersalin: false,
                        gagalSalin: false,
                        salin() {
                            navigator.clipboard.writeText(this.$refs.token.textContent.trim())
                                .then(() => { this.tersalin = true; this.gagalSalin = false })
                                .catch(() => { this.tersalin = false; this.gagalSalin = true })
                        },
                    }">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="7.5" cy="15.5" r="5.5" />
                        <path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3" />
                    </svg>
                    <div class="min-w-0 flex-1">
                        <h3 id="token-baru-judul" class="font-semibold text-base text-neutral">
                            Token API perangkat {{ $tokenBaru['device_code'] }}
                        </h3>
                        <p class="mt-1">Salin token ini sekarang. Token tidak akan ditampilkan lagi.</p>
                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <code x-ref="token" class="min-w-0 flex-1 select-all break-all rounded-lg bg-white px-3 py-2.5 font-mono text-sm text-neutral-900">{{ $tokenBaru['token'] }}</code>
                            <button type="button" x-show="dapatSalin" x-on:click="salin()" style="display: none;"
                                class="inline-flex shrink-0 items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                <span x-text="tersalin ? 'Tersalin' : 'Salin Token'">Salin Token</span>
                            </button>
                            <span class="sr-only" aria-live="polite" x-text="tersalin ? 'Token tersalin' : ''"></span>
                        </div>
                        <p x-show="gagalSalin" role="alert" class="mt-2 font-medium" style="display: none;">Token belum tersalin. Pilih teks token, lalu salin manual.</p>
                    </div>
                </section>
            @endif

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
                        Daftarkan perangkat sensor yang sudah terpasang di IPAL agar datanya bisa dipantau oleh sistem.
                    </p>
                    <a href="{{ route('teknisi.perangkat.create') }}"
                        class="mt-6 inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Daftarkan Perangkat
                    </a>
                </section>
            @else
                <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @foreach ([
                        ['kunci' => 'total', 'label' => 'Total perangkat', 'border' => 'border-primary'],
                        ['kunci' => 'online', 'label' => 'Online', 'border' => 'border-tertiary'],
                        ['kunci' => 'offline', 'label' => 'Offline', 'border' => 'border-neutral-300'],
                        ['kunci' => 'error', 'label' => 'Gangguan', 'border' => 'border-red-500'],
                    ] as $tile)
                        <div class="rounded-lg border-l-4 {{ $tile['border'] }} bg-white p-4 shadow-sm">
                            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">{{ $tile['label'] }}</dt>
                            <dd data-ringkasan="{{ $tile['kunci'] }}" class="mt-1 text-3xl font-bold text-neutral">{{ $ringkasan[$tile['kunci']] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="text-sm text-neutral-500">
                    Perangkat dianggap offline jika tidak mengirim data lebih dari {{ $batasOfflineMenit }} menit.
                </p>

                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Daftar perangkat sensor terdaftar, terbaru di atas</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Kode</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Nama</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Titik pemasangan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Tanggal pasang</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Terakhir terlihat</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Token API</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($devices as $device)
                                    <tr data-device-id="{{ $device->id }}">
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm font-medium text-neutral-900">{{ $device->device_code }}</td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">{{ $device->name ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $device->installation_point?->label() ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $device->installed_at?->format('d-m-Y') ?? '—' }}</td>
                                        <td data-kolom="status" class="whitespace-nowrap px-6 py-4 text-sm">
                                            <x-status-perangkat :status="$device->connection_status" />
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-500">
                                            <span data-kolom="relatif" class="block text-neutral-700">{{ $device->last_seen_human }}</span>
                                            <span data-kolom="absolut" class="block text-xs">{{ $device->last_seen_at?->format('d-m-Y H:i') ?? '—' }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">
                                            {{ $device->api_token_generated_at ? 'Aktif sejak '.$device->api_token_generated_at->format('d-m-Y') : '—' }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <x-secondary-button x-data="" x-on:click="$dispatch('open-modal', 'buat-ulang-token-{{ $device->id }}')"
                                                aria-label="Buat ulang token perangkat {{ $device->device_code }}">
                                                Buat Ulang Token
                                            </x-secondary-button>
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

                @foreach ($devices as $device)
                    <x-modal name="buat-ulang-token-{{ $device->id }}" maxWidth="md" focusable>
                        <form method="post" action="{{ route('teknisi.perangkat.token', $device) }}" class="p-6">
                            @csrf

                            <h2 class="font-semibold text-lg text-neutral">
                                Buat ulang token {{ $device->device_code }}?
                            </h2>

                            <p class="mt-1 text-sm text-neutral-600">
                                Token lama langsung tidak berlaku. Perangkat akan berhenti terhubung sampai token baru dipasang.
                            </p>

                            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                <x-secondary-button class="justify-center" x-on:click="$dispatch('close')">Batal</x-secondary-button>
                                <x-danger-button class="justify-center">Buat Ulang Token</x-danger-button>
                            </div>
                        </form>
                    </x-modal>
                @endforeach

                <script>
                    (function () {
                        const statusUrl = @json(route('teknisi.perangkat.status'));

                        async function perbaruiStatus() {
                            try {
                                const response = await fetch(statusUrl, {
                                    headers: { Accept: 'application/json' },
                                    cache: 'no-store',
                                });

                                if (!response.ok) {
                                    throw new Error(`HTTP ${response.status}`);
                                }

                                const data = await response.json();

                                Object.entries(data.perangkat).forEach(([id, perangkat]) => {
                                    const baris = document.querySelector(`[data-device-id="${id}"]`);

                                    if (!baris) {
                                        return;
                                    }

                                    baris.querySelector('[data-kolom="status"]').innerHTML = perangkat.badge;
                                    baris.querySelector('[data-kolom="relatif"]').textContent = perangkat.terakhir_relatif;
                                    baris.querySelector('[data-kolom="absolut"]').textContent = perangkat.terakhir_absolut;
                                });

                                Object.entries(data.ringkasan).forEach(([kunci, jumlah]) => {
                                    const el = document.querySelector(`[data-ringkasan="${kunci}"]`);

                                    if (el) {
                                        el.textContent = jumlah;
                                    }
                                });
                            } catch (error) {
                                console.error('Gagal memperbarui status perangkat:', error);
                            }
                        }

                        window.setInterval(perbaruiStatus, 15000);
                    })();
                </script>
            @endif
        </div>
    </div>
</x-app-layout>
