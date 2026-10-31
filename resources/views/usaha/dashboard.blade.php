@php
    $unreadCount = auth()->user()->unreadNotifications()->count();
    $recentNotifications = auth()->user()->notifications()->latest()->limit(4)->get();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-neutral">Dashboard Pelaku Usaha</h2>
                <p class="mt-1 text-sm text-neutral-500">Pantau pemberitahuan kondisi kualitas air usaha Anda.</p>
            </div>
            <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800">
                Notifikasi
                @if ($unreadCount)
                    <span class="rounded-full bg-white px-2 py-0.5 text-primary-800">{{ $unreadCount }}</span>
                @endif
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="flex flex-col gap-5 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wider text-primary-700">Ringkasan kualitas air</p>
                        <h1 class="mt-2 text-2xl font-bold text-neutral">Halo, {{ auth()->user()->name }}</h1>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-neutral-500">Kami akan memberi tahu Anda jika data sensor menunjukkan kondisi di luar batas normal agar tindakan pencegahan dapat segera dilakukan.</p>
                    </div>
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700" aria-hidden="true">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                    </div>
                </div>
            </section>

            <section class="grid gap-6 md:grid-cols-2">
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-neutral-500">Notifikasi belum dibaca</p>
                    <p class="mt-2 text-3xl font-bold text-neutral">{{ $unreadCount }}</p>
                    <p class="mt-2 text-sm text-neutral-500">Pemberitahuan anomali yang perlu Anda tinjau.</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-neutral-500">Tindakan yang disarankan</p>
                    <p class="mt-2 text-base font-semibold text-neutral">Periksa parameter dan nilai yang dilaporkan</p>
                    <p class="mt-2 text-sm text-neutral-500">Jika kondisi berlanjut, hubungi teknisi untuk pemeriksaan lebih lanjut.</p>
                </div>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-5">
                    <div>
                        <h2 class="font-semibold text-neutral">Pemberitahuan terbaru</h2>
                        <p class="mt-1 text-sm text-neutral-500">Informasi kondisi anomali dari perangkat terdaftar.</p>
                    </div>
                    <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-primary-700 hover:text-primary-800">Lihat semua</a>
                </div>

                @if ($recentNotifications->isEmpty())
                    <div class="px-6 py-10 text-center">
                        <p class="font-medium text-neutral">Belum ada pemberitahuan</p>
                        <p class="mt-1 text-sm text-neutral-500">Notifikasi akan muncul di sini jika sistem mendeteksi pembacaan sensor di luar batas normal.</p>
                    </div>
                @else
                    <ul class="divide-y divide-gray-200">
                        @foreach ($recentNotifications as $notification)
                            @php
                                $severity = $notification->data['severity'] ?? 'warning';
                                $parameter = strtoupper($notification->data['parameter'] ?? 'parameter');
                            @endphp
                            <li class="flex flex-col gap-3 px-6 py-5 sm:flex-row sm:items-start sm:justify-between {{ $notification->read_at ? '' : 'bg-primary-50/40' }}">
                                <div class="flex gap-3">
                                    <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $severity === 'critical' ? 'bg-red-600' : 'bg-amber-500' }}"></span>
                                    <div>
                                        <p class="font-semibold text-neutral">{{ $severity === 'critical' ? 'Anomali kritis' : 'Peringatan anomali' }} — {{ $parameter }}: {{ $notification->data['value'] ?? '—' }}</p>
                                        <p class="mt-1 text-sm text-neutral-500">{{ $notification->data['message'] ?? 'Sistem mendeteksi pembacaan di luar batas normal.' }}</p>
                                    </div>
                                </div>
                                <time class="whitespace-nowrap text-xs text-neutral-500">{{ $notification->created_at->format('d M Y, H:i') }}</time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>