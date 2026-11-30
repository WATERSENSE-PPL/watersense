<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">Surat Terbit</h1>
                <p class="mt-1 text-sm text-neutral-600">{{ $letters->total() }} surat diterbitkan ke pemilik usaha.</p>
            </div>
            <a href="{{ route('pengawas.pelanggaran.index') }}"
                class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                Rekap bulanan
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if ($letters->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path d="m3 7 9 6 9-6" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-lg text-neutral">Belum ada surat yang diterbitkan.</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Surat dibuat dari rekap pelanggaran satu bulan per usaha. Buka rekap bulanan, pilih bulan yang sudah berakhir, lalu tulis suratnya.
                    </p>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Daftar surat yang sudah diterbitkan, terbaru di atas</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Nomor</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Terbit</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Usaha</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Periode</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Jenis</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Perihal</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Dibaca pemilik</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($letters as $letter)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-sm font-medium text-neutral-900">
                                            <a href="{{ route('pengawas.surat.show', $letter) }}"
                                                class="rounded underline decoration-neutral-300 underline-offset-2 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                {{ $letter->letter_number }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $letter->created_at->format('d-m-Y') }}</td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">{{ $letter->business->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $letter->reportPeriod()?->label() ?? '-' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4"><x-jenis-surat :type="$letter->type" /></td>
                                        <td class="px-6 py-4 text-sm text-neutral-900">{{ $letter->subject }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">
                                            {{ $letter->read_at ? $letter->read_at->format('d-m-Y') : 'Belum' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($letters->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">{{ $letters->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
