<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Dashboard Teknisi
        </h2>
    </x-slot>

    @php
        $menus = [
            [
                'judul' => 'Pemantauan Sensor',
                'deskripsi' => 'Pantau kinerja dan kondisi sensor di lapangan.',
                'rute' => 'teknisi.sensor',
                'warna' => 'bg-primary-700',
                'ikon' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />',
            ],
            [
                'judul' => 'Pengolahan Limbah',
                'deskripsi' => 'Kelola proses pengolahan limbah cair.',
                'rute' => 'teknisi.pengolahan',
                'warna' => 'bg-secondary-700',
                'ikon' => '<path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2" /><path d="M8.5 2h7" /><path d="M7 16h10" />',
            ],
            [
                'judul' => 'Tindakan Perawatan',
                'deskripsi' => 'Catat dan lakukan perawatan perangkat dan instalasi.',
                'rute' => 'teknisi.perawatan',
                'warna' => 'bg-tertiary-700',
                'ikon' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />',
            ],
        ];

        $menusOperasional = [
            [
                'judul' => 'Monitoring Real-time',
                'deskripsi' => 'Pantau data terbaru dari setiap perangkat sensor.',
                'rute' => 'teknisi.ec.monitor',
                'warna' => 'bg-secondary-700',
                'ikon' => '<path d="M2 12h4l3-9 6 18 3-9h4" />',
            ],                                              
            [                                              
                'judul' => 'Status Mutu Air Reaktor',
                'deskripsi' => 'Lihat status Hijau, Kuning, atau Merah tiap reaktor tanpa keliling manual.',
                'rute' => 'teknisi.reaktor.index',
                'warna' => 'bg-primary-700',
                'ikon' => '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />',
            ],
            [
                'judul' => 'Perangkat Sensor',
                'deskripsi' => 'Daftarkan perangkat sensor baru dan lihat perangkat yang sudah terpasang.',
                'rute' => 'teknisi.perangkat.index',
                'warna' => 'bg-primary-700',
                'ikon' => '<rect x="4" y="4" width="16" height="16" rx="2" /><rect x="9" y="9" width="6" height="6" /><path d="M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2" />',
            ],
            [
                'judul' => 'Insiden Anomali',
                'deskripsi' => 'Lihat alarm anomali, tangani insiden, dan unggah bukti servis.',
                'rute' => 'teknisi.insiden.index',
                'warna' => 'bg-tertiary-700',
                'ikon' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />',
            ],
            [
                'judul' => 'Riwayat Perawatan',
                'deskripsi' => 'Catat hasil perbaikan perangkat dan lihat riwayat perawatannya.',
                'rute' => 'teknisi.riwayat.index',
                'warna' => 'bg-tertiary-700',
                'ikon' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />',
            ],
            [
                'judul' => 'Jadwal Pembersihan Bak',
                'deskripsi' => 'Jadwalkan dan tinjau siklus pembersihan bak.',
                'rute' => 'teknisi.jadwal-pembersihan.index',
                'warna' => 'bg-secondary-700',
                'ikon' => '<circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />',
            ],
            [
                'judul' => 'Input Data Hasil Lab',
                'deskripsi' => 'Catat hasil uji limbah kotor maupun limbah yang sudah diolah.',
                'rute' => 'lab-data.index',
                'warna' => 'bg-primary-700',
                'ikon' => '<path d="M9 3h6" /><path d="M10 3v7.5L5.5 19a1.5 1.5 0 0 0 1.3 2.2h10.4a1.5 1.5 0 0 0 1.3-2.2L14 10.5V3" /><path d="M8 16h8" />',
            ],
        ];
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                Halo, {{ auth()->user()->name }}!
            </div>

            {{-- Menu fitur khusus Teknisi --}}
            @if (auth()->user()->role === \App\Enums\Role::Teknisi)
                <div class="grid gap-6 md:grid-cols-3">
                    @foreach (array_slice($menus, 0, 3) as $menu)
                        <div class="flex flex-col bg-white p-6 shadow-sm sm:rounded-lg">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full text-white {{ $menu['warna'] }}">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    {!! $menu['ikon'] !!}
                                </svg>
                            </span>

                            <h3 class="mt-4 font-bold text-neutral">{{ $menu['judul'] }}</h3>
                            <p class="mt-1 flex-1 text-sm text-neutral-500">{{ $menu['deskripsi'] }}</p>

                            <a href="{{ route($menu['rute']) }}"
                                class="mt-6 inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Buka
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

            @if (auth()->user()->role === \App\Enums\Role::TeknisiOperasional)
                <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($menusOperasional as $menu)
                        <div class="flex flex-col bg-white p-6 shadow-sm sm:rounded-lg">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full text-white {{ $menu['warna'] }}">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    {!! $menu['ikon'] !!}
                                </svg>
                            </span>
                            <h3 class="mt-4 font-bold text-neutral">{{ $menu['judul'] }}</h3>
                            <p class="mt-1 flex-1 text-sm text-neutral-500">{{ $menu['deskripsi'] }}</p>
                            <a href="{{ route($menu['rute']) }}"
                                class="mt-6 inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Buka
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>