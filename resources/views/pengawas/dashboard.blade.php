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

            <a href="{{ route('pengawas.histori-data') }}"
                class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                Buka Histori Data Sensor
            </a>
        </div>
    </div>
</x-app-layout>