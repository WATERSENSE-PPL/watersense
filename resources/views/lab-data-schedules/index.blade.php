<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-neutral leading-tight">
            {{ $isTechnician ? 'Jadwal Input Data Lab' : 'Jadwal Data Lab Usaha' }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ $isTechnician ? route('teknisi.dashboard') : route('usaha.dashboard') }}"
                class="inline-flex items-center gap-1.5 rounded px-4 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 sm:px-0">
                Kembali ke dashboard
            </a>

            @if (session('status'))
                <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($isTechnician)
                <form method="POST" action="{{ route('teknisi.lab-data-schedules.store') }}" class="space-y-6 rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                    @csrf

                    <h2 class="font-semibold text-lg text-neutral">Buat jadwal sampling</h2>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="business_id" class="block text-sm font-medium text-neutral-700">Usaha</label>
                            <select id="business_id" name="business_id" required
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Pilih usaha</option>
                                @foreach ($businesses as $business)
                                    <option value="{{ $business->id }}" @selected((string) old('business_id') === (string) $business->id)>
                                        {{ $business->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('business_id')" class="mt-2" />
                        </div>

                        <div>
                            <label for="device_id" class="block text-sm font-medium text-neutral-700">Perangkat terkait <span class="font-normal text-neutral-500">(opsional)</span></label>
                            <select id="device_id" name="device_id"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Tidak terkait perangkat</option>
                                @foreach ($businesses as $business)
                                    @foreach ($business->devices as $device)
                                        <option value="{{ $device->id }}" data-business-id="{{ $business->id }}"
                                            @selected((string) old('device_id') === (string) $device->id)>
                                            {{ $business->name }} — {{ $device->device_code }}
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('device_id')" class="mt-2" />
                        </div>

                        <div>
                            <label for="waste_type" class="block text-sm font-medium text-neutral-700">Jenis sampel</label>
                            <select id="waste_type" name="waste_type" required
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Pilih jenis</option>
                                <option value="raw" @selected(old('waste_type') === 'raw')>Limbah kotor</option>
                                <option value="treated" @selected(old('waste_type') === 'treated')>Limbah yang sudah diolah</option>
                            </select>
                            <x-input-error :messages="$errors->get('waste_type')" class="mt-2" />
                        </div>

                        <div>
                            <label for="process_stage" class="block text-sm font-medium text-neutral-700">Tahap proses <span class="font-normal text-neutral-500">(opsional)</span></label>
                            <select id="process_stage" name="process_stage"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Tidak ditentukan</option>
                                @foreach (['pembentukan' => 'Pembentukan', 'destabilisasi' => 'Destabilisasi', 'agregasi' => 'Agregasi', 'pemisahan' => 'Pemisahan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('process_stage') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('process_stage')" class="mt-2" />
                        </div>

                        <div>
                            <label for="scheduled_at" class="block text-sm font-medium text-neutral-700">Tanggal sampling</label>
                            <input id="scheduled_at" name="scheduled_at" type="date" min="{{ today()->toDateString() }}"
                                value="{{ old('scheduled_at', today()->addWeek()->toDateString()) }}" required
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <x-input-error :messages="$errors->get('scheduled_at')" class="mt-2" />
                        </div>

                        <div>
                            <label for="frequency" class="block text-sm font-medium text-neutral-700">Frekuensi</label>
                            <select id="frequency" name="frequency" required
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="once" @selected(old('frequency', 'once') === 'once')>Satu kali</option>
                                <option value="monthly" @selected(old('frequency') === 'monthly')>Berulang setiap bulan</option>
                            </select>
                            <x-input-error :messages="$errors->get('frequency')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-neutral-200 pt-5">
                        <button type="submit"
                            class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Simpan jadwal
                        </button>
                    </div>
                </form>

                <script>
                    const businessSelect = document.getElementById('business_id');
                    const deviceSelect = document.getElementById('device_id');

                    const filterDevices = () => {
                        for (const option of deviceSelect.options) {
                            if (!option.value) continue;

                            const available = option.dataset.businessId === businessSelect.value;
                            option.hidden = !available;
                            if (!available && option.selected) deviceSelect.value = '';
                        }
                    };

                    businessSelect.addEventListener('change', filterDevices);
                    filterDevices();
                </script>
            @endif

            <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h2 class="font-semibold text-lg text-neutral">Daftar jadwal</h2>
                    <p class="mt-1 text-sm text-neutral-600">
                        Jadwal berulang bulanan membuat jadwal berikutnya setelah hasil sampling dicatat.
                    </p>
                </div>

                @if ($schedules->isEmpty())
                    <p class="px-6 py-8 text-sm text-neutral-600">Belum ada jadwal data lab.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Usaha</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Perangkat / jenis sampel</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Frekuensi</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Status</th>
                                    @if ($isTechnician)
                                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach ($schedules as $schedule)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $schedule->business->name }}</td>
                                        <td class="px-6 py-4 text-sm text-neutral-800">
                                            <span class="block">{{ $schedule->device?->device_code ?? 'Tanpa perangkat' }}</span>
                                            <span class="text-neutral-500">{{ $schedule->waste_type === 'raw' ? 'Limbah kotor' : 'Limbah diolah' }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $schedule->scheduled_at->format('d M Y') }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $schedule->frequency === 'monthly' ? 'Bulanan' : 'Satu kali' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">
                                            {{ $schedule->status === 'completed' ? 'Selesai' : ($schedule->status === 'cancelled' ? 'Dibatalkan' : 'Terjadwal') }}
                                        </td>
                                        @if ($isTechnician)
                                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                                                @if ($schedule->status === 'scheduled' && $schedule->scheduled_at->lte(today()))
                                                    <a class="font-medium text-primary-700 hover:text-primary-900"
                                                        href="{{ route('lab-data.create', ['schedule' => $schedule->id]) }}">Input hasil lab</a>
                                                @elseif ($schedule->status === 'scheduled')
                                                    <span class="text-neutral-500">Menunggu tanggal</span>
                                                @else
                                                    <span class="text-neutral-500">—</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-neutral-200 px-6 py-4">{{ $schedules->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
