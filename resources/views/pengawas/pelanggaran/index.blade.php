<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">Pelanggaran Baku Mutu</h1>
                <p class="mt-1 text-sm text-neutral-600">
                    {{ $incidents->total() }} pelanggaran tercatat. Pilih satu untuk menerbitkan surat ke pemilik usaha.
                </p>
            </div>
            <a href="{{ route('pengawas.surat.index') }}"
                class="inline-flex items-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                Surat terbit
            </a>
        </div>
    </x-slot>

    @php
        // Tingkat keparahan mengikuti enum kolom incidents.severity.
        $tingkatInsiden = [
            'warning' => ['label' => 'Peringatan', 'kelas' => 'bg-tertiary-100 text-tertiary-800'],
            'critical' => ['label' => 'Kritis', 'kelas' => 'bg-primary-700 text-white'],
        ];
        $format = fn ($angka) => $angka !== null ? number_format((float) $angka, 2, ',', '.') : 'Tidak ada';
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if ($incidents->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <path d="M22 4 12 14.01l-3-3" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-lg text-neutral">Belum ada pelanggaran baku mutu.</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Pelanggaran tercatat otomatis saat sensor membaca nilai di luar ambang batas. Setelah ada, surat dapat diterbitkan dari halaman ini.
                    </p>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Daftar pelanggaran baku mutu, terbaru di atas</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Usaha</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Perangkat</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Parameter</th>
                                    <th scope="col" class="px-4 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-600">Nilai</th>
                                    <th scope="col" class="px-4 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-600">Ambang batas</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Tingkat</th>
                                    <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Surat</th>
                                    <th scope="col" class="sticky right-0 bg-neutral-50 px-4 py-3"><span class="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($incidents as $incident)
                                    @php
                                        $tingkat = $tingkatInsiden[$incident->severity]
                                            ?? ['label' => ucfirst($incident->severity), 'kelas' => 'bg-neutral-100 text-neutral-700'];
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-4 text-sm font-medium text-neutral-900">{{ $incident->business->name }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 font-mono text-sm text-neutral-700">{{ $incident->device->device_code }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 font-mono text-sm text-neutral-700">{{ $incident->parameter }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right text-sm text-neutral-900">{{ $format($incident->value) }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right text-sm text-neutral-700">{{ $format($incident->threshold) }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 font-mono text-xs {{ $tingkat['kelas'] }}">{{ $tingkat['label'] }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-neutral-700">
                                            {{ $incident->warning_letters_count > 0 ? $incident->warning_letters_count.' terbit' : 'Belum ada' }}
                                        </td>
                                        <td class="sticky right-0 whitespace-nowrap bg-white px-4 py-4 text-right">
                                            <a href="{{ route('pengawas.surat.create', $incident) }}"
                                                class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                Terbitkan surat
                                                <span class="sr-only">untuk {{ $incident->business->name }}, parameter {{ $incident->parameter }}</span>
                                            </a>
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
