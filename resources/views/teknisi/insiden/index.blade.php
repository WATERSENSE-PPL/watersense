<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-neutral leading-tight">
                    Insiden Anomali
                </h2>
                <p class="mt-1 text-sm text-neutral-500">
                    {{ $incidents->total() }} insiden tercatat
                </p>
            </div>
        </div>
    </x-slot>

    @php
        // Status mengikuti enum kolom incidents.status (WAT-6).
        $statusInsiden = [
            'open' => ['label' => 'Terbuka', 'kelas' => 'bg-neutral-100 text-neutral-700', 'titik' => 'bg-neutral-400'],
            'acknowledged' => ['label' => 'Dikonfirmasi', 'kelas' => 'bg-primary-100 text-primary-800', 'titik' => 'bg-primary-700'],
            'in_progress' => ['label' => 'Dikerjakan', 'kelas' => 'bg-tertiary-100 text-tertiary-800', 'titik' => 'bg-tertiary-600'],
            'resolved' => ['label' => 'Selesai', 'kelas' => 'bg-secondary-100 text-secondary-800', 'titik' => 'bg-secondary-600'],
        ];

        // Tingkat keparahan mengikuti enum kolom incidents.severity (WAT-6).
        $tingkatInsiden = [
            'warning' => ['label' => 'Peringatan', 'kelas' => 'bg-tertiary-100 text-tertiary-800'],
            'critical' => ['label' => 'Kritis', 'kelas' => 'bg-primary-700 text-white'],
        ];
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

            @if ($incidents->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                            <path d="M12 9v4M12 17h.01" />
                        </svg>
                    </span>
                    <h3 class="mt-4 font-semibold text-lg text-neutral">Belum ada insiden anomali.</h3>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Insiden muncul otomatis saat sensor mendeteksi pembacaan di luar ambang batas.
                    </p>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Daftar insiden anomali, terbaru di atas</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Perangkat</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Bak</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Usaha</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Parameter</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Nilai</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Ambang Batas</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Tingkat</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($incidents as $incident)
                                    @php
                                        $status = $statusInsiden[$incident->status]
                                            ?? ['label' => ucfirst($incident->status), 'kelas' => 'bg-neutral-100 text-neutral-700', 'titik' => 'bg-neutral-400'];
                                        $tingkat = $tingkatInsiden[$incident->severity]
                                            ?? ['label' => ucfirst($incident->severity), 'kelas' => 'bg-neutral-100 text-neutral-700'];
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm font-medium text-neutral-900">
                                            <a href="{{ route('teknisi.insiden.show', $incident) }}"
                                                class="rounded underline decoration-neutral-300 underline-offset-2 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                {{ $incident->device->device_code }}
                                            </a>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">
                                            @if ($incident->device?->tank)
                                                <span class="font-medium">{{ $incident->device->tank->name }}</span>
                                                <span class="block font-mono text-xs text-neutral-500">{{ $incident->device->tank->code }}</span>
                                            @else
                                                <span class="text-neutral-500">Belum dipasang ke bak</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">{{ $incident->business->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm text-neutral-700">{{ $incident->parameter }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $incident->value }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $incident->threshold ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 font-mono text-xs {{ $tingkat['kelas'] }}">
                                                {{ $tingkat['label'] }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-xs {{ $status['kelas'] }}">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $status['titik'] }}" aria-hidden="true"></span>
                                                {{ $status['label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($incidents->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">{{ $incidents->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
