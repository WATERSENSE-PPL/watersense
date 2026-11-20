<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-neutral leading-tight">Catat Hasil Perbaikan</h1>
    </x-slot>

    @php
        $namaPerangkat = fn ($device) => $device->name ? $device->name.' ('.$device->device_code.')' : $device->device_code;
        $kelasInput = 'mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500';
        $perangkatTerpilih = old('device_id', $incident?->device_id);
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ route('teknisi.riwayat.index') }}"
                class="inline-flex items-center gap-1.5 rounded px-4 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 sm:px-0">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Riwayat perawatan
            </a>

            @if ($devices->isEmpty())
                <section class="flex flex-col items-center rounded-lg bg-white px-6 py-14 text-center shadow-sm sm:rounded-lg">
                    <h2 class="font-semibold text-lg text-neutral">Belum ada perangkat untuk dicatat.</h2>
                    <p class="mt-1 max-w-md text-sm text-neutral-600">Riwayat perawatan selalu terkait satu perangkat. Daftarkan perangkat sensor dulu.</p>
                    <a href="{{ route('teknisi.perangkat.create') }}"
                        class="mt-6 inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Daftarkan perangkat
                    </a>
                </section>
            @else
                <form method="POST" action="{{ route('teknisi.riwayat.store') }}" class="space-y-6 rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                    @csrf

                    @if ($incident)
                        <div class="rounded-lg bg-neutral-50 p-4 text-sm text-neutral-700" role="note">
                            <p class="font-semibold text-neutral-900">Terkait insiden #{{ $incident->id }}</p>
                            <p class="mt-1">Parameter {{ $incident->parameter }} pada perangkat {{ $incident->device->device_code }}. Catatan ini akan tertaut ke insiden tersebut.</p>
                        </div>
                        <input type="hidden" name="incident_id" value="{{ $incident->id }}">
                    @endif

                    <div>
                        <label for="device_id" class="block font-mono text-sm font-medium text-neutral-700">Perangkat</label>
                        <select id="device_id" name="device_id" required class="{{ $kelasInput }}">
                            <option value="">Pilih perangkat</option>
                            @foreach ($devices as $device)
                                <option value="{{ $device->id }}" @selected((int) $perangkatTerpilih === $device->id)>{{ $namaPerangkat($device) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('device_id')" class="mt-2" />
                        <x-input-error :messages="$errors->get('incident_id')" class="mt-2" />
                    </div>

                    <div>
                        <label for="performed_at" class="block font-mono text-sm font-medium text-neutral-700">Tanggal pengerjaan</label>
                        <input id="performed_at" name="performed_at" type="date" required
                            value="{{ old('performed_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}"
                            class="{{ $kelasInput }} sm:max-w-xs">
                        <x-input-error :messages="$errors->get('performed_at')" class="mt-2" />
                    </div>

                    <div>
                        <label for="action" class="block font-mono text-sm font-medium text-neutral-700">Tindakan yang dilakukan</label>
                        <input id="action" name="action" type="text" required maxlength="150" value="{{ old('action') }}"
                            class="{{ $kelasInput }}" aria-describedby="action-bantuan"
                            placeholder="Contoh: Ganti probe pH dan kalibrasi ulang">
                        <p id="action-bantuan" class="mt-1 text-sm text-neutral-600">Satu kalimat ringkas, maksimal 150 karakter.</p>
                        <x-input-error :messages="$errors->get('action')" class="mt-2" />
                    </div>

                    <div>
                        <label for="details" class="block font-mono text-sm font-medium text-neutral-700">Rincian pekerjaan</label>
                        <textarea id="details" name="details" rows="6" required minlength="10" maxlength="2000"
                            class="{{ $kelasInput }}" aria-describedby="details-bantuan">{{ old('details') }}</textarea>
                        <p id="details-bantuan" class="mt-1 text-sm text-neutral-600">Apa penyebabnya, apa yang diganti atau disetel, dan kondisi perangkat setelahnya. Minimal 10 karakter.</p>
                        <x-input-error :messages="$errors->get('details')" class="mt-2" />
                    </div>

                    <fieldset>
                        <legend class="block font-mono text-sm font-medium text-neutral-700">Hasil pekerjaan</legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-3">
                            @foreach ($results as $nilai => $hasil)
                                <div>
                                    <input id="result-{{ $nilai }}" type="radio" name="result" value="{{ $nilai }}" class="peer sr-only"
                                        @checked(old('result') === $nilai) required>
                                    <label for="result-{{ $nilai }}"
                                        class="block h-full cursor-pointer rounded-lg border border-neutral-300 p-4 text-sm transition hover:bg-neutral-50 peer-checked:border-primary-700 peer-checked:bg-primary-50 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 peer-focus-visible:ring-offset-2">
                                        <span class="block font-semibold text-neutral-900">{{ $hasil['label'] }}</span>
                                        <span class="mt-1 block text-neutral-600">{{ $hasil['hint'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('result')" class="mt-2" />
                    </fieldset>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-neutral-200 pt-5">
                        <a href="{{ route('teknisi.riwayat.index') }}"
                            class="inline-flex items-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Batal
                        </a>
                        <button type="submit"
                            class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Simpan riwayat
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
