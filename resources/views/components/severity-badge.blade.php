@props(['severity'])

@php
    $tampilan = match ($severity) {
        'warning' => [
            'label' => 'Peringatan',
            'kelas' => 'bg-amber-100 text-amber-800 ring-amber-300',
            'ikon' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" /><path d="M12 9v4m0 4h.01" />',
        ],
        'critical' => [
            'label' => 'Kritis',
            'kelas' => 'bg-red-100 text-red-800 ring-red-300',
            'ikon' => '<circle cx="12" cy="12" r="10" /><path d="m15 9-6 6m0-6 6 6" />',
        ],
        default => [
            'label' => ucfirst((string) $severity),
            'kelas' => 'bg-neutral-100 text-neutral-700 ring-neutral-300',
            'ikon' => '<circle cx="12" cy="12" r="10" /><path d="M8 12h8" />',
        ],
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset', $tampilan['kelas']]) }}>
    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        {!! $tampilan['ikon'] !!}
    </svg>
    {{ $tampilan['label'] }}
</span>
