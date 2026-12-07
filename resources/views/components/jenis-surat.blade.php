@props(['type'])

@php
    // Surat peringatan memakai kuning; rekomendasi tetap memakai warna sekunder.
    $kelas = $type === 'warning'
        ? 'bg-amber-100 text-amber-800 ring-1 ring-inset ring-amber-300'
        : 'bg-secondary-100 text-secondary-800 ring-1 ring-inset ring-secondary-300';
    $label = \App\Models\WarningLetter::TYPES[$type]['label'] ?? ucfirst($type);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 font-mono text-xs '.$kelas]) }}>
    {{ $label }}
</span>
