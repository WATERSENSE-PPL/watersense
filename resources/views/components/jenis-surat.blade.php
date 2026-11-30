@props(['type'])

@php
    // Teguran memakai amber; rekomendasi memakai warna informatif.
    $kelas = $type === 'warning'
        ? 'bg-amber-100 text-amber-900 ring-1 ring-inset ring-amber-300'
        : 'bg-sky-100 text-sky-900 ring-1 ring-inset ring-sky-300';
    $label = \App\Models\WarningLetter::TYPES[$type]['label'] ?? ucfirst($type);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 font-mono text-xs '.$kelas]) }}>
    {{ $label }}
</span>
