@props(['value' => null, 'for' => null])

<label @if ($for !== null) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'block font-mono font-medium text-sm text-neutral-700']) }}>
    {{ $value ?? $slot }}
</label>