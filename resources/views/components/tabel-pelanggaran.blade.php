@props(['violations', 'period', 'caption'])

@php
    // Tingkat keparahan mengikuti enum kolom incidents.severity.
    $tingkatInsiden = [
        'warning' => ['label' => 'Peringatan', 'kelas' => 'bg-tertiary-100 text-tertiary-800'],
        'critical' => ['label' => 'Kritis', 'kelas' => 'bg-primary-700 text-white'],
    ];
    $format = fn ($angka) => $angka !== null ? number_format((float) $angka, 2, ',', '.') : 'Tidak ada';
@endphp

{{-- tabindex membuat area gulir bisa digeser dengan keyboard di layar sempit. --}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500']) }}
    tabindex="0" role="region" aria-label="{{ $caption }}">
    <table class="min-w-full divide-y divide-neutral-200">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="bg-neutral-50">
            <tr>
                <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Waktu</th>
                <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Parameter</th>
                <th scope="col" class="px-4 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-600">Nilai</th>
                <th scope="col" class="px-4 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-600">Ambang batas</th>
                <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Tingkat</th>
                <th scope="col" class="px-4 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-600">Perangkat</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-neutral-200 bg-white">
            @foreach ($violations as $violation)
                @php
                    $tingkat = $tingkatInsiden[$violation->severity]
                        ?? ['label' => ucfirst($violation->severity), 'kelas' => 'bg-neutral-100 text-neutral-700'];
                @endphp
                <tr>
                    <td class="whitespace-nowrap px-4 py-3 text-sm text-neutral-700">
                        <time datetime="{{ $violation->created_at->toIso8601String() }}">{{ $violation->created_at->format('d-m-Y, H:i') }}</time>
                        @if ($violation->created_at->lt($period->start))
                            <span class="mt-1 block text-xs text-neutral-600">Berlanjut dari bulan sebelumnya</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-sm text-neutral-700">{{ $violation->parameter }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm text-neutral-900">{{ $format($violation->value) }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-sm text-neutral-700">{{ $format($violation->threshold) }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-sm">
                        <span class="inline-flex items-center rounded-full px-3 py-1 font-mono text-xs {{ $tingkat['kelas'] }}">{{ $tingkat['label'] }}</span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 font-mono text-sm text-neutral-700">{{ $violation->device->device_code }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
