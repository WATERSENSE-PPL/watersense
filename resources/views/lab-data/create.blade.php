<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold leading-tight text-neutral">Input Hasil Laboratorium</h1>
            <p class="mt-1 text-sm text-neutral-500">Masukkan hasil uji limbah kotor atau limbah yang sudah diolah.</p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('lab-data.store') }}" class="space-y-8 rounded-lg bg-white p-6 shadow-sm sm:p-8">
                @csrf

                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                        <p class="font-semibold">Periksa kembali input berikut:</p>
                        <ul class="mt-2 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <section class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="lab_data_schedule_id" class="block text-sm font-medium text-gray-700">Jadwal sampling <span class="font-normal text-gray-500">(opsional)</span></label>
                        <select id="lab_data_schedule_id" name="lab_data_schedule_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Input di luar jadwal</option>
                            @foreach ($schedules as $schedule)
                                <option value="{{ $schedule->id }}"
                                    data-business-id="{{ $schedule->business_id }}"
                                    data-device-id="{{ $schedule->device_id }}"
                                    data-waste-type="{{ $schedule->waste_type }}"
                                    data-process-stage="{{ $schedule->process_stage }}"
                                    @selected((string) old('lab_data_schedule_id', $scheduleId) === (string) $schedule->id)>
                                    {{ $schedule->business->name }} — {{ $schedule->scheduled_at->format('d M Y') }} ({{ $schedule->waste_type === 'raw' ? 'Limbah kotor' : 'Limbah diolah' }})
                                </option>
                            @endforeach
                        </select>
                        @error('lab_data_schedule_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="business_id" class="block text-sm font-medium text-gray-700">Usaha</label>
                        <select id="business_id" name="business_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Pilih usaha</option>
                            @foreach ($businesses as $business)
                                <option value="{{ $business->id }}" @selected(old('business_id') == $business->id)>{{ $business->name }}</option>
                            @endforeach
                        </select>
                        @if ($businesses->isEmpty())
                            <p class="mt-1 text-sm text-red-600">Belum ada data usaha. Jalankan seeder demo atau tambahkan data usaha terlebih dahulu.</p>
                        @endif
                        @error('business_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="device_id" class="block text-sm font-medium text-gray-700">Perangkat sensor <span class="font-normal text-gray-500">(opsional)</span></label>
                        <select id="device_id" name="device_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Tidak terkait perangkat</option>
                            @foreach ($businesses as $business)
                                @if ($business->devices->isNotEmpty())
                                    <optgroup label="{{ $business->name }}">
                                        @foreach ($business->devices as $device)
                                            <option value="{{ $device->id }}" data-business-id="{{ $business->id }}" @selected(old('device_id') == $device->id)>{{ $device->device_code }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                        @error('device_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="waste_type" class="block text-sm font-medium text-gray-700">Jenis limbah</label>
                        <select id="waste_type" name="waste_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Pilih jenis limbah</option>
                            <option value="raw" @selected(old('waste_type') === 'raw')>Limbah kotor</option>
                            <option value="treated" @selected(old('waste_type') === 'treated')>Limbah yang sudah diolah</option>
                        </select>
                        @error('waste_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="process_stage" class="block text-sm font-medium text-gray-700">Tahap proses <span class="font-normal text-gray-500">(opsional)</span></label>
                        <select id="process_stage" name="process_stage" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Pilih tahap proses</option>
                            @foreach (['pembentukan' => 'Pembentukan', 'destabilisasi' => 'Destabilisasi', 'agregasi' => 'Agregasi', 'pemisahan' => 'Pemisahan'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('process_stage') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('process_stage') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sampled_at" class="block text-sm font-medium text-gray-700">Tanggal pengambilan sampel</label>
                        <input id="sampled_at" type="date" name="sampled_at" value="{{ old('sampled_at') }}" max="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('sampled_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="lab_name" class="block text-sm font-medium text-gray-700">Nama laboratorium <span class="font-normal text-gray-500">(opsional)</span></label>
                        <input id="lab_name" type="text" name="lab_name" value="{{ old('lab_name') }}" maxlength="150" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('lab_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section>
                    <h2 class="text-base font-semibold text-neutral">Hasil pengujian</h2>
                    <p class="mt-1 text-sm text-neutral-500">Isi parameter yang tertera pada hasil lab. Parameter yang tidak diukur boleh dikosongkan.</p>
                    <div class="mt-4 grid gap-6 sm:grid-cols-2">
                        @foreach (['ph' => ['pH', '14'], 'bod' => ['BOD', ''], 'cod' => ['COD', ''], 'tss' => ['TSS', ''], 'oil_grease' => ['Minyak dan lemak', '']] as $name => [$label, $max])
                            <div>
                                <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
                                <input id="{{ $name }}" type="number" name="{{ $name }}" value="{{ old($name) }}" min="0" @if ($max !== '') max="{{ $max }}" @endif step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                @error($name) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700">Catatan <span class="font-normal text-gray-500">(opsional)</span></label>
                    <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">{{ old('notes') }}</textarea>
                    @error('notes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-gray-200 pt-6">
                    <a href="{{ route('lab-data.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-gray-700 transition hover:bg-gray-50">Batal</a>
                    <button type="submit" @disabled($businesses->isEmpty()) class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 disabled:cursor-not-allowed disabled:opacity-50">Simpan hasil lab</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const businessSelect = document.getElementById('business_id');
        const deviceSelect = document.getElementById('device_id');
        const scheduleSelect = document.getElementById('lab_data_schedule_id');
        const wasteTypeSelect = document.getElementById('waste_type');
        const processStageSelect = document.getElementById('process_stage');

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

        const applySchedule = () => {
            const option = scheduleSelect.selectedOptions[0];
            if (!option?.value) return;

            businessSelect.value = option.dataset.businessId;
            filterDevices();
            deviceSelect.value = option.dataset.deviceId;
            wasteTypeSelect.value = option.dataset.wasteType;
            processStageSelect.value = option.dataset.processStage;
        };

        scheduleSelect.addEventListener('change', applySchedule);
        applySchedule();
    </script>
</x-app-layout>
