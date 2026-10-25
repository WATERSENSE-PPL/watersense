<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            {{ $judul }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <p class="text-neutral-600">{{ $deskripsi }}</p>

                <p class="mt-4 rounded-lg bg-neutral-100 px-4 py-3 font-mono text-xs text-neutral-500">
                    Fitur ini sedang dalam pengembangan.
                </p>

                <a href="{{ route('teknisi.dashboard') }}"
                    class="mt-6 inline-flex items-center justify-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    Kembali ke dashboard
                </a>
            </div>
        </div>
    </div>
</x-app-layout>