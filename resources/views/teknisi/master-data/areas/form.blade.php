<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">{{ $area->exists ? 'Ubah Kawasan' : 'Tambah Kawasan' }}</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-2xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ $area->exists ? route('teknisi.master.areas.update', $area) : route('teknisi.master.areas.store') }}" class="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                @csrf
                @if ($area->exists) @method('PUT') @endif
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Nama kawasan</label>
                    <input id="name" name="name" value="{{ old('name', $area->name) }}" required maxlength="150" class="mt-1 block w-full rounded-md border-slate-300">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <fieldset>
                    <legend class="text-sm font-medium text-slate-700">Pengawas kawasan</legend>
                    <p class="mt-1 text-xs text-slate-500">Pilih pengawas yang boleh melihat histori dan mengelola surat untuk usaha di kawasan ini.</p>
                    <div class="mt-3 space-y-2">
                        @forelse ($supervisors as $supervisor)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="supervisor_ids[]" value="{{ $supervisor->id }}" @checked(in_array($supervisor->id, old('supervisor_ids', $selectedSupervisors)))>
                                <span>{{ $supervisor->name }} <span class="text-slate-500">({{ $supervisor->email }})</span></span>
                            </label>
                        @empty
                            <p class="text-sm text-amber-700">Belum ada akun dengan peran pengawas kawasan.</p>
                        @endforelse
                    </div>
                    @error('supervisor_ids.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </fieldset>
                <div class="flex gap-3">
                    <button class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                    <a href="{{ route('teknisi.master.areas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
