<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-semibold leading-tight text-neutral">Catat Pembacaan Sensor</h1>
            <p class="mt-1 text-sm text-neutral-500">Pembacaan yang disimpan akan diperiksa untuk mendeteksi kondisi anomali.</p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($devices->isEmpty())
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                    <p class="font-semibold">Belum ada perangkat untuk menerima pembacaan.</p>
                    <p class="mt-1">Daftarkan perangkat sensor terlebih dahulu, lalu kembali ke halaman ini.</p>
                    <a href="{{ route('teknisi.perangkat.index') }}" class="mt-3 inline-flex font-semibold underline">Buka perangkat sensor</a>
                </div>
            @endif

            <form method="POST" action="{{ route('teknisi.sensor-data.store') }}" class="space-y-8 rounded-lg bg-white p-6 shadow-sm sm:p-8">
                @csrf

                @if ($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                        <p class="font-semibold">Periksa kembali pembacaan yang dimasukkan:</p>
                        <ul class="mt-2 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="device_id" class="block text-sm font-medium text-gray-700">Perangkat sensor</label>
                    <select id="device_id" name="device_id" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        <option value="">Pilih perangkat</option>
                        @foreach ($devices as $device)
                            <option value="{{ $device->id }}" @selected(old('device_id') == $device->id)>
                                {{ $device->device_code }} — {{ $device->business?->name ?? 'Tanpa usaha' }}
                            </option>
                        @endforeach
                    </select>
                    @error('device_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <h2 class="text-base font-semibold text-neutral">Parameter kualitas air</h2>
                    <p class="mt-1 text-sm text-neutral-500">Isi minimal satu parameter. Nilai di luar rentang normal akan menghasilkan notifikasi untuk pemilik usaha terkait.</p>

                    <div class="mt-4 grid gap-6 sm:grid-cols-2">
                        @foreach ([
                            'ph' => ['pH', '0', '14', '0.01'],
                            'turbidity' => ['Kekeruhan (NTU)', '0', '', '0.01'],
                            'tds' => ['TDS (ppm)', '0', '', '0.01'],
                            'temperature' => ['Suhu (°C)', '-10', '100', '0.1'],
                        ] as $name => [$label, $min, $max, $step])
                            <div>
                                <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ $label }}</label>
                                <input id="{{ $name }}" type="number" name="{{ $name }}" value="{{ old($name) }}"
                                    min="{{ $min }}" @if ($max !== '') max="{{ $max }}" @endif step="{{ $step }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                @error($name) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-lg bg-gray-50 p-4">
                    <h3 class="text-sm font-semibold text-neutral">Batas deteksi</h3>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="text-gray-500">pH normal</dt>
                            <dd class="font-medium text-gray-800">{{ $thresholds['ph']['min'] }}–{{ $thresholds['ph']['max'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Kekeruhan warning / kritis</dt>
                            <dd class="font-medium text-gray-800">{{ $thresholds['turbidity']['warning'] }} / {{ $thresholds['turbidity']['critical'] }} NTU</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">TDS warning / kritis</dt>
                            <dd class="font-medium text-gray-800">{{ $thresholds['tds']['warning'] }} / {{ $thresholds['tds']['critical'] }} ppm</dd>
                        </div>
                    </dl>
                </div>

                <div class="flex justify-end border-t border-gray-200 pt-6">
                    <button type="submit" @disabled($devices->isEmpty())
                        class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 disabled:cursor-not-allowed disabled:opacity-50">
                        Simpan dan periksa anomali
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
