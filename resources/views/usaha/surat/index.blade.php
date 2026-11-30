<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-semibold text-xl text-neutral leading-tight">Surat dari Pengawas</h1>
            <p class="mt-1 text-sm text-neutral-600">Surat peringatan dan rekomendasi untuk usaha Anda.</p>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if ($letters->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path d="m3 7 9 6 9-6" />
                        </svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-lg text-neutral">Belum ada surat dari pengawas.</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Jika pengawas kawasan menerbitkan surat peringatan atau rekomendasi untuk usaha Anda, suratnya muncul di sini dan di Notifikasi.
                    </p>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <ul class="divide-y divide-neutral-200">
                        @foreach ($letters as $letter)
                            @php
                                $period = $letter->reportPeriod();
                            @endphp
                            <li>
                                <a href="{{ route('usaha.surat.show', $letter) }}"
                                    class="flex flex-col gap-2 px-6 py-5 transition hover:bg-neutral-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500 sm:flex-row sm:items-start sm:justify-between {{ $letter->read_at ? '' : 'bg-primary-50' }}">
                                    <span class="min-w-0">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <x-jenis-surat :type="$letter->type" />
                                            @unless ($letter->read_at)
                                                <span class="rounded-full bg-primary-700 px-2.5 py-0.5 font-mono text-xs text-white">Belum dibaca</span>
                                            @endunless
                                        </span>
                                        <span class="mt-2 block font-semibold text-neutral-900">{{ $letter->subject }}</span>
                                        <span class="mt-1 block text-sm text-neutral-600">
                                            {{ $letter->business->name }} · {{ $period ? 'Laporan '.$period->label() : 'parameter '.$letter->incident->parameter }}
                                        </span>
                                    </span>
                                    <span class="shrink-0 text-sm text-neutral-600 sm:text-right">
                                        <span class="block font-mono text-xs">{{ $letter->letter_number }}</span>
                                        <time datetime="{{ $letter->created_at->toIso8601String() }}" class="mt-1 block">{{ $letter->created_at->format('d-m-Y') }}</time>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($letters->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">{{ $letters->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
