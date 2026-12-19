<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">
                    Detail Persetujuan Jadwal Perbaikan
                </h1>
                <p class="mt-1 text-sm text-neutral-600">
                    Setujui jadwal, usulkan perubahan tanggal/jam, atau tolak pengajuan dengan alasan.
                </p>
            </div>

            <a href="{{ route('usaha.perbaikan.index') }}"
                class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                Daftar Pengajuan
            </a>
        </div>
    </x-slot>

    @php
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $dapatDiproses = $repair->approval_status === \App\Models\Maintenance::APPROVAL_PENDING
            && $repair->status === \App\Models\Maintenance::STATUS_SCHEDULED
            && ! $repair->isExpiredForApproval();
        $defaultDate = old('repair_date', $repair->scheduled_at->timezone($timezone)->toDateString());
        $defaultStart = old('start_time', $repair->scheduled_at->timezone($timezone)->format('H:i'));
        $defaultEnd = old('end_time', ($repair->end_at ?? $repair->scheduled_at->copy()->addHours(2))->timezone($timezone)->format('H:i'));
        $initialAction = match (true) {
            $errors->hasAny(['repair_date', 'start_time', 'end_time', 'proposal_notes']) => 'propose',
            $errors->has('rejection_reason') => 'reject',
            default => null,
        };
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="flex items-center gap-3 rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <path d="M22 4 12 14.01l-3-3" />
                    </svg>
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @include('perbaikan.partials.detail-card', ['repair' => $repair])

            @if ($dapatDiproses)
                <section aria-labelledby="aksi-persetujuan-judul"
                    x-data="{ action: @js($initialAction) }"
                    class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg space-y-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 id="aksi-persetujuan-judul" class="font-semibold text-lg text-neutral">
                                Tindak Lanjut Pelaku Usaha
                            </h2>
                            <p class="mt-1 text-sm text-neutral-600">
                                Pilih salah satu tindakan untuk pengajuan jadwal perbaikan ini.
                            </p>
                        </div>

                        <button type="button" x-cloak x-show="action !== null" @click="action = null"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 py-2 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 12H5" />
                                <path d="m12 19-7-7 7-7" />
                            </svg>
                            Ganti Pilihan
                        </button>
                    </div>

                    {{-- Langkah 1: Pilihan tindakan --}}
                    <div x-show="action === null" class="grid gap-4 sm:grid-cols-3">
                        <button type="button" @click="action = 'approve'"
                            class="flex flex-col items-start justify-between rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 text-left transition hover:border-primary-700 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            <div>
                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-emerald-800">
                                    Setujui
                                </span>
                                <h3 class="mt-3 text-sm font-semibold text-neutral-900">Setujui Jadwal</h3>
                                <p class="mt-1 text-xs leading-5 text-neutral-600">
                                    Konfirmasi persetujuan sesuai tanggal dan jam yang diajukan teknisi.
                                </p>
                            </div>
                            <span class="mt-4 font-mono text-xs font-semibold uppercase tracking-widest text-primary-700">
                                Pilih tindakan →
                            </span>
                        </button>

                        <button type="button" @click="action = 'propose'"
                            class="flex flex-col items-start justify-between rounded-xl border border-sky-200 bg-sky-50/50 p-4 text-left transition hover:border-secondary-700 hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-secondary-500 focus:ring-offset-2">
                            <div>
                                <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-0.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-sky-900">
                                    Ubah Jadwal
                                </span>
                                <h3 class="mt-3 text-sm font-semibold text-neutral-900">Usulkan Perubahan Jadwal</h3>
                                <p class="mt-1 text-xs leading-5 text-neutral-600">
                                    Ajukan tanggal dan jam alternatif untuk ditinjau kembali oleh teknisi.
                                </p>
                            </div>
                            <span class="mt-4 font-mono text-xs font-semibold uppercase tracking-widest text-secondary-700">
                                Pilih tindakan →
                            </span>
                        </button>

                        <button type="button" @click="action = 'reject'"
                            class="flex flex-col items-start justify-between rounded-xl border border-red-200 bg-red-50/50 p-4 text-left transition hover:border-red-600 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                            <div>
                                <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-red-700">
                                    Tolak
                                </span>
                                <h3 class="mt-3 text-sm font-semibold text-neutral-900">Tolak Pengajuan</h3>
                                <p class="mt-1 text-xs leading-5 text-neutral-600">
                                    Tolak pengajuan jadwal perbaikan dengan menyertakan alasan wajib.
                                </p>
                            </div>
                            <span class="mt-4 font-mono text-xs font-semibold uppercase tracking-widest text-red-700">
                                Pilih tindakan →
                            </span>
                        </button>
                    </div>

                    {{-- Langkah 2A: Konfirmasi Setujui Jadwal --}}
                    <div x-cloak x-show="action === 'approve'"
                        class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-5 space-y-4">
                        <div>
                            <h3 class="text-sm font-semibold text-neutral-900">Konfirmasi Setujui Jadwal</h3>
                            <p class="mt-1 text-xs text-neutral-600">
                                Anda akan menyetujui jadwal perbaikan pada
                                <span class="font-mono font-semibold text-neutral-900">
                                    {{ $repair->scheduled_at->timezone($timezone)->format('d-m-Y · H:i') }}
                                    @if ($repair->end_at)
                                        – {{ $repair->end_at->timezone($timezone)->format('H:i') }}
                                    @endif
                                </span>.
                            </p>
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                            <button type="button" @click="action = null"
                                class="inline-flex items-center justify-center rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Kembali
                            </button>
                            <form method="POST" action="{{ route('usaha.perbaikan.approve', $repair) }}">
                                @csrf
                                <button type="submit"
                                    class="inline-flex w-full items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 sm:w-auto">
                                    Konfirmasi Setujui Jadwal
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Langkah 2B: Form Usulkan Perubahan Jadwal --}}
                    <form x-cloak x-show="action === 'propose'"
                        method="POST" action="{{ route('usaha.perbaikan.propose', $repair) }}"
                        class="rounded-lg border border-sky-200 bg-sky-50/40 p-5 space-y-4">
                        @csrf
                        <div>
                            <h3 class="text-sm font-semibold text-neutral-900">Usulkan Perubahan Tanggal &amp; Jam</h3>
                            <p class="mt-0.5 text-xs text-neutral-600">
                                Jika jadwal kurang sesuai, ajukan jadwal baru. Pengajuan akan dikembalikan ke teknisi untuk disetujui.
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <x-input-label for="repair_date" value="Tanggal Usulan" />
                                <x-text-input id="repair_date" name="repair_date" type="date"
                                    class="mt-1 block w-full"
                                    :value="$defaultDate"
                                    :min="now($timezone)->toDateString()"
                                    required />
                                <x-input-error :messages="$errors->get('repair_date')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="start_time" value="Jam Mulai Usulan" />
                                <x-text-input id="start_time" name="start_time" type="time"
                                    class="mt-1 block w-full"
                                    :value="$defaultStart"
                                    required />
                                <x-input-error :messages="$errors->get('start_time')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="end_time" value="Jam Selesai Usulan" />
                                <x-text-input id="end_time" name="end_time" type="time"
                                    class="mt-1 block w-full"
                                    :value="$defaultEnd"
                                    required />
                                <x-input-error :messages="$errors->get('end_time')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="proposal_notes" value="Catatan Usulan (Opsional)" />
                            <textarea id="proposal_notes" name="proposal_notes" rows="2" maxlength="1000"
                                placeholder="Contoh: Jam operasional sedang ramai, mohon dijadwalkan sore hari."
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">{{ old('proposal_notes') }}</textarea>
                            <x-input-error :messages="$errors->get('proposal_notes')" class="mt-1" />
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                            <button type="button" @click="action = null"
                                class="inline-flex items-center justify-center rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-secondary-500 focus:ring-offset-2">
                                Kembali
                            </button>
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-secondary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-secondary-800 focus:outline-none focus:ring-2 focus:ring-secondary-500 focus:ring-offset-2">
                                Usulkan Perubahan Jadwal
                            </button>
                        </div>
                    </form>

                    {{-- Langkah 2C: Form Tolak Pengajuan --}}
                    <form x-cloak x-show="action === 'reject'"
                        method="POST" action="{{ route('usaha.perbaikan.reject', $repair) }}"
                        class="rounded-lg border border-red-200 bg-red-50/40 p-5 space-y-4">
                        @csrf
                        <div>
                            <h3 class="text-sm font-semibold text-neutral-900">Tolak Pengajuan</h3>
                            <p class="mt-0.5 text-xs text-neutral-600">
                                Sertakan alasan penolakan secara jelas agar teknisi dapat menindaklanjuti.
                            </p>
                        </div>

                        <div>
                            <x-input-label for="rejection_reason" value="Alasan Penolakan" />
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" required minlength="5" maxlength="1000"
                                placeholder="Contoh: Area IPAL sedang direnovasi hingga minggu depan."
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-red-500 focus:ring-red-500">{{ old('rejection_reason') }}</textarea>
                            <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                        </div>

                        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                            <button type="button" @click="action = null"
                                class="inline-flex items-center justify-center rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                                Kembali
                            </button>
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                                Tolak Pengajuan
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
