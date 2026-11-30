<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Dashboard Pengawas Kawasan
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="rounded-xl border border-primary-100 bg-primary-50 p-6">
                <p class="text-xs font-semibold uppercase tracking-widest text-primary-800">Ruang kerja pengawas</p>
                <h2 class="mt-2 text-xl font-bold text-neutral-900">Halo, {{ auth()->user()->name }}</h2>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-neutral-700">Tinjau pelanggaran, cocokkan dengan histori sensor, lalu terbitkan dan pantau tindak lanjut surat.</p>
            </div>

            <ol class="mt-6 grid gap-4 md:grid-cols-3">
                <li>
                    <a href="{{ route('pengawas.pelanggaran.index') }}" class="block h-full rounded-xl border border-neutral-200 bg-white p-5 shadow-sm transition hover:border-primary-300 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        <span class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">01 · Tinjau</span>
                        <h3 class="mt-3 font-semibold text-neutral-900">Pelanggaran baku mutu</h3>
                        <p class="mt-1 text-sm leading-6 text-neutral-600">Periksa rekap usaha dan tingkat keparahan untuk periode laporan.</p>
                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary-800">Buka rekap <span aria-hidden="true">→</span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengawas.histori-data') }}" class="block h-full rounded-xl border border-neutral-200 bg-white p-5 shadow-sm transition hover:border-primary-300 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        <span class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">02 · Verifikasi</span>
                        <h3 class="mt-3 font-semibold text-neutral-900">Histori data sensor</h3>
                        <p class="mt-1 text-sm leading-6 text-neutral-600">Lihat pembacaan dan status mutu sebelum menentukan tindak lanjut.</p>
                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary-800">Buka histori <span aria-hidden="true">→</span></span>
                    </a>
                </li>
                <li>
                    <div class="flex h-full flex-col rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <span class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">03 · Tindak lanjut</span>
                        <h3 class="mt-3 font-semibold text-neutral-900">Surat pengawas</h3>
                        <p class="mt-1 flex-1 text-sm leading-6 text-neutral-600">Terbitkan surat untuk pelanggaran dan pantau surat yang sudah dikirim.</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('pengawas.pelanggaran.index') }}" class="inline-flex min-h-10 items-center rounded-lg bg-primary-700 px-3 text-sm font-semibold text-white transition hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Terbitkan</a>
                            <a href="{{ route('pengawas.surat.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-neutral-300 px-3 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">Surat terbit</a>
                        </div>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</x-app-layout>