<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Histori Perbandingan Pengukuran Antar Bak
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                <form method="GET" action="{{ route('pengawas.histori-data') }}" class="grid gap-4 md:grid-cols-4 md:items-end">
                    <div>
                        <label for="business_id" class="block text-sm font-medium text-neutral-700">Usaha / UMKM</label>
                        <select id="business_id" name="business_id" class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Semua usaha di kawasan</option>
                            @foreach ($businesses as $business)
                                <option value="{{ $business->id }}" @selected((string) ($filters['business_id'] ?? '') === (string) $business->id)>{{ $business->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="from" class="block text-sm font-medium text-neutral-700">Dari tanggal</label>
                        <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}"
                            class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div>
                        <label for="to" class="block text-sm font-medium text-neutral-700">Sampai tanggal</label>
                        <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}"
                            class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white hover:bg-primary-800">
                            Filter
                        </button>
                        <a href="{{ route('pengawas.histori-data') }}" class="rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral hover:bg-neutral-100">
                            Hapus filter
                        </a>
                    </div>
                    @error('business_id') <p class="text-sm text-red-600 md:col-span-4">{{ $message }}</p> @enderror
                    @error('from') <p class="text-sm text-red-600 md:col-span-4">{{ $message }}</p> @enderror
                    @error('to') <p class="text-sm text-red-600 md:col-span-4">{{ $message }}</p> @enderror
                </form>
            </section>

            <p class="text-sm text-neutral-600">
                Status indikator memakai ambang aplikasi untuk pH, kekeruhan, dan TDS; ini bukan penetapan kepatuhan hukum. Ambang EC dan suhu belum dikonfigurasi. Satuan EC mengikuti nilai yang dikirim perangkat.
            </p>

            @forelse ($readingDates as $dateRow)
                @php
                    $date = $dateRow->reading_date;
                    $dailyReadings = $readingsByDate->get($date, collect());
                @endphp
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-neutral-200 px-6 py-4">
                        <h3 class="font-semibold text-neutral-900">
                            Pengukuran tanggal {{ \Illuminate\Support\Carbon::parse($date)->format('d-m-Y') }}
                        </h3>
                        <p class="mt-1 text-sm text-neutral-600">Menampilkan pembacaan sensor terakhir dari setiap bak pada tanggal ini. Waktu ditampilkan dalam WIB.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Usaha</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Bak</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Perangkat</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Waktu Perekaman</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-500">pH</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-500">Kekeruhan (NTU)</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-500">TDS (ppm)</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-500">Suhu (°C)</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-500">EC</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Status indikator</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($dailyReadings as $reading)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $reading->device->tank->business->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $reading->device->tank->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm text-neutral-700">{{ $reading->device->device_code }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $reading->recorded_at->copy()->timezone(config('app.timezone'))->format('H:i T') }}</td>
                                        @foreach (['ph', 'turbidity', 'tds', 'temperature'] as $kolom)
                                            <td class="whitespace-nowrap px-6 py-4 text-right font-mono text-sm text-neutral-900">
                                                {{ $reading->{$kolom} !== null ? number_format((float) $reading->{$kolom}, 2, ',', '.') : '—' }}
                                            </td>
                                        @endforeach
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-mono text-sm text-neutral-900">
                                            {{ $reading->ec !== null ? number_format((float) $reading->ec, 2, ',', '.') : '—' }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            @php($assessment = $qualityAssessments->get($reading->id))
                                            @if ($assessment?->hasData())
                                                <x-status-mutu :status="$assessment->status" />
                                            @else
                                                <span class="rounded-full bg-neutral-100 px-3 py-1 font-mono text-xs text-neutral-700">Tidak dinilai</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @empty
                <section class="rounded-lg bg-white px-6 py-10 text-center text-sm text-neutral-500 shadow-sm sm:rounded-lg">
                    @if ($filters['business_id'] ?? null)
                        Tidak ada data sensor untuk usaha dan periode yang dipilih.
                    @else
                        Belum ada data sensor pada bak di kawasan yang ditugaskan untuk periode ini.
                    @endif
                </section>
            @endforelse
            @if ($readingDates->hasPages())
                <div class="rounded-lg bg-white px-6 py-4 shadow-sm sm:rounded-lg">{{ $readingDates->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
