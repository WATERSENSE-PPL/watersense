@props(['letter', 'showReadStatus' => false])

@php
    // Hanya surat bulanan yang punya periode; surat per kejadian menampilkan satu insiden.
    $period = $letter->reportPeriod();
    $incident = $letter->incident;
    $violations = $period ? $letter->violations() : null;
    $format = fn ($angka) => $angka !== null ? number_format((float) $angka, 2, ',', '.') : 'Tidak ada';
@endphp

<article class="rounded-lg bg-white shadow-sm sm:rounded-lg" aria-labelledby="perihal-surat">
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-200 px-6 py-5">
        <div>
            <p class="font-mono text-xs uppercase tracking-widest text-neutral-500">Nomor surat</p>
            <p class="mt-1 font-mono text-sm font-medium text-neutral-900">{{ $letter->letter_number }}</p>
        </div>
        <div class="text-right">
            <x-jenis-surat :type="$letter->type" />
            <p class="mt-2 text-sm text-neutral-600">Terbit {{ $letter->created_at->format('d-m-Y, H:i') }}</p>
        </div>
    </header>

    <div class="space-y-6 px-6 py-6">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Kepada</dt>
                <dd class="mt-1 text-sm text-neutral-900">
                    {{ $letter->business->owner->name }}
                    <span class="block text-neutral-600">{{ $letter->business->name }}</span>
                    @if ($letter->business->address)
                        <span class="block text-neutral-600">{{ $letter->business->address }}</span>
                    @endif
                    @if ($letter->business->area)
                        <span class="block text-neutral-600">{{ $letter->business->area->name }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Dari</dt>
                <dd class="mt-1 text-sm text-neutral-900">
                    {{ $letter->issuer->name }}
                    <span class="block text-neutral-600">Pengawas Kawasan, DLH</span>
                </dd>
            </div>
        </dl>

        <div>
            <h2 id="perihal-surat" class="text-lg font-semibold leading-snug text-neutral">{{ $letter->subject }}</h2>
            <p class="mt-3 whitespace-pre-line text-sm leading-7 text-neutral-700">{{ $letter->body }}</p>
        </div>

        @if ($period)
            <div class="overflow-hidden rounded-lg border border-neutral-200">
                <div class="flex flex-wrap items-start justify-between gap-3 bg-neutral-50 p-4">
                    <div>
                        <h3 class="font-mono text-xs uppercase tracking-widest text-neutral-500">Jangka waktu laporan</h3>
                        <p class="mt-1 text-sm font-medium text-neutral-900">{{ $period->rangeLabel() }}</p>
                    </div>
                    <p class="text-sm text-neutral-700">
                        {{ $violations->count() }} pelanggaran
                        <span class="font-semibold text-red-800">({{ $violations->where('severity', 'critical')->count() }} kritis)</span>
                    </p>
                </div>
                <x-tabel-pelanggaran :violations="$violations" :period="$period" :caption="'Pelanggaran '.$letter->business->name.', '.$period->rangeLabel()"
                    class="border-t border-neutral-200" />
            </div>
        @else
            <div class="rounded-lg bg-neutral-50 p-4">
                <h3 class="font-mono text-xs uppercase tracking-widest text-neutral-500">Dasar pelanggaran</h3>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-neutral-600">Parameter</dt>
                        <dd class="mt-0.5 font-mono font-medium text-neutral-900">{{ $incident->parameter }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600">Nilai terukur</dt>
                        <dd class="mt-0.5 font-medium text-neutral-900">{{ $format($incident->value) }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600">Ambang batas</dt>
                        <dd class="mt-0.5 font-medium text-neutral-900">{{ $format($incident->threshold) }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600">Perangkat</dt>
                        <dd class="mt-0.5 font-mono font-medium text-neutral-900">{{ $incident->device->device_code }}</dd>
                    </div>
                </dl>
            </div>
        @endif

        <dl class="grid gap-4 border-t border-neutral-200 pt-5 sm:grid-cols-2">
            <div>
                <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Batas tindak lanjut</dt>
                <dd class="mt-1 text-sm text-neutral-900">
                    {{ $letter->follow_up_deadline ? $letter->follow_up_deadline->format('d-m-Y') : 'Tidak ada batas waktu' }}
                </dd>
            </div>
            @if ($showReadStatus)
                <div>
                    <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Status baca pemilik</dt>
                    <dd class="mt-1 text-sm text-neutral-900">
                        {{ $letter->read_at ? 'Dibaca '.$letter->read_at->format('d-m-Y, H:i') : 'Belum dibaca' }}
                    </dd>
                </div>
            @endif
        </dl>
    </div>
</article>
