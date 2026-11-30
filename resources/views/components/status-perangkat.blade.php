@props(['status'])

@php
    // Nilai yang dipasok: devices.status (WAT-12/WAT-14) atau Device::connection_status (WAT-5).
    $tampilan = [
        'online' => ['label' => 'Online', 'kelas' => 'bg-emerald-100 text-emerald-900 ring-emerald-300', 'titik' => 'bg-emerald-600'],
        'offline' => ['label' => 'Offline - periksa koneksi', 'kelas' => 'bg-amber-100 text-amber-900 ring-amber-300', 'titik' => 'bg-amber-600'],
        'error' => ['label' => 'Gangguan', 'kelas' => 'bg-red-100 text-red-900 ring-red-300', 'titik' => 'bg-red-600'],
    ][$status] ?? ['label' => ucfirst($status), 'kelas' => 'bg-neutral-100 text-neutral-700', 'titik' => 'bg-neutral-400'];
@endphp

<span data-status="{{ $status }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $tampilan['kelas'] }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $tampilan['titik'] }}" aria-hidden="true"></span>
    {{ $tampilan['label'] }}
</span>
