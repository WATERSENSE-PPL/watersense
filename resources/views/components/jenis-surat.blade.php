@props(['type'])

@php
    // Warna mengikuti palet proyek: peringatan = primary, rekomendasi = secondary.
    $kelas = $type === 'warning'
        ? 'bg-primary-100 text-primary-800'
        : 'bg-secondary-100 text-secondary-800';
    $label = \App\Models\WarningLetter::TYPES[$type]['label'] ?? ucfirst($type);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 font-mono text-xs '.$kelas]) }}>
    {{ $label }}
</span>
