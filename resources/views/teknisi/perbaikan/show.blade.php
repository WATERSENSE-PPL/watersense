<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-semibold text-xl text-neutral leading-tight">
                    Detail Pengajuan Perbaikan
                </h1>
                <p class="mt-1 text-sm text-neutral-600">
                    Tinjau status pengajuan dan proses usulan perubahan jadwal dari pelaku usaha.
                </p>
            </div>

            <a href="{{ route('teknisi.perbaikan.index') }}"
                class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-700 transition hover:bg-neutral-100 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                Daftar Pengajuan Perbaikan
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @include('perbaikan.partials.detail-card', ['repair' => $repair])

            @if ($repair->approval_status === \App\Models\Maintenance::APPROVAL_RESCHEDULE_PROPOSED)
                <section aria-labelledby="konfirmasi-usulan-judul" class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg space-y-5">
                    <div>
                        <h2 id="konfirmasi-usulan-judul" class="font-semibold text-lg text-neutral">
                            Konfirmasi Usulan Perubahan Jadwal
                        </h2>
                        <p class="mt-1 text-sm text-neutral-600">
                            Pelaku usaha mengusulkan jadwal perbaikan baru. Setujui usulan ini atau tolak dengan alasan.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('teknisi.perbaikan.approve-reschedule', $repair) }}">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Setujui Usulan Jadwal
                        </button>
                    </form>

                    <form method="POST" action="{{ route('teknisi.perbaikan.reject-reschedule', $repair) }}" class="border-t border-neutral-200 pt-5 space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="rejection_reason" value="Alasan Penolakan Usulan Jadwal" />
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" required minlength="5" maxlength="1000"
                                placeholder="Jelaskan alasan jika usulan jadwal tidak dapat dipenuhi."
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">{{ old('rejection_reason') }}</textarea>
                            <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                        </div>
                        <button type="submit"
                            class="inline-flex items-center rounded-lg bg-red-600 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                            Tolak Usulan Jadwal
                        </button>
                    </form>
                </section>
            @endif

            @if ($repair->approval_status === \App\Models\Maintenance::APPROVAL_APPROVED && $repair->status === \App\Models\Maintenance::STATUS_SCHEDULED)
                <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg space-y-3">
                    <h2 class="font-semibold text-lg text-neutral">Selesaikan Perbaikan</h2>
                    <p class="text-sm text-neutral-600">Tandai perbaikan ini selesai setelah pekerjaan di lapangan selesai dilakukan.</p>
                    <form method="POST" action="{{ route('teknisi.perbaikan.complete', $repair) }}">
                        @csrf
                        <button type="submit"
                            class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Tandai Selesai
                        </button>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
