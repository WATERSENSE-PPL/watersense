<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-neutral leading-tight">Detail Surat</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ route('pengawas.surat.index') }}"
                class="inline-flex items-center gap-1.5 rounded px-4 font-mono sm:px-0 text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Surat terbit
            </a>

            @if (session('status'))
                <div class="flex items-center gap-3 rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <path d="M22 4 12 14.01l-3-3" />
                    </svg>
                    {{ session('status') }}
                </div>
            @endif

            <x-surat :letter="$letter" :show-read-status="true" />
        </div>
    </div>
</x-app-layout>
