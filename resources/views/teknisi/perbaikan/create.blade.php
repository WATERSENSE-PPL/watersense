<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">
                    Ajukan Jadwal Perbaikan
                </h1>
                <p class="mt-1 text-sm text-neutral-600">
                    Jadwal perbaikan akan dikirim ke pelaku usaha untuk diproses persetujuannya.
                </p>
            </div>

            <a href="{{ route('teknisi.inventaris.index') }}"
                class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                Kembali ke Inventaris
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <section aria-labelledby="identitas-perangkat-judul" class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-200 pb-4">
                    <div>
                        <h2 id="identitas-perangkat-judul" class="font-semibold text-lg text-neutral">
                            Informasi Perangkat &amp; Tujuan Pengajuan
                        </h2>
                        <p class="mt-1 text-sm text-neutral-600">
                            Data diambil otomatis dari relasi perangkat, bak, dan usaha yang terdaftar.
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $maintenanceStatus['badge_class'] }}">
                        {{ $maintenanceStatus['status'] }}
                    </span>
                    @if (! empty($maintenanceStatus['needs_repair']) && ! empty($maintenanceStatus['repair_label']))
                        <p class="mt-2 text-xs font-semibold text-red-700">{{ $maintenanceStatus['repair_label'] }}</p>
                    @endif
                </div>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Perangkat</dt>
                        <dd class="mt-1 text-sm font-medium text-neutral-900">
                            <span class="font-mono">{{ $device->device_code }}</span>
                            @if ($device->name)
                                <span class="block text-neutral-600 font-normal">{{ $device->name }}</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Bak Pemasangan</dt>
                        <dd class="mt-1 text-sm text-neutral-900">
                            @if ($device->tank)
                                <span class="font-medium">{{ $device->tank->name }}</span>
                                @if ($device->tank->code)
                                    <span class="block font-mono text-xs text-neutral-500">{{ $device->tank->code }}</span>
                                @endif
                            @else
                                <span class="text-neutral-500">Belum ditentukan</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Usaha / Outlet</dt>
                        <dd class="mt-1 text-sm font-medium text-neutral-900">
                            {{ $device->business->name }}
                        </dd>
                    </div>

                    <div>
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Pelaku Usaha</dt>
                        <dd class="mt-1 text-sm font-medium text-neutral-900">
                            {{ $device->business->owner->name }}
                        </dd>
                    </div>
                </dl>
            </section>

            @if ($errors->has('device'))
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    {{ $errors->first('device') }}
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                <h2 class="font-semibold text-lg text-neutral">Rencana Jadwal Perbaikan</h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Tentukan tanggal, jam pelaksanaan, dan catatan kebutuhan perbaikan untuk ditinjau pelaku usaha.
                </p>

                <form method="POST" action="{{ route('teknisi.perbaikan.store', $device) }}" class="mt-6 space-y-6">
                    @csrf

                    <div class="grid gap-6 sm:grid-cols-3">
                        <div>
                            <x-input-label for="repair_date" value="Tanggal Perbaikan" />
                            <x-text-input id="repair_date" name="repair_date" type="date"
                                class="mt-1 block w-full"
                                :value="old('repair_date', now(config('app.timezone'))->toDateString())"
                                :min="now(config('app.timezone'))->toDateString()"
                                required />
                            <x-input-error :messages="$errors->get('repair_date')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="start_time" value="Jam Mulai" />
                            <x-text-input id="start_time" name="start_time" type="time"
                                class="mt-1 block w-full"
                                :value="old('start_time', '09:00')"
                                required />
                            <x-input-error :messages="$errors->get('start_time')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="end_time" value="Jam Selesai" />
                            <x-text-input id="end_time" name="end_time" type="time"
                                class="mt-1 block w-full"
                                :value="old('end_time', '11:00')"
                                required />
                            <x-input-error :messages="$errors->get('end_time')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="notes" value="Catatan Teknisi" />
                        <textarea id="notes" name="notes" rows="4" required minlength="5" maxlength="2000"
                            placeholder="Contoh: Sensor perlu pengecekan probe dan kalibrasi ulang di lokasi."
                            class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">{{ old('notes') }}</textarea>
                        <p class="mt-1 text-xs text-neutral-500">Jelaskan alasan atau lingkup perbaikan yang akan dilakukan.</p>
                        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-neutral-200 pt-5 sm:flex-row sm:items-center sm:justify-end">
                        <a href="{{ route('teknisi.inventaris.index') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Batal
                        </a>
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Kirim Pengajuan Perbaikan
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
