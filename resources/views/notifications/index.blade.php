<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold leading-tight text-neutral">Notifikasi</h1>
                <p class="mt-1 text-sm text-neutral-600">{{ auth()->user()->role === \App\Enums\Role::TeknisiOperasional ? 'Peringatan anomali dan pengingat jadwal perawatan bak.' : 'Peringatan anomali kualitas air dan surat dari pengawas kawasan.' }}</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-neutral-300 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between rounded-lg bg-white p-5 shadow-sm">
                <div>
                    <p class="text-sm text-neutral-500">Belum dibaca</p>
                    <p class="mt-1 text-2xl font-bold text-neutral">{{ $unreadCount }}</p>
                </div>
                <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-primary-700 hover:text-primary-800">Kembali ke dashboard</a>
            </div>

            <div class="overflow-hidden rounded-lg bg-white shadow-sm">
                @if ($notifications->isEmpty())
                    <div class="px-6 py-14 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-primary-50 text-primary-700" aria-hidden="true">
                            <svg aria-hidden="true" focusable="false" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                                <path d="M10 21h4" />
                            </svg>
                        </span>
                        <h2 class="mt-4 text-lg font-semibold text-neutral">Belum ada notifikasi</h2>
                        <p class="mx-auto mt-2 max-w-lg text-sm text-neutral-500">Jika sensor mendeteksi kondisi anomali pada usaha Anda, peringatannya akan muncul di halaman ini.</p>
                    </div>
                @else
                    <ul class="divide-y divide-neutral-200">
                        @foreach ($notifications as $notification)
                            @php
                                $severity = $notification->data['severity'] ?? 'warning';
                                $isCritical = $severity === 'critical';
                                $severityClasses = $isCritical
                                    ? 'bg-red-100 text-red-800'
                                    : 'bg-amber-100 text-amber-800';
                                $parameter = strtoupper($notification->data['parameter'] ?? 'parameter');
                                $isLetter = isset($notification->data['letter_id']);
                                $letterType = $notification->data['letter_type'] ?? 'warning';
                                $isReminder = isset($notification->data['maintenance_id']);
                                $title = match (true) {
                                    $isReminder => 'Pengingat perawatan',
                                    $isLetter => 'Surat dari pengawas',
                                    $isCritical => 'Anomali kritis',
                                    default => 'Peringatan anomali',
                                };
                            @endphp
                            <li class="flex flex-col gap-5 p-6 sm:flex-row sm:items-start sm:justify-between {{ $notification->read_at ? '' : 'bg-primary-50/40' }}">
                                <div class="flex gap-4">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full {{ $isLetter || $isReminder ? 'bg-primary-100 text-primary-800' : $severityClasses }}">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            @if ($isReminder)
                                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                                <path d="M16 2v4M8 2v4M3 10h18M12 14v3l2 1" />
                                            @elseif ($isLetter)
                                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                                <path d="m3 7 9 6 9-6" />
                                            @else
                                                <path d="M10.3 3.9 1.8 18.1A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.9L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                                                <path d="M12 9v4m0 4h.01" />
                                            @endif
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="font-semibold text-neutral">{{ $title }}</h2>
                                            @if ($isReminder)
                                                {{-- Pengingat tidak punya tingkat keparahan. --}}
                                            @elseif ($isLetter)
                                                <x-jenis-surat :type="$letterType" class="!px-2.5 !py-0.5 !font-sans !text-xs !font-semibold" />
                                            @else
                                                <x-severity-badge :severity="$severity" class="!px-2.5 !py-0.5 !text-xs" />
                                            @endif
                                            @unless ($notification->read_at)
                                                <span class="rounded-full bg-primary-100 px-2.5 py-0.5 text-xs font-semibold text-primary-800">BARU</span>
                                            @endunless
                                        </div>
                                        @if ($isReminder)
                                            <p class="mt-2 text-sm font-semibold text-neutral-900">{{ $notification->data['title'] ?? 'Jadwal perawatan' }}</p>
                                            @if (($notification->data['maintenance_type'] ?? null) === 'repair' && ! empty($notification->data['stage_label']))
                                                <p class="mt-1 text-xs font-semibold text-primary-800">{{ $notification->data['stage_label'] }}</p>
                                            @endif
                                            <p class="mt-1 text-sm leading-6 text-neutral-600">{{ $notification->data['message'] }}</p>
                                            <a href="{{ $notification->data['url'] ?? route('teknisi.jadwal-pembersihan.index') }}"
                                                class="mt-3 inline-flex items-center rounded-lg bg-primary-700 px-3 py-2 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                {{ $notification->data['action_label'] ?? 'Lihat jadwal' }}
                                            </a>
                                        @elseif ($isLetter)
                                            <p class="mt-2 text-sm font-semibold text-neutral-900">{{ $notification->data['subject'] ?? 'Surat baru' }}</p>
                                            <p class="mt-1 text-sm leading-6 text-neutral-600">{{ $notification->data['message'] }}</p>
                                            <a href="{{ route('usaha.surat.show', $notification->data['letter_id']) }}"
                                                class="mt-3 inline-flex items-center rounded-lg bg-primary-700 px-3 py-2 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                                Buka surat
                                            </a>
                                        @else
                                            <p class="mt-2 text-sm text-neutral-700">Parameter <span class="font-semibold">{{ $parameter }}</span> terukur <span class="font-semibold">{{ $notification->data['value'] ?? '—' }}</span>.</p>
                                            <p class="mt-1 text-sm leading-6 text-neutral-500">{{ $notification->data['message'] ?? 'Lakukan tindakan pencegahan dan hubungi teknisi bila kondisi berlanjut.' }}</p>
                                        @endif
                                        <time class="mt-3 block text-xs text-neutral-500">{{ $notification->created_at->format('d M Y, H:i') }}</time>
                                    </div>
                                </div>

                                @unless ($notification->read_at)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="sm:shrink-0">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-neutral-300 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-white">Tandai dibaca</button>
                                    </form>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                    @if ($notifications->hasPages())
                        <div class="border-t border-neutral-200 px-6 py-4">
                            {{ $notifications->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
