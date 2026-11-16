<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Dashboard Pengawas Kawasan
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                Halo, {{ auth()->user()->name }}!
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('pengawas.pelanggaran.index') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    Terbitkan Surat Pelanggaran
                </a>
                <a href="{{ route('pengawas.surat.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    Surat Terbit
                </a>
                <a href="{{ route('pengawas.histori-data') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    Histori Data Sensor
                </a>
            </div>
        </div>
    </div>
</x-app-layout>