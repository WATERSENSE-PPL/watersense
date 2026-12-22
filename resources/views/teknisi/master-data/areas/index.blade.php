<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-neutral leading-tight">Master Kawasan</h2>
            <a href="{{ route('teknisi.master.areas.create') }}" class="rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800">Tambah kawasan</a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <output class="block rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</output>
            @endif
            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600"><tr><th class="p-4">Nama kawasan</th><th class="p-4">Usaha</th><th class="p-4">Pengawas</th><th class="p-4"><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($areas as $area)
                            <tr>
                                <td class="p-4 font-medium">{{ $area->name }}</td>
                                <td class="p-4">{{ $area->businesses_count }}</td>
                                <td class="p-4">{{ $area->supervisors_count }}</td>
                                <td class="p-4 text-right"><a class="font-semibold text-primary-700 hover:underline" href="{{ route('teknisi.master.areas.edit', $area) }}">Ubah</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-8 text-center text-slate-500">Belum ada kawasan. Tambahkan kawasan terlebih dahulu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $areas->links() }}
            <a href="{{ route('teknisi.master.index') }}" class="inline-block text-sm text-primary-700 hover:underline">Kembali ke Master Data</a>
        </div>
    </div>
</x-app-layout>
