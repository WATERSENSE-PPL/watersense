@props(['status'])

@php
    // Nilai yang dipasok: devices.status (WAT-12/WAT-14) atau Device::connection_status (WAT-5).
    $tampilan = [
        'online' => ['label' => 'Online', 'kelas' => 'bg-tertiary-100 text-tertiary-800', 'titik' => 'bg-tertiary-600'],
        'offline' => ['label' => 'Offline', 'kelas' => 'bg-neutral-100 text-neutral-700', 'titik' => 'bg-neutral-400'],
        'error' => ['label' => 'Gangguan', 'kelas' => 'bg-red-100 text-red-700', 'titik' => 'bg-red-600'],
    ][$status] ?? ['label' => ucfirst($status), 'kelas' => 'bg-neutral-100 text-neutral-700', 'titik' => 'bg-neutral-400'];
@endphp

<span data-status="{{ $status }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-xs {{ $tampilan['kelas'] }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $tampilan['titik'] }}" aria-hidden="true"></span>
    {{ $tampilan['label'] }}
</span>
