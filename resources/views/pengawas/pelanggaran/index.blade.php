<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">Pelanggaran Baku Mutu</h1>
                <p class="mt-1 text-sm text-neutral-600">
                    {{ $businesses->total() }} usaha melanggar pada {{ $period->label() }}. Surat dibuat dari rekap satu bulan, satu surat per usaha.
                </p>
            </div>
            <a href="{{ route('pengawas.surat.index') }}"
                class="inline-flex items-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                Surat terbit
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <form method="GET" action="{{ route('pengawas.pelanggaran.index') }}" class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="bulan" class="block font-mono text-sm font-medium text-neutral-700">Bulan laporan</label>
                            <select id="bulan" name="bulan"
                                class="mt-1 block w-56 rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                @foreach ($periods as $pilihan)
                                    <option value="{{ $pilihan->key() }}" @selected($pilihan->key() === $period->key())>{{ $pilihan->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            class="inline-flex items-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Tampilkan
                        </button>
                    </form>
                    <dl>
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-600">Jangka waktu</dt>
                        <dd class="mt-1 text-sm font-medium text-neutral-900">{{ $period->rangeLabel() }}</dd>
                    </dl>
                </div>
                <p class="mt-4 text-sm text-neutral-600">
                    Jumlah termasuk pelanggaran lama yang belum ditandai selesai, dan bulannya mengikuti waktu insiden tercatat.
                </p>
                @if ($currentCount > 0)
                    <p class="mt-4 rounded-lg bg-neutral-50 px-4 py-3 text-sm text-neutral-700" role="note">
                        {{ $currentCount }} usaha melanggar pada bulan berjalan ({{ $currentPeriod->label() }}). Pelanggarannya bisa disurati mulai {{ $currentPeriod->opensOn() }}.
                    </p>
                @endif
            </section>

            @if ($businesses->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                            <path d="M22 4 12 14.01l-3-3" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-lg text-neutral">Tidak ada pelanggaran pada {{ $period->label() }}.</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Pelanggaran tercatat otomatis saat sensor membaca nilai di luar ambang batas. Pilih bulan lain untuk melihat rekapnya.
                    </p>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Rekap pelanggaran per usaha, {{ $period->rangeLabel() }}</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Usaha</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Kawasan</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-600">Pelanggaran</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-600">Kritis</th>
                                    <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-600">Surat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($businesses as $business)
                                    @php
                                        $surat = $business->warningLetters->first();
                                    @endphp
                                    <tr>
                                        <th scope="row" class="px-6 py-4 text-left text-sm font-medium text-neutral-900">{{ $business->name }}</th>
                                        <td class="px-6 py-4 text-sm text-neutral-700">{{ $business->area?->name ?? '-' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-neutral-900">{{ $business->violations_count }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-neutral-900">{{ $business->critical_count }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            @if ($surat)
                                                <a href="{{ route('pengawas.surat.show', $surat) }}"
                                                    class="rounded text-neutral-700 underline decoration-neutral-300 underline-offset-2 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                    Sudah terbit
                                                    <span class="sr-only">, buka surat untuk {{ $business->name }}</span>
                                                </a>
                                            @else
                                                <a href="{{ route('pengawas.surat.create', ['business' => $business, 'period' => $period->key()]) }}"
                                                    class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                    Terbitkan surat
                                                    <span class="sr-only">untuk {{ $business->name }}, {{ $period->label() }}</span>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($businesses->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">{{ $businesses->appends(['bulan' => $period->key()])->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
