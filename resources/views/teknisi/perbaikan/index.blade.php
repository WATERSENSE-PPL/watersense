<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">
                    Pengajuan Jadwal Perbaikan
                </h1>
                <p class="mt-1 text-sm text-neutral-600">
                    Daftar pengajuan jadwal perbaikan perangkat yang dikirim ke pelaku usaha (WAT-22).
                </p>
            </div>

            <a href="{{ route('teknisi.inventaris.index') }}"
                class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                Inventaris Perangkat
            </a>
        </div>
    </x-slot>

    @php
        $kelasApproval = [
            \App\Models\Maintenance::APPROVAL_PENDING => 'bg-amber-100 text-amber-900 ring-amber-300',
            \App\Models\Maintenance::APPROVAL_APPROVED => 'bg-emerald-100 text-emerald-800 ring-emerald-300',
            \App\Models\Maintenance::APPROVAL_REJECTED => 'bg-red-100 text-red-700 ring-red-300',
        ];
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="flex items-center gap-3 rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <path d="M22 4 12 14.01l-3-3" />
                    </svg>
                    {{ session('status') }}
                </div>
            @endif

            @if ($repairs->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <h2 class="font-semibold text-lg text-neutral">Belum ada pengajuan jadwal perbaikan</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Ajukan jadwal perbaikan melalui halaman Inventaris Perangkat untuk perangkat berstatus Perlu Ditinjau.
                    </p>
                    <a href="{{ route('teknisi.inventaris.index') }}"
                        class="mt-6 inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Buka Inventaris Perangkat
                    </a>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <ul class="divide-y divide-neutral-200 sm:hidden">
                        @foreach ($repairs as $repair)
                            <li class="space-y-2 px-4 py-4 text-sm">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-mono font-medium text-neutral-900">{{ $repair->device?->device_code ?? '—' }}</p>
                                        <p class="text-neutral-700">{{ $repair->device?->business?->name ?? '—' }}</p>
                                    </div>
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $kelasApproval[$repair->approval_status] ?? 'bg-neutral-100 text-neutral-700 ring-neutral-300' }}">
                                        {{ $repair->approvalLabel() }}
                                    </span>
                                </div>
                                <p class="text-xs text-neutral-600">
                                    Bak: {{ $repair->tank?->name ?? 'Belum ditentukan' }}
                                    · Pelaku Usaha: {{ $repair->device?->business?->owner?->name ?? '—' }}
                                </p>
                                <p class="text-xs text-neutral-700">
                                    Jadwal: {{ $repair->scheduled_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}
                                    @if ($repair->end_at)
                                        – {{ $repair->end_at->timezone(config('app.timezone'))->format('H:i') }}
                                    @endif
                                </p>
                                <p class="whitespace-pre-line text-neutral-600">{{ $repair->notes ?? '—' }}</p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="hidden overflow-x-auto sm:block">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <caption class="sr-only">Daftar pengajuan jadwal perbaikan perangkat</caption>
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Perangkat</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Bak Pemasangan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Usaha &amp; Pelaku Usaha</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Jadwal Perbaikan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Catatan Teknisi</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Status Persetujuan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($repairs as $repair)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span class="block font-mono font-medium text-neutral-900">{{ $repair->device?->device_code ?? '—' }}</span>
                                            <span class="block text-xs text-neutral-500">{{ $repair->device?->name ?? '—' }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">
                                            @if ($repair->tank)
                                                <span class="block font-medium text-neutral-900">{{ $repair->tank->name }}</span>
                                                @if ($repair->tank->code)
                                                    <span class="block font-mono text-xs text-neutral-500">{{ $repair->tank->code }}</span>
                                                @endif
                                            @else
                                                <span class="text-neutral-500">Belum ditentukan</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-neutral-700">
                                            <span class="block font-medium text-neutral-900">{{ $repair->device?->business?->name ?? '—' }}</span>
                                            <span class="block text-xs text-neutral-500">{{ $repair->device?->business?->owner?->name ?? '—' }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">
                                            <span class="block font-medium text-neutral-900">
                                                {{ $repair->scheduled_at->timezone(config('app.timezone'))->format('d-m-Y') }}
                                            </span>
                                            <span class="block font-mono text-xs text-neutral-500">
                                                {{ $repair->scheduled_at->timezone(config('app.timezone'))->format('H:i') }}
                                                @if ($repair->end_at)
                                                    – {{ $repair->end_at->timezone(config('app.timezone'))->format('H:i') }}
                                                @endif
                                            </span>
                                        </td>
                                        <td class="max-w-xs px-6 py-4 text-sm text-neutral-700">
                                            <span class="line-clamp-3 whitespace-pre-line">{{ $repair->notes ?? '—' }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $kelasApproval[$repair->approval_status] ?? 'bg-neutral-100 text-neutral-700 ring-neutral-300' }}">
                                                {{ $repair->approvalLabel() }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($repairs->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">{{ $repairs->links() }}</div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
