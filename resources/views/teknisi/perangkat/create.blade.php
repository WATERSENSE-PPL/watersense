<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Daftarkan Perangkat Sensor
        </h2>
    </x-slot>

    @php
        // Field yang dicek untuk ringkasan error, sesuai urutan form.
        $labelField = [
            'business_id' => 'Usaha',
            'device_code' => 'Kode perangkat',
            'name' => 'Nama perangkat',
            'tank_id' => 'Bak pemasangan',
            'installed_at' => 'Tanggal pemasangan',
        ];
        $fieldError = array_intersect_key($labelField, $errors->getMessages());

        $describedBy = fn (string $field) => trim("{$field}-hint ".($errors->has($field) ? "{$field}-error" : ''));
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ route('teknisi.perangkat.index') }}"
                class="inline-flex items-center gap-1.5 rounded font-mono text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Daftar perangkat
            </a>

            @if ($businesses->isEmpty())
                <div class="flex gap-3 rounded-lg bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200" role="alert">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 8v4M12 16h.01" />
                    </svg>
                    <p>
                        <span class="font-semibold">Belum ada data usaha.</span>
                        Tambahkan kawasan dan usaha di <a class="font-semibold underline" href="{{ route('teknisi.master.index') }}">Master Data</a> sebelum mendaftarkan perangkat.
                    </p>
                </div>
            @elseif ($tanks->isEmpty())
                <div class="flex gap-3 rounded-lg bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200" role="alert">
                    <p>Belum ada bak aktif. Tambahkan atau aktifkan bak terlebih dahulu di menu Kelola Bak.</p>
                </div>
            @endif

            @if ($fieldError)
                <div x-data x-init="$el.focus()" tabindex="-1" role="alert" aria-labelledby="ringkasan-error-judul"
                    class="rounded-lg bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-200 focus:outline-none focus:ring-2 focus:ring-red-500">
                    <p id="ringkasan-error-judul" class="font-semibold">Periksa kembali {{ count($fieldError) }} isian berikut:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($fieldError as $field => $label)
                            <li>
                                <a href="#{{ $field }}" class="underline hover:text-red-900">{{ $label }}</a>:
                                {{ $errors->first($field) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold text-lg text-neutral">Data perangkat</h3>
                <p class="mt-1 text-sm text-neutral-600">Semua isian wajib diisi.</p>

                <form method="POST" action="{{ route('teknisi.perangkat.store') }}"
                    x-data="{ menyimpan: false }" @submit="menyimpan = true" class="mt-6">
                    @csrf

                    <fieldset @disabled($businesses->isEmpty() || $tanks->isEmpty()) class="grid gap-6 md:grid-cols-2">
                        <legend class="sr-only">Data perangkat sensor</legend>

                        <div>
                            <x-input-label for="business_id" value="Usaha" />
                            <select id="business_id" name="business_id" required
                                aria-invalid="{{ $errors->has('business_id') ? 'true' : 'false' }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:bg-neutral-100">
                                <option value="">Pilih usaha</option>
                                @foreach ($businesses as $business)
                                    <option value="{{ $business->id }}" @selected((string) old('business_id') === (string) $business->id)>{{ $business->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('business_id')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="device_code" value="Kode perangkat" />
                            <x-text-input id="device_code" name="device_code" type="text" class="mt-1 block w-full font-mono uppercase placeholder:font-sans placeholder:normal-case disabled:cursor-not-allowed disabled:bg-neutral-100 aria-[invalid=true]:border-red-500"
                                :value="old('device_code')" required maxlength="50" autocomplete="off" spellcheck="false"
                                placeholder="Contoh: EC-OUT-01"
                                :aria-invalid="$errors->has('device_code') ? 'true' : 'false'"
                                :aria-describedby="$describedBy('device_code')" />
                            <p id="device_code-hint" class="mt-1 text-xs text-neutral-500">Kode unik yang tertera pada perangkat, tanpa spasi.</p>
                            <x-input-error id="device_code-error" :messages="$errors->get('device_code')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="name" value="Nama perangkat" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full disabled:cursor-not-allowed disabled:bg-neutral-100 aria-[invalid=true]:border-red-500"
                                :value="old('name')" required maxlength="100"
                                placeholder="Contoh: Sensor kualitas air outlet"
                                :aria-invalid="$errors->has('name') ? 'true' : 'false'"
                                :aria-describedby="$describedBy('name')" />
                            <p id="name-hint" class="mt-1 text-xs text-neutral-500">Nama yang mudah dikenali di lapangan.</p>
                            <x-input-error id="name-error" :messages="$errors->get('name')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="tank_id" value="Bak pemasangan" />
                            <select id="tank_id" name="tank_id" required
                                aria-invalid="{{ $errors->has('tank_id') ? 'true' : 'false' }}"
                                aria-describedby="{{ $describedBy('tank_id') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:bg-neutral-100 aria-[invalid=true]:border-red-500">
                                <option value="" disabled @selected(! old('tank_id'))>Pilih bak pemasangan</option>
                                @foreach ($tanks as $tank)
                                    <option value="{{ $tank->id }}" data-business-id="{{ $tank->business_id }}" @selected((string) old('tank_id') === (string) $tank->id)>
                                        {{ $tank->business->name }} — {{ $tank->code }} - {{ $tank->name }} ({{ $tank->type_label }})
                                    </option>
                                @endforeach
                            </select>
                            <p id="tank_id-hint" class="mt-1 text-xs text-neutral-500">Pilih bak aktif tempat perangkat sensor dipasang.</p>
                            <x-input-error id="tank_id-error" :messages="$errors->get('tank_id')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="installed_at" value="Tanggal pemasangan" />
                            <x-text-input id="installed_at" name="installed_at" type="date" class="mt-1 block w-full disabled:cursor-not-allowed disabled:bg-neutral-100 aria-[invalid=true]:border-red-500"
                                :value="old('installed_at', now()->toDateString())" :max="now()->toDateString()" required
                                :aria-invalid="$errors->has('installed_at') ? 'true' : 'false'"
                                :aria-describedby="$describedBy('installed_at')" />
                            <p id="installed_at-hint" class="mt-1 text-xs text-neutral-500">Tidak boleh setelah hari ini.</p>
                            <x-input-error id="installed_at-error" :messages="$errors->get('installed_at')" class="mt-1" />
                        </div>

                        <div class="flex gap-3 rounded-lg bg-secondary-50 p-4 text-sm text-secondary-800 md:col-span-2">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" />
                                <path d="M12 16v-4M12 8h.01" />
                            </svg>
                            <p>Perangkat baru berstatus <span class="font-semibold">Offline</span> sampai perangkat mengirim data pertamanya ke sistem.</p>
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end md:col-span-2">
                            <a href="{{ route('teknisi.perangkat.index') }}"
                                class="inline-flex items-center justify-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Batal
                            </a>
                            <button type="submit" :disabled="menyimpan"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                                <svg x-show="menyimpan" style="display: none" class="h-4 w-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                    <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                                <span x-text="menyimpan ? 'Menyimpan…' : 'Simpan Perangkat'">Simpan Perangkat</span>
                            </button>
                        </div>
                    </fieldset>
                </form>
            </section>
        </div>
    </div>
    <script>
        const businessSelect = document.getElementById('business_id');
        const tankSelect = document.getElementById('tank_id');

        const filterTanks = () => {
            for (const option of tankSelect.options) {
                if (!option.value) continue;

                const available = option.dataset.businessId === businessSelect.value;
                option.hidden = !available;
                if (!available && option.selected) tankSelect.value = '';
            }

            tankSelect.disabled = !businessSelect.value;
        };

        businessSelect.addEventListener('change', filterTanks);
        filterTanks();
    </script>
</x-app-layout>
