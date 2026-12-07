@props(['status'])

@php
    $tampilan = [
        'open' => ['label' => 'Terbuka', 'kelas' => 'bg-amber-100 text-amber-800 ring-amber-300', 'titik' => 'bg-amber-500'],
        'acknowledged' => ['label' => 'Dikonfirmasi', 'kelas' => 'bg-amber-100 text-amber-800 ring-amber-300', 'titik' => 'bg-amber-500'],
        'in_progress' => ['label' => 'Dikerjakan', 'kelas' => 'bg-amber-100 text-amber-800 ring-amber-300', 'titik' => 'bg-amber-500'],
        'resolved' => ['label' => 'Selesai', 'kelas' => 'bg-green-100 text-green-800 ring-green-300', 'titik' => 'bg-green-600'],
    ][$status] ?? ['label' => ucfirst(str_replace('_', ' ', $status)), 'kelas' => 'bg-neutral-100 text-neutral-700 ring-neutral-300', 'titik' => 'bg-neutral-500'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset', $tampilan['kelas']]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $tampilan['titik'] }}" aria-hidden="true"></span>
    {{ $tampilan['label'] }}
</span>
