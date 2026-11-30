<x-app-layout>
    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 font-sans sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="font-mono text-xs uppercase tracking-wide text-slate-500">Teknisi Operasional</p>
                <h1 class="text-3xl font-bold text-slate-900">Kelola Bak Pengolahan</h1>
            </div>
            <a href="{{ route('teknisi.bak.create') }}"
                class="rounded-lg bg-primary-700 px-5 py-2.5 font-mono text-sm font-semibold text-white hover:bg-primary-800">+ Tambah Bak</a>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl bg-emerald-100 p-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-xl bg-red-100 p-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-red-100 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <form method="GET" class="grid grid-cols-1 gap-3 rounded-3xl bg-[#EBEDFD] p-5 md:grid-cols-5">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama..."
                class="rounded-lg border-slate-300 text-sm md:col-span-2">
            <select name="type" class="rounded-lg border-slate-300 text-sm">
                <option value="">Semua jenis</option>
                @foreach ($types as $key => $type)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $type['label'] }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border-slate-300 text-sm">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => $status)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $status['label'] }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button class="flex-1 rounded-lg bg-primary-700 px-4 py-2 font-mono text-sm font-semibold text-white hover:bg-primary-800">Terapkan</button>
                <a href="{{ route('teknisi.bak.index') }}" class="rounded-lg border border-slate-400 px-4 py-2 text-sm font-semibold text-slate-800">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto rounded-3xl bg-white shadow-sm ring-1 ring-slate-200">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="p-4">Kode / Bak</th>
                        <th class="p-4">Usaha</th>
                        <th class="p-4">Jenis / Tahap</th>
                        <th class="p-4">Kapasitas</th>
                        <th class="p-4">Perangkat</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($baks as $bak)
                        <tr class="border-t border-slate-200 text-slate-800">
                            <td class="p-4">
                                <span class="block font-mono text-xs text-slate-500">{{ $bak->code }}</span>
                                <span class="font-semibold text-slate-900">{{ $bak->name }}</span>
                            </td>
                            <td class="p-4">{{ $bak->business?->name ?? 'Usaha tidak tersedia' }}</td>
                            <td class="p-4">
                                <span class="block">{{ $bak->type_label }}</span>
                                <span class="text-xs text-slate-500">{{ config("bak.stages.{$bak->stage}", 'Tahap belum ditentukan') }}</span>
                            </td>
                            <td class="p-4 font-mono tabular-nums">
                                {{ $bak->capacity_liters !== null ? number_format($bak->capacity_liters).' L' : '—' }}
                            </td>
                            <td class="p-4 font-mono">{{ $bak->devices_count }}</td>
                            <td class="p-4">
                                <form method="POST" action="{{ route('teknisi.bak.status', $bak) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" aria-label="Status bak {{ $bak->code }}" onchange="this.form.submit()"
                                        class="rounded-full border-0 py-1 pl-3 pr-8 text-xs font-semibold {{ $statuses[$bak->status]['class'] ?? 'bg-slate-200 text-slate-700' }}">
                                        @foreach ($statuses as $key => $status)
                                            <option value="{{ $key }}" @selected($bak->status === $key)>{{ $status['label'] }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="p-4">
                                <div class="flex gap-2">
                                    <a href="{{ route('teknisi.bak.edit', $bak) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-50">Edit</a>
                                    <form method="POST" action="{{ route('teknisi.bak.destroy', $bak) }}"
                                        onsubmit="return confirm(@js('Hapus bak '.$bak->name.'?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-600">Belum ada bak yang sesuai. Tambahkan bak atau ubah filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $baks->links() }}
    </div>
</x-app-layout>
