<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-semibold text-xl text-neutral leading-tight">Dashboard Teknisi</h1>
            <p class="mt-1 text-sm text-neutral-600">Pantau kondisi perangkat dan akses fitur operasional dalam satu tempat.</p>
        </div>
    </x-slot>

    @php
        $alurOperasional = [
            [
                'tahap' => 'Siapkan data dasar',
                'deskripsi' => 'Mulai dari kawasan dan pemilik usaha, lalu lengkapi bak IPAL.',
                'tautan' => [
                    ['label' => 'Master Data', 'rute' => 'teknisi.master.index', 'utama' => true],
                    ['label' => 'Kelola Bak', 'rute' => 'teknisi.bak.index', 'utama' => false],
                ],
            ],
            [
                'tahap' => 'Pasang perangkat',
                'deskripsi' => 'Daftarkan sensor dan kaitkan ke usaha serta bak yang tepat.',
                'tautan' => [
                    ['label' => 'Perangkat Sensor', 'rute' => 'teknisi.perangkat.index', 'utama' => true],
                    ['label' => 'Inventaris Perangkat', 'rute' => 'teknisi.inventaris.index', 'utama' => false],
                ],
            ],
            [
                'tahap' => 'Pantau dan tangani',
                'deskripsi' => 'Periksa mutu dan histori sensor. Prioritaskan insiden berstatus terbuka.',
                'tautan' => [
                    ['label' => 'Status Mutu Air Reaktor', 'rute' => 'teknisi.reaktor.index', 'utama' => true],
                    ['label' => 'Histori Data Sensor', 'rute' => 'teknisi.histori.index', 'utama' => false],
                    ['label' => 'Insiden Anomali', 'rute' => 'teknisi.insiden.index', 'utama' => false],
                ],
            ],
            [
                'tahap' => 'Catat dan rawat',
                'deskripsi' => 'Jadwalkan sampel, masukkan hasil, lalu catat tindak lanjut perawatan.',
                'tautan' => [
                    ['label' => 'Jadwal Input Data Lab', 'rute' => 'teknisi.lab-data-schedules.index', 'utama' => true],
                    ['label' => 'Input Data Hasil Lab', 'rute' => 'lab-data.index', 'utama' => false],
                    ['label' => 'Jadwal Pembersihan Bak', 'rute' => 'teknisi.jadwal-pembersihan.index', 'utama' => false],
                    ['label' => 'Riwayat Perawatan', 'rute' => 'teknisi.riwayat.index', 'utama' => false],
                ],
            ],
        ];
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary-100 bg-primary-50 px-5 py-4">
                <p class="text-sm text-neutral-800">
                    Selamat datang, <span class="font-semibold">{{ auth()->user()->name }}</span>.
                    Pantau kondisi perangkat dan lanjutkan kegiatan operasional dari halaman ini.
                </p>
            </div>

            @include('teknisi.partials.monitoring-panel', [
                'monitoringRoute' => route('teknisi.dashboard'),
            ])

            <section aria-labelledby="alur-operasional-title" class="space-y-4">
                <div>
                    <h2 id="alur-operasional-title" class="text-lg font-bold text-neutral-900">Alur kerja operasional</h2>
                    <p class="mt-1 text-sm text-neutral-600">Urutan yang disarankan dari persiapan hingga pencatatan hasil.</p>
                </div>

                <ol class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($alurOperasional as $index => $tahap)
                        @php
                            $tautanUtama = collect($tahap['tautan'])->firstWhere('utama', true);
                        @endphp
                        <li>
                            <article class="flex h-full flex-col rounded-3xl border border-neutral-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-100 font-mono text-sm font-bold text-primary-800 ring-1 ring-inset ring-primary-200">
                                        {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">Tahap {{ $index + 1 }}</p>
                                </div>
                                <h3 class="mt-4 text-base font-bold text-neutral-900">{{ $tahap['tahap'] }}</h3>
                                <p class="mt-1 min-h-[4.5rem] text-sm leading-6 text-neutral-600">{{ $tahap['deskripsi'] }}</p>

                                <div class="mt-4 flex flex-1 flex-col border-t border-neutral-100 pt-4">
                                    @if ($tautanUtama)
                                        <a href="{{ route($tautanUtama['rute']) }}"
                                            class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-primary-700 px-3 text-sm font-semibold text-white transition hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                                            <span>{{ $tautanUtama['label'] }}</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    @endif

                                    <ul class="mt-3 min-h-[7.75rem] space-y-2">
                                        @foreach ($tahap['tautan'] as $tautan)
                                            @unless ($tautan['utama'])
                                                <li>
                                                    <a href="{{ route($tautan['rute']) }}"
                                                        class="flex min-h-9 items-center gap-2 rounded-lg px-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                                                        <span aria-hidden="true" class="text-primary-700">→</span>
                                                        {{ $tautan['label'] }}
                                                    </a>
                                                </li>
                                            @endunless
                                        @endforeach
                                    </ul>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>