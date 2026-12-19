<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">
                    Persetujuan Jadwal Perbaikan
                </h1>
                <p class="mt-1 text-sm text-neutral-600">
                    Daftar pengajuan jadwal perbaikan perangkat dari teknisi untuk usaha Anda.
                </p>
            </div>

            <a href="{{ route('usaha.dashboard') }}"
                class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                Kembali ke Beranda
            </a>
        </div>
    </x-slot>

    @php
        $timezone = config('app.timezone', 'Asia/Jakarta');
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

            @if ($repairs->total() === 0)
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-16 text-center shadow-sm sm:rounded-lg">
                    <h2 class="font-semibold text-lg text-neutral">Belum ada pengajuan jadwal perbaikan</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">
                        Jika teknisi operasional mengajukan jadwal perbaikan untuk perangkat di usaha Anda, pengajuannya akan muncul di halaman ini.
                    </p>
                </section>
            @else
                <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                    <ul class="divide-y divide-neutral-200 sm:hidden">
                        @foreach ($repairs as $repair)
                            <li class="space-y-3 px-4 py-4 text-sm">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-mono font-medium text-neutral-900">{{ $repair->device?->device_code ?? '—' }}</p>
                                        <p class="text-neutral-700">{{ $repair->device?->name ?? '—' }}</p>
                                    </div>
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $repair->repairStageBadgeClass() }}">
                                        {{ $repair->repairStageLabel() }}
                                    </span>
                                </div>

                                <dl class="space-y-1 text-xs text-neutral-600">
                                    <div>
                                        <span class="font-semibold text-neutral-800">Bak:</span>
                                        {{ $repair->tank?->name ?? 'Belum ditentukan' }}
                                    </div>
                                    <div>
                                        <span class="font-semibold text-neutral-800">Teknisi:</span>
                                        {{ $repair->creator?->name ?? '—' }}
                                    </div>
                                    <div>
                                        <span class="font-semibold text-neutral-800">Jadwal:</span>
                                        {{ $repair->scheduled_at->timezone($timezone)->format('d-m-Y H:i') }}
                                        @if ($repair->end_at)
                                            – {{ $repair->end_at->timezone($timezone)->format('H:i') }}
                                        @endif
                                    </div>
                                    @if ($repair->proposed_scheduled_at && $repair->approval_status === \App\Models\Maintenance::APPROVAL_RESCHEDULE_PROPOSED)
                                        <div class="font-medium text-sky-900">
                                            Usulan Anda: {{ $repair->proposed_scheduled_at->timezone($timezone)->format('d-m-Y H:i') }}
                                            @if ($repair->proposed_end_at)
                                                – {{ $repair->proposed_end_at->timezone($timezone)->format('H:i') }}
                                            @endif
                                        </div>
                                    @endif
                                    <div>
                                        <span class="font-semibold text-neutral-800">Masalah:</span>
                                        <span class="whitespace-pre-line">{{ $repair->notes ?? '—' }}</span>
                                    </div>
                                </dl>

                                <div>
                                    <a href="{{ route('usaha.perbaikan.show', $repair) }}"
                                        class="inline-flex items-center rounded-lg bg-primary-700 px-3 py-2 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800">
                                        {{ $repair->approval_status === \App\Models\Maintenance::APPROVAL_PENDING ? 'Proses Pengajuan' : 'Lihat Detail' }}
                                    </a>
                                </div>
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
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Teknisi</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Masalah / Catatan</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Jadwal</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 bg-white">
                                @foreach ($repairs as $repair)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span class="block font-mono font-medium text-neutral-900">{{ $repair->device?->device_code ?? '—' }}</span>
                                            <span class="block text-xs text-neutral-500">{{ $repair->device?->name ?? '—' }}</span>
                                            <span class="block text-xs text-neutral-500">{{ $repair->device?->business?->name ?? '' }}</span>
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
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">
                                            {{ $repair->creator?->name ?? '—' }}
                                        </td>
                                        <td class="max-w-xs px-6 py-4 text-sm text-neutral-700">
                                            <span class="line-clamp-3 whitespace-pre-line">{{ $repair->notes ?? '—' }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">
                                            <span class="block font-medium text-neutral-900">
                                                {{ $repair->scheduled_at->timezone($timezone)->format('d-m-Y') }}
                                            </span>
                                            <span class="block font-mono text-xs text-neutral-500">
                                                {{ $repair->scheduled_at->timezone($timezone)->format('H:i') }}
                                                @if ($repair->end_at)
                                                    – {{ $repair->end_at->timezone($timezone)->format('H:i') }}
                                                @endif
                                            </span>
                                            @if ($repair->proposed_scheduled_at && $repair->approval_status === \App\Models\Maintenance::APPROVAL_RESCHEDULE_PROPOSED)
                                                <span class="mt-1 block font-mono text-xs font-medium text-sky-900">
                                                    Usulan: {{ $repair->proposed_scheduled_at->timezone($timezone)->format('d-m-Y H:i') }}
                                                    @if ($repair->proposed_end_at)
                                                        – {{ $repair->proposed_end_at->timezone($timezone)->format('H:i') }}
                                                    @endif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $repair->repairStageBadgeClass() }}">
                                                {{ $repair->repairStageLabel() }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                                            <a href="{{ route('usaha.perbaikan.show', $repair) }}"
                                                class="inline-flex items-center rounded-lg {{ $repair->approval_status === \App\Models\Maintenance::APPROVAL_PENDING ? 'bg-primary-700 text-white hover:bg-primary-800' : 'border border-neutral-300 text-neutral-700 hover:bg-neutral-100' }} px-3 py-1.5 font-mono text-xs font-semibold uppercase tracking-widest transition">
                                                {{ $repair->approval_status === \App\Models\Maintenance::APPROVAL_PENDING ? 'Proses' : 'Detail' }}
                                            </a>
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
