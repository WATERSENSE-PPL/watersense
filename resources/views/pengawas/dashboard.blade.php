<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Dashboard Pengawas Kawasan
        </h2>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-3xl border border-primary-100 bg-primary-50 p-5 sm:p-6">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">Ruang kerja pengawas</p>
                <h2 class="mt-2 text-xl font-bold text-neutral-900">Selamat datang, {{ auth()->user()->name }}</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-neutral-700">Kelola kepatuhan usaha, verifikasi data sensor, dan pantau tindak lanjut pengawasan dalam satu tempat.</p>
            </section>

            <section aria-label="Alur kerja pengawasan">
                <ol class="grid gap-4 md:grid-cols-3">
                    <li>
                        <article class="flex h-full flex-col rounded-3xl border border-neutral-200 bg-white p-5 shadow-sm">
                            <span class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">01 · Tinjau</span>
                            <h3 class="mt-3 text-base font-semibold text-neutral-900">Pelanggaran baku mutu</h3>
                            <p class="mt-1 min-h-[4.5rem] text-sm leading-6 text-neutral-600">Periksa rekap usaha dan tingkat keparahan pada periode laporan.</p>
                            <div class="mt-auto border-t border-neutral-100 pt-4">
                                <div aria-hidden="true" class="mb-2 min-h-9"></div>
                                <a href="{{ route('pengawas.pelanggaran.index') }}" class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-primary-700 px-3 text-sm font-semibold text-white transition hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                                    <span>Buka rekap pelanggaran</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    </li>
                    <li>
                        <article class="flex h-full flex-col rounded-3xl border border-neutral-200 bg-white p-5 shadow-sm">
                            <span class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">02 · Verifikasi</span>
                            <h3 class="mt-3 text-base font-semibold text-neutral-900">Histori data sensor</h3>
                            <p class="mt-1 min-h-[4.5rem] text-sm leading-6 text-neutral-600">Tinjau pembacaan sensor dan status mutu sebagai dasar verifikasi.</p>
                            <div class="mt-auto border-t border-neutral-100 pt-4">
                                <div aria-hidden="true" class="mb-2 min-h-9"></div>
                                <a href="{{ route('pengawas.histori-data') }}" class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-primary-700 px-3 text-sm font-semibold text-white transition hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                                    <span>Buka histori sensor</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    </li>
                    <li>
                        <article class="flex h-full flex-col rounded-3xl border border-neutral-200 bg-white p-5 shadow-sm">
                            <span class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-800">03 · Tindak lanjut</span>
                            <h3 class="mt-3 text-base font-semibold text-neutral-900">Surat pengawasan</h3>
                            <p class="mt-1 min-h-[4.5rem] text-sm leading-6 text-neutral-600">Terbitkan surat terkait pelanggaran dan pantau status tindak lanjutnya.</p>
                            <div class="mt-auto border-t border-neutral-100 pt-4">
                                <ul class="mb-2 min-h-9">
                                    <li>
                                        <a href="{{ route('pengawas.surat.index') }}" class="flex min-h-9 items-center gap-2 rounded-lg px-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                                            <span aria-hidden="true" class="text-primary-700">→</span>
                                            Lihat surat terbit
                                        </a>
                                    </li>
                                </ul>
                                <a href="{{ route('pengawas.pelanggaran.index') }}" class="flex min-h-11 items-center justify-between gap-2 rounded-xl bg-primary-700 px-3 text-sm font-semibold text-white transition hover:bg-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                                    <span>Terbitkan surat</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    </li>
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>