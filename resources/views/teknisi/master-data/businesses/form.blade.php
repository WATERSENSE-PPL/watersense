<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">{{ $business->exists ? 'Ubah Usaha' : 'Tambah Usaha' }}</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-2xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @if ($areas->isEmpty() || $owners->isEmpty())
                <div role="alert" class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800">
                    {{ $areas->isEmpty() ? 'Tambahkan kawasan terlebih dahulu. ' : '' }}
                    {{ $owners->isEmpty() ? 'Belum ada akun pelaku usaha. Minta pemilik mendaftar terlebih dahulu.' : '' }}
                    <a href="{{ route('teknisi.master.index') }}" class="font-semibold underline">Kembali ke Master Data</a>
                </div>
            @endif
            <form method="POST" action="{{ $business->exists ? route('teknisi.master.businesses.update', $business) : route('teknisi.master.businesses.store') }}" class="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                @csrf
                @if ($business->exists) @method('PUT') @endif
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Nama usaha</label>
                    <input id="name" name="name" value="{{ old('name', $business->name) }}" required maxlength="255" class="mt-1 block w-full rounded-md border-slate-300">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="area_id" class="block text-sm font-medium text-slate-700">Kawasan</label>
                    <select id="area_id" name="area_id" required class="mt-1 block w-full rounded-md border-slate-300">
                        <option value="">Pilih kawasan</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" @selected((string) old('area_id', $business->area_id) === (string) $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                    @error('area_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="owner_id" class="block text-sm font-medium text-slate-700">Akun pemilik usaha</label>
                    <select id="owner_id" name="owner_id" required class="mt-1 block w-full rounded-md border-slate-300">
                        <option value="">Pilih akun pelaku usaha</option>
                        @foreach ($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((string) old('owner_id', $business->owner_id) === (string) $owner->id)>{{ $owner->name }} ({{ $owner->email }})</option>
                        @endforeach
                    </select>
                    @error('owner_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="address" class="block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="address" name="address" rows="3" maxlength="2000" class="mt-1 block w-full rounded-md border-slate-300">{{ old('address', $business->address) }}</textarea>
                    @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex gap-3">
                    <button @disabled($areas->isEmpty() || $owners->isEmpty()) class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Simpan</button>
                    <a href="{{ route('teknisi.master.businesses.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
