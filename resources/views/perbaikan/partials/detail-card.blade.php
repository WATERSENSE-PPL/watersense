@php
    $timezone = config('app.timezone', 'Asia/Jakarta');
    $formatJadwal = function ($start, $end) use ($timezone): string {
        if (! $start) {
            return '—';
        }

        $mulai = $start->copy()->timezone($timezone);
        $teks = $mulai->format('d-m-Y · H:i');

        if ($end) {
            $teks .= ' – '.$end->copy()->timezone($timezone)->format('H:i');
        }

        return $teks;
    };
    $history = $repair->changeHistory();
@endphp

<section aria-labelledby="detail-pengajuan-judul" class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-200 pb-4">
        <div>
            <h2 id="detail-pengajuan-judul" class="font-semibold text-lg text-neutral">
                Detail Pengajuan Jadwal Perbaikan
            </h2>
            <p class="mt-1 text-sm text-neutral-600">
                Identitas perangkat, bak pemasangan, teknisi pengaju, masalah, dan jadwal perbaikan.
            </p>
        </div>
        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $repair->repairStageBadgeClass() }}">
            {{ $repair->repairStageLabel() }}
        </span>
    </div>

    <dl class="mt-4 divide-y divide-neutral-200">
        <div class="grid gap-1 py-3 sm:grid-cols-3">
            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Perangkat</dt>
            <dd class="text-sm text-neutral-900 sm:col-span-2">
                <span class="font-mono font-medium">{{ $repair->device?->device_code ?? '—' }}</span>
                @if ($repair->device?->name)
                    <span class="block text-neutral-600">{{ $repair->device->name }}</span>
                @endif
            </dd>
        </div>

        <div class="grid gap-1 py-3 sm:grid-cols-3">
            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Bak Pemasangan</dt>
            <dd class="text-sm text-neutral-900 sm:col-span-2">
                @if ($repair->tank)
                    <span class="font-medium">{{ $repair->tank->name }}</span>
                    @if ($repair->tank->code)
                        <span class="ml-1 font-mono text-xs text-neutral-500">{{ $repair->tank->code }}</span>
                    @endif
                @else
                    <span class="text-neutral-500">Belum ditentukan</span>
                @endif
            </dd>
        </div>

        <div class="grid gap-1 py-3 sm:grid-cols-3">
            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Usaha &amp; Pelaku Usaha</dt>
            <dd class="text-sm text-neutral-900 sm:col-span-2">
                <span class="font-medium">{{ $repair->device?->business?->name ?? '—' }}</span>
                @if ($repair->device?->business?->owner)
                    <span class="block text-neutral-600">{{ $repair->device->business->owner->name }}</span>
                @endif
            </dd>
        </div>

        <div class="grid gap-1 py-3 sm:grid-cols-3">
            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Teknisi Pengaju</dt>
            <dd class="text-sm text-neutral-900 sm:col-span-2">{{ $repair->creator?->name ?? '—' }}</dd>
        </div>

        <div class="grid gap-1 py-3 sm:grid-cols-3">
            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Masalah / Catatan Teknisi</dt>
            <dd class="whitespace-pre-line text-sm text-neutral-800 sm:col-span-2">{{ $repair->notes ?? '—' }}</dd>
        </div>

        <div class="grid gap-1 py-3 sm:grid-cols-3">
            <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Jadwal Perbaikan</dt>
            <dd class="font-mono text-sm font-medium text-neutral-900 sm:col-span-2">
                {{ $formatJadwal($repair->scheduled_at, $repair->end_at) }}
            </dd>
        </div>

        @if ($repair->proposed_scheduled_at)
            <div class="grid gap-1 py-3 sm:grid-cols-3">
                <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Usulan Jadwal Pelaku Usaha</dt>
                <dd class="text-sm sm:col-span-2">
                    <span class="block font-mono font-medium text-sky-900">
                        {{ $formatJadwal($repair->proposed_scheduled_at, $repair->proposed_end_at) }}
                    </span>
                    @if ($repair->proposal_notes)
                        <span class="mt-1 block whitespace-pre-line text-neutral-600">{{ $repair->proposal_notes }}</span>
                    @endif
                </dd>
            </div>
        @endif

        @if ($repair->rejection_reason)
            <div class="grid gap-1 py-3 sm:grid-cols-3">
                <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Alasan Penolakan</dt>
                <dd class="whitespace-pre-line text-sm text-red-700 sm:col-span-2">{{ $repair->rejection_reason }}</dd>
            </div>
        @endif
    </dl>
</section>

<section aria-labelledby="riwayat-pengajuan-judul" class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
    <h2 id="riwayat-pengajuan-judul" class="font-semibold text-lg text-neutral">
        Riwayat Perubahan Pengajuan
    </h2>
    <p class="mt-1 text-sm text-neutral-600">
        Jejak pengajuan, persetujuan, usulan perubahan jadwal, dan penolakan secara kronologis.
    </p>

    @if ($history === [])
        <p class="mt-4 text-sm text-neutral-500">Belum ada riwayat perubahan tercatat.</p>
    @else
        <ol class="mt-4 space-y-4 border-l-2 border-neutral-200 pl-4">
            @foreach ($history as $item)
                @php
                    $occurredAt = isset($item['occurred_at'])
                        ? \Illuminate\Support\Carbon::parse($item['occurred_at'])->timezone($timezone)->format('d-m-Y H:i')
                        : null;
                    $itemStart = isset($item['scheduled_at']) ? \Illuminate\Support\Carbon::parse($item['scheduled_at']) : null;
                    $itemEnd = isset($item['end_at']) ? \Illuminate\Support\Carbon::parse($item['end_at']) : null;
                @endphp
                <li class="relative">
                    <span class="absolute -left-[1.35rem] top-1.5 h-2.5 w-2.5 rounded-full bg-primary-700 ring-4 ring-white" aria-hidden="true"></span>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-sm font-semibold text-neutral-900">{{ $item['label'] ?? 'Perubahan status' }}</p>
                        @if ($occurredAt)
                            <time class="font-mono text-xs text-neutral-500">{{ $occurredAt }}</time>
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-neutral-600">
                        Oleh: <span class="font-medium text-neutral-800">{{ $item['actor_name'] ?? '—' }}</span>
                        @if ($itemStart)
                            · Jadwal: <span class="font-mono">{{ $formatJadwal($itemStart, $itemEnd) }}</span>
                        @endif
                    </p>
                    @if (! empty($item['notes']))
                        <p class="mt-1 whitespace-pre-line rounded-md bg-neutral-50 p-2.5 text-xs text-neutral-700">{{ $item['notes'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
