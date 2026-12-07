<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-neutral leading-tight">Terbitkan Surat ke Pemilik Usaha</h1>
    </x-slot>

    @php
        $jumlahKritis = $violations->where('severity', 'critical')->count();
        $pilihan = old('type', 'warning');
        $kelasInput = 'mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500';
        $rekapUrl = route('pengawas.pelanggaran.index', ['bulan' => $period->key()]);
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ $rekapUrl }}"
                class="inline-flex items-center gap-1.5 rounded px-4 font-mono sm:px-0 text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Daftar pelanggaran
            </a>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg" aria-labelledby="judul-pelanggaran">
                <h2 id="judul-pelanggaran" class="border-b border-neutral-200 px-6 py-4 font-semibold text-neutral">Laporan pelanggaran yang dirujuk</h2>
                <dl class="divide-y divide-neutral-200">
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-600">Usaha</dt>
                        <dd class="text-sm text-neutral-900 sm:col-span-2">
                            {{ $business->name }}
                            <span class="block text-neutral-600">Pemilik: {{ $business->owner->name }}</span>
                        </dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-600">Kawasan</dt>
                        <dd class="text-sm text-neutral-900 sm:col-span-2">{{ $business->area?->name ?? 'Belum ditentukan' }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-600">Alamat</dt>
                        <dd class="text-sm text-neutral-900 sm:col-span-2">{{ $business->address ?: 'Belum diisi' }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-600">Jangka waktu</dt>
                        <dd class="text-sm text-neutral-900 sm:col-span-2">{{ $period->rangeLabel() }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-600">Ringkasan</dt>
                        <dd class="text-sm text-neutral-900 sm:col-span-2">
                            {{ $violations->count() }} pelanggaran
                            <span class="font-semibold text-red-800">({{ $jumlahKritis }} kritis)</span>
                        </dd>
                    </div>
                </dl>
                <x-tabel-pelanggaran :violations="$violations" :period="$period" :caption="'Pelanggaran '.$business->name.', '.$period->rangeLabel()"
                    class="border-t border-neutral-200" />
            </section>

            <form id="form-surat" method="POST" action="{{ route('pengawas.surat.store', ['business' => $business, 'period' => $period->key()]) }}"
                x-data="{ busy: false, send() { this.busy = true; document.getElementById('form-surat').submit(); } }"
                @submit.prevent="$dispatch('open-modal', 'konfirmasi-surat')"
                class="space-y-6 rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                @csrf

                <fieldset>
                    <legend class="block font-mono text-sm font-medium text-neutral-700">Jenis surat</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        @foreach ($types as $nilai => $jenis)
                            <div>
                                <input id="type-{{ $nilai }}" type="radio" name="type" value="{{ $nilai }}" class="peer sr-only" @checked($pilihan === $nilai) required>
                                <label for="type-{{ $nilai }}"
                                    class="block cursor-pointer rounded-lg border border-neutral-300 p-4 text-sm transition hover:bg-neutral-50 peer-checked:border-primary-700 peer-checked:bg-primary-50 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 peer-focus-visible:ring-offset-2">
                                    <span class="block font-semibold text-neutral-900">{{ $jenis['label'] }}</span>
                                    <span class="mt-1 block text-neutral-600">
                                        {{ $nilai === 'warning'
                                            ? 'Menyatakan pelanggaran dan meminta perbaikan.'
                                            : 'Menyarankan langkah perbaikan tanpa teguran.' }}
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('type')" class="mt-2" />
                </fieldset>

                <div>
                    <label for="subject" class="block font-mono text-sm font-medium text-neutral-700">Perihal</label>
                    <input id="subject" name="subject" type="text" value="{{ old('subject') }}" maxlength="150" required
                        class="{{ $kelasInput }}" aria-describedby="subject-bantuan">
                    <p id="subject-bantuan" class="mt-1 text-sm text-neutral-600">Ringkas, maksimal 150 karakter.</p>
                    <x-input-error :messages="$errors->get('subject')" class="mt-2" />
                </div>

                <div>
                    <label for="body" class="block font-mono text-sm font-medium text-neutral-700">Isi surat</label>
                    <textarea id="body" name="body" rows="8" minlength="20" maxlength="3000" required
                        class="{{ $kelasInput }}" aria-describedby="body-bantuan">{{ old('body') }}</textarea>
                    <p id="body-bantuan" class="mt-1 text-sm text-neutral-600">Jelaskan pelanggaran dan tindakan yang diminta. Minimal 20 karakter.</p>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />
                </div>

                <div>
                    <label for="follow_up_deadline" class="block font-mono text-sm font-medium text-neutral-700">Batas tindak lanjut (opsional)</label>
                    <input id="follow_up_deadline" name="follow_up_deadline" type="date" value="{{ old('follow_up_deadline') }}"
                        min="{{ now()->addDay()->toDateString() }}" class="{{ $kelasInput }} sm:max-w-xs">
                    <x-input-error :messages="$errors->get('follow_up_deadline')" class="mt-2" />
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-neutral-200 pt-5">
                    <a href="{{ $rekapUrl }}"
                        class="inline-flex items-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Terbitkan surat
                    </button>
                </div>

                <x-modal name="konfirmasi-surat" maxWidth="md">
                    <div class="p-6" role="alertdialog" aria-labelledby="judul-konfirmasi" aria-describedby="isi-konfirmasi">
                        <h2 id="judul-konfirmasi" class="text-lg font-semibold text-neutral">Terbitkan surat ke {{ $business->owner->name }}?</h2>
                        <p id="isi-konfirmasi" class="mt-2 text-sm leading-6 text-neutral-700">
                            Surat untuk laporan {{ $period->label() }} langsung masuk ke akun pemilik {{ $business->name }}. Setelah terbit, isinya tidak bisa diubah atau ditarik.
                        </p>
                        <div class="mt-6 flex flex-wrap justify-end gap-3">
                            <button type="button" x-on:click="$dispatch('close')"
                                class="inline-flex items-center rounded-lg border border-neutral-300 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Periksa lagi
                            </button>
                            <button type="button" x-on:click="send()" x-bind:disabled="busy"
                                class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                                <span x-show="!busy">Ya, terbitkan</span>
                                <span x-show="busy" x-cloak>Menerbitkan...</span>
                            </button>
                        </div>
                    </div>
                </x-modal>
            </form>
        </div>
    </div>
</x-app-layout>
