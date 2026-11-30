<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold leading-tight text-neutral">Data Hasil Laboratorium</h1>
                <p class="mt-1 text-sm text-neutral-500">Catat dan tinjau hasil pengujian limbah.</p>
            </div>
            <a href="{{ route('lab-data.create') }}"
                class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                Input Data Lab
            </a>
            <a href="{{ route('teknisi.lab-data-schedules.index') }}"
                class="inline-flex items-center rounded-lg border border-primary-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-primary-700 transition hover:bg-primary-50">
                Jadwal Sampling Lab
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <form method="GET" action="{{ route('lab-data.index') }}" class="grid gap-4 rounded-lg bg-white p-5 shadow-sm sm:grid-cols-4">
                <div>
                    <label for="business_id" class="block text-xs font-semibold uppercase tracking-wider text-gray-500">Usaha</label>
                    <select id="business_id" name="business_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Semua usaha</option>
                        @foreach ($businesses as $business)
                            <option value="{{ $business->id }}" @selected(request('business_id') == $business->id)>{{ $business->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date" class="block text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal sampel</label>
                    <input id="date" type="date" name="date" value="{{ request('date') }}" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
                <div>
                    <label for="waste_type" class="block text-xs font-semibold uppercase tracking-wider text-gray-500">Jenis limbah</label>
                    <select id="waste_type" name="waste_type" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Semua jenis</option>
                        <option value="raw" @selected(request('waste_type') === 'raw')>Limbah kotor</option>
                        <option value="treated" @selected(request('waste_type') === 'treated')>Limbah diolah</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800">Filter</button>
                    <a href="{{ route('lab-data.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-gray-700 transition hover:bg-gray-50">Reset</a>
                </div>
            </form>

            <div class="overflow-hidden rounded-lg bg-white shadow-sm">
                @if ($labData->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <h2 class="text-lg font-semibold text-neutral">Belum ada data laboratorium</h2>
                        <p class="mt-2 text-sm text-neutral-500">Masukkan hasil uji limbah kotor atau limbah yang sudah diolah untuk mulai mencatat data.</p>
                        <a href="{{ route('lab-data.create') }}" class="mt-5 inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800">Input hasil lab</a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    @foreach (['Tanggal sampel', 'Usaha', 'Jenis limbah', 'Tahap proses', 'Laboratorium', 'pH', 'BOD', 'COD', 'TSS', 'Diinput oleh'] as $heading)
                                        <th class="whitespace-nowrap px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $heading }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($labData as $item)
                                    <tr>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $item->sampled_at->format('d M Y') }}</td>
                                        <td class="px-5 py-4 text-sm text-gray-700">{{ $item->business->name }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $item->waste_type === 'raw' ? 'Limbah kotor' : 'Limbah diolah' }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm capitalize text-gray-700">{{ $item->process_stage ? str_replace('_', ' ', $item->process_stage) : '—' }}</td>
                                        <td class="px-5 py-4 text-sm text-gray-700">{{ $item->lab_name ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $item->ph ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $item->bod ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $item->cod ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $item->tss ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">{{ $item->technician->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-gray-200 px-6 py-4">
                        {{ $labData->withQueryString()->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
