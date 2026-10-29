<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Histori Data EC
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                <form method="GET" action="{{ route('pengawas.histori-data') }}" class="grid gap-4 md:grid-cols-3 md:items-end">
                    <div>
                        <label for="from" class="block text-sm font-medium text-neutral-700">Dari tanggal</label>
                        <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}"
                            class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div>
                        <label for="to" class="block text-sm font-medium text-neutral-700">Sampai tanggal</label>
                        <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}"
                            class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white hover:bg-primary-800">
                            Filter
                        </button>
                        <a href="{{ route('pengawas.histori-data') }}" class="rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral hover:bg-neutral-100">
                            Hapus filter
                        </a>
                    </div>
                    @error('to') <p class="text-sm text-red-600 md:col-span-3">{{ $message }}</p> @enderror
                </form>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200">
                        <thead class="bg-neutral-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Waktu pengukuran</th>
                                <th scope="col" class="px-6 py-3 text-left font-mono text-xs uppercase tracking-widest text-neutral-500">Sensor</th>
                                <th scope="col" class="px-6 py-3 text-right font-mono text-xs uppercase tracking-widest text-neutral-500">EC (µS/cm)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 bg-white">
                            @forelse ($readings as $reading)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $reading->measured_at->format('d-m-Y H:i:s') }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-700">{{ $reading->sensor_name }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right font-mono text-sm text-neutral-900">{{ $reading->ec_value }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-10 text-center text-sm text-neutral-500">Belum ada data pembacaan EC untuk periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($readings->hasPages())
                    <div class="border-t border-neutral-200 px-6 py-4">{{ $readings->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
