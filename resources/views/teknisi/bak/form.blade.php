@php
    $isEdit = $bak->exists;
    $currentType = $bak->type instanceof \App\Enums\InstallationPoint ? $bak->type->value : $bak->type;
@endphp
<x-app-layout>
    <div class="mx-auto max-w-3xl space-y-5 px-4 py-8 font-sans sm:px-6 lg:px-8">
        <div>
            <p class="font-mono text-xs uppercase tracking-wide text-slate-500">Kelola Bak</p>
            <h1 class="text-3xl font-bold text-slate-900">{{ $isEdit ? 'Edit Bak' : 'Tambah Bak' }}</h1>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-red-100 p-3 text-sm text-red-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEdit ? route('teknisi.bak.update', $bak) : route('teknisi.bak.store') }}"
            class="grid grid-cols-1 gap-4 rounded-3xl bg-[#EBEDFD] p-6 md:grid-cols-2">
            @csrf
            @if ($isEdit)
                @method('PUT')
                <div class="md:col-span-2">
                    <span class="block font-mono text-xs uppercase text-slate-500">Usaha</span>
                    <p class="mt-1 font-semibold text-slate-900">{{ $bak->business?->name ?? 'Usaha tidak tersedia' }}</p>
                </div>
            @else
                <label class="block md:col-span-2">
                    <span class="font-mono text-xs uppercase text-slate-600">Usaha</span>
                    <select name="business_id" required class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                        <option value="">Pilih usaha</option>
                        @foreach ($businesses as $business)
                            <option value="{{ $business->id }}" @selected((string) old('business_id') === (string) $business->id)>{{ $business->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <label class="block">
                <span class="font-mono text-xs uppercase text-slate-600">Kode bak</span>
                <input type="text" name="code" value="{{ old('code', $bak->code) }}" required maxlength="30"
                    class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block">
                <span class="font-mono text-xs uppercase text-slate-600">Nama bak</span>
                <input type="text" name="name" value="{{ old('name', $bak->name) }}" required maxlength="100"
                    class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>

            <label class="block">
                <span class="font-mono text-xs uppercase text-slate-600">Jenis / tahap</span>
                <select name="type" required class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Pilih jenis</option>
                    @foreach ($types as $key => $type)
                        <option value="{{ $key }}" @selected(old('type', $currentType) === $key)>{{ $type['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="font-mono text-xs uppercase text-slate-600">Kapasitas (liter)</span>
                <input type="number" min="0" max="10000000" name="capacity_liters"
                    value="{{ old('capacity_liters', $bak->capacity_liters) }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block md:col-span-2">
                <span class="font-mono text-xs uppercase text-slate-600">Lokasi</span>
                <input type="text" name="location" value="{{ old('location', $bak->location) }}" maxlength="255"
                    class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <label class="block">
                <span class="font-mono text-xs uppercase text-slate-600">Status</span>
                <select name="status" required class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                    @foreach ($statuses as $key => $status)
                        <option value="{{ $key }}" @selected(old('status', $bak->status ?? 'active') === $key)>{{ $status['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block md:col-span-2">
                <span class="font-mono text-xs uppercase text-slate-600">Catatan</span>
                <textarea name="notes" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border-slate-300 text-sm">{{ old('notes', $bak->notes) }}</textarea>
            </label>

            <div class="flex gap-2 md:col-span-2">
                <button class="rounded-lg bg-primary-700 px-5 py-2.5 font-mono text-sm font-semibold text-white hover:bg-primary-800">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Bak' }}
                </button>
                <a href="{{ route('teknisi.bak.index') }}" class="rounded-lg border border-slate-400 px-5 py-2.5 text-sm font-semibold text-slate-800">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
