@props(['status'])

@php
    $tampilan = [
        'open' => ['label' => 'Terbuka', 'kelas' => 'bg-red-100 text-red-900 ring-red-300', 'titik' => 'bg-red-600'],
        'acknowledged' => ['label' => 'Dikonfirmasi', 'kelas' => 'bg-amber-100 text-amber-900 ring-amber-300', 'titik' => 'bg-amber-600'],
        'in_progress' => ['label' => 'Dikerjakan', 'kelas' => 'bg-sky-100 text-sky-900 ring-sky-300', 'titik' => 'bg-sky-600'],
        'resolved' => ['label' => 'Selesai', 'kelas' => 'bg-emerald-100 text-emerald-900 ring-emerald-300', 'titik' => 'bg-emerald-600'],
    ][$status] ?? ['label' => ucfirst(str_replace('_', ' ', $status)), 'kelas' => 'bg-neutral-100 text-neutral-700 ring-neutral-300', 'titik' => 'bg-neutral-500'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset', $tampilan['kelas']]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $tampilan['titik'] }}" aria-hidden="true"></span>
    {{ $tampilan['label'] }}
</span>
