<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">Riwayat Perawatan</h1>
                <p class="mt-1 text-sm text-neutral-600">{{ $totalLogs }} catatan perbaikan tersimpan.</p>
            </div>
            <a href="{{ route('teknisi.riwayat.create') }}"
                class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                Catat perbaikan
            </a>
        </div>
    </x-slot>

    @php
        // Hasil pekerjaan mengikuti enum kolom maintenance_logs.result.
        $kelasHasil = [
            'completed' => 'bg-emerald-100 text-emerald-900 ring-1 ring-inset ring-emerald-300',
            'partial' => 'bg-sky-100 text-sky-900 ring-1 ring-inset ring-sky-300',
            'needs_follow_up' => 'bg-amber-100 text-amber-900 ring-1 ring-inset ring-amber-300',
        ];
        $namaPerangkat = fn ($device) => $device->name ? $device->name.' ('.$device->device_code.')' : $device->device_code;
    @endphp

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

            @if ($totalLogs > 0)
                <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                    <form method="GET" action="{{ route('teknisi.riwayat.index') }}" class="grid gap-4 md:grid-cols-3 md:items-end">
                        <div class="md:col-span-1">
                            <label for="device" class="block font-mono text-sm font-medium text-neutral-700">Perangkat</label>
                            <select id="device" name="device"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Semua perangkat</option>
                                @foreach ($devices as $device)
                                    <option value="{{ $device->id }}" @selected($deviceId === $device->id)>{{ $namaPerangkat($device) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="submit"
                                class="rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Saring
                            </button>
                            @if ($deviceId)
                                <a href="{{ route('teknisi.riwayat.index') }}"
                                    class="rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                    Hapus filter
                                </a>
                            @endif
                        </div>
                    </form>
                </section>
            @endif

            @if ($totalLogs === 0)
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-lg text-neutral">Belum ada riwayat perawatan.</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Setiap selesai memperbaiki perangkat, catat hasilnya di sini supaya jejak perawatannya tersimpan.
                    </p>
                    <a href="{{ route('teknisi.riwayat.create') }}"
                        class="mt-6 inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Catat perbaikan pertama
                    </a>
                </section>
            @elseif ($logs->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-14 text-center shadow-sm sm:rounded-lg">
                    <h2 class="font-semibold text-lg text-neutral">Tidak ada riwayat untuk perangkat ini.</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">Perangkat yang dipilih belum pernah dicatat perbaikannya.</p>
                    <a href="{{ route('teknisi.riwayat.index') }}"
                        class="mt-6 inline-flex items-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Tampilkan semua riwayat
                    </a>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    {{-- Layar kecil: kartu bertumpuk supaya hasil dan insiden tidak tersembunyi di balik scroll. --}}
                    <ul class="divide-y divide-neutral-200 sm:hidden">
                        @foreach ($logs as $log)
                            <li class="space-y-2 px-4 py-4 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-mono text-neutral-900">{{ $log->device->device_code }}</span>
                                    <span class="inline-flex items-center rounded-full px-3 py-1 font-mono text-xs {{ $kelasHasil[$log->result] ?? 'bg-neutral-100 text-neutral-700' }}">{{ $log->resultLabel() }}</span>
                                </div>
                                <p class="font-medium text-neutral-900">{{ $log->action }}</p>
                                <p class="whitespace-pre-line text-neutral-600">{{ $log->details }}</p>
                                <p class="text-neutral-600">
                                    {{ $log->performed_at->format('d-m-Y') }} · {{ $log->recorder->name }}
                                    @if ($log->incident)
                                        ·
                                        <a href="{{ route('teknisi.insiden.show', $log->incident) }}"
                                            class="rounded underline decoration-neutral-300 underline-offset-2 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                            {{ $log->incident->parameter }} #{{ $log->incident->id }}
                                        </a>
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="hidden overflow-x-auto sm:block">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Riwayat perawatan perangkat, pengerjaan terbaru di atas</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Tanggal</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Perangkat</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Pekerjaan</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Hasil</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Insiden</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Dicatat oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($logs as $log)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-neutral-700">{{ $log->performed_at->format('d-m-Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 font-mono text-sm text-neutral-900">{{ $log->device->device_code }}</td>
                                        <td class="min-w-[18rem] px-4 py-4 text-sm">
                                            <span class="block font-medium text-neutral-900">{{ $log->action }}</span>
                                            <span class="mt-1 block whitespace-pre-line text-neutral-600">{{ $log->details }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 font-mono text-xs {{ $kelasHasil[$log->result] ?? 'bg-neutral-100 text-neutral-700' }}">
                                                {{ $log->resultLabel() }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-neutral-700">
                                            @if ($log->incident)
                                                <a href="{{ route('teknisi.insiden.show', $log->incident) }}"
                                                    class="rounded underline decoration-neutral-300 underline-offset-2 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                    {{ $log->incident->parameter }} #{{ $log->incident->id }}
                                                </a>
                                            @else
                                                Tidak terkait
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-neutral-700">{{ $log->recorder->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($logs->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">{{ $logs->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
