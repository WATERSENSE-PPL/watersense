@props(['status' => null, 'compact' => false])

@php
    // Kelas ditulis utuh di Blade karena Tailwind hanya memindai resources/views.
    // Hijau = tertiary (#10B981), kuning = amber-500 (#F59E0B), merah = red-500 (#EF4444).
    $tampilan = match ($status?->value) {
        'green' => [
            'label' => 'Aman',
            'kelas' => 'bg-tertiary-100 text-tertiary-800',
            'titik' => 'bg-tertiary',
            'ikon' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" /><path d="M22 4 12 14.01l-3-3" />',
        ],
        'yellow' => [
            'label' => 'Waspada',
            'kelas' => 'bg-amber-100 text-amber-800',
            'titik' => 'bg-amber-500',
            'ikon' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" /><path d="M12 9v4" /><path d="M12 17h.01" />',
        ],
        'red' => [
            'label' => 'Kritis',
            'kelas' => 'bg-red-100 text-red-700',
            'titik' => 'bg-red-500',
            'ikon' => '<circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" />',
        ],
        default => [
            'label' => 'Belum ada data',
            'kelas' => 'bg-neutral-100 text-neutral-700',
            'titik' => 'bg-neutral-400',
            'ikon' => '<circle cx="12" cy="12" r="10" /><path d="M8 12h8" />',
        ],
    };
@endphp

@if ($compact)
    <span {{ $attributes->class(['inline-flex items-center']) }}>
        <span class="h-2.5 w-2.5 rounded-full {{ $tampilan['titik'] }}" aria-hidden="true"></span>
        <span class="sr-only">{{ $tampilan['label'] }}</span>
    </span>
@else
    <span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-xs font-semibold', $tampilan['kelas']]) }}>
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            {!! $tampilan['ikon'] !!}
        </svg>
        {{ $tampilan['label'] }}
    </span>
@endif
