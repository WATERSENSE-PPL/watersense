<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Detail Insiden
        </h2>
    </x-slot>

    @php
        // Status mengikuti enum kolom incidents.status (WAT-6).
        $statusInsiden = [
            'open' => ['label' => 'Terbuka', 'kelas' => 'bg-neutral-100 text-neutral-700', 'titik' => 'bg-neutral-400'],
            'acknowledged' => ['label' => 'Dikonfirmasi', 'kelas' => 'bg-primary-100 text-primary-800', 'titik' => 'bg-primary-700'],
            'in_progress' => ['label' => 'Dikerjakan', 'kelas' => 'bg-tertiary-100 text-tertiary-800', 'titik' => 'bg-tertiary-600'],
            'resolved' => ['label' => 'Selesai', 'kelas' => 'bg-secondary-100 text-secondary-800', 'titik' => 'bg-secondary-600'],
        ];

        // Tingkat keparahan mengikuti enum kolom incidents.severity (WAT-6).
        $tingkatInsiden = [
            'warning' => ['label' => 'Peringatan', 'kelas' => 'bg-tertiary-100 text-tertiary-800'],
            'critical' => ['label' => 'Kritis', 'kelas' => 'bg-primary-700 text-white'],
        ];

        $status = $statusInsiden[$incident->status]
            ?? ['label' => ucfirst($incident->status), 'kelas' => 'bg-neutral-100 text-neutral-700', 'titik' => 'bg-neutral-400'];
        $tingkat = $tingkatInsiden[$incident->severity]
            ?? ['label' => ucfirst($incident->severity), 'kelas' => 'bg-neutral-100 text-neutral-700'];
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ route('teknisi.insiden.index') }}"
                class="inline-flex items-center gap-1.5 rounded font-mono text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                Daftar insiden
            </a>

            @if (session('status'))
                <div class="flex items-center gap-3 rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <path d="M22 4 12 14.01l-3-3" />
                    </svg>
                    {{ session('status') }}
                </div>
            @endif

            <section class="rounded-lg bg-white shadow-sm sm:rounded-lg">
                <dl class="divide-y divide-neutral-200">
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Perangkat</dt>
                        <dd class="font-mono text-sm font-medium text-neutral-900 sm:col-span-2">{{ $incident->device->device_code }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Bak</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">
                            @if ($incident->device?->tank)
                                {{ $incident->device->tank->name }}
                                <span class="ml-1 font-mono text-xs text-neutral-500">{{ $incident->device->tank->code }}</span>
                            @else
                                Belum dipasang ke bak
                            @endif
                        </dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Usaha</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->business->name }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Parameter</dt>
                        <dd class="font-mono text-sm text-neutral-700 sm:col-span-2">{{ $incident->parameter }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Nilai</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->value }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Ambang Batas</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->threshold ?? '—' }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Tingkat</dt>
                        <dd class="sm:col-span-2">
                            <span class="inline-flex items-center rounded-full px-3 py-1 font-mono text-xs {{ $tingkat['kelas'] }}">
                                {{ $tingkat['label'] }}
                            </span>
                        </dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Status</dt>
                        <dd class="sm:col-span-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-xs {{ $status['kelas'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $status['titik'] }}" aria-hidden="true"></span>
                                {{ $status['label'] }}
                            </span>
                        </dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Waktu dibuat</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->created_at->format('d-m-Y H:i') }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Ditangani oleh</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->handler?->name ?? '—' }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Dikonfirmasi pada</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->acknowledged_at?->format('d-m-Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Selesai pada</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->resolved_at?->format('d-m-Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid gap-1 px-6 py-4 sm:grid-cols-3">
                        <dt class="font-mono text-xs uppercase tracking-widest text-neutral-500">Catatan penyelesaian</dt>
                        <dd class="text-sm text-neutral-700 sm:col-span-2">{{ $incident->resolution_notes ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            @if ($incident->status === 'open')
                <form action="{{ route('teknisi.insiden.acknowledge', $incident) }}" method="POST" class="flex justify-end">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Konfirmasi (Acknowledge)
                    </button>
                </form>
            @elseif ($incident->status === 'acknowledged')
                <form action="{{ route('teknisi.insiden.start-progress', $incident) }}" method="POST" class="flex justify-end">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Mulai Penanganan
                    </button>
                </form>
            @elseif ($incident->status === 'in_progress')
                <section class="rounded-lg bg-white shadow-sm sm:rounded-lg">
                    @if ($errors->has('resolution_notes'))
                        <div x-data x-init="$el.focus()" tabindex="-1" role="alert" aria-labelledby="ringkasan-catatan-judul"
                            class="rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800 ring-1 ring-tertiary-200 focus:outline-none focus:ring-2 focus:ring-tertiary-500">
                            <p id="ringkasan-catatan-judul" class="font-semibold">Periksa kembali isian berikut:</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5">
                                <li>
                                    <a href="#resolution_notes" class="underline hover:text-tertiary-900">Catatan penyelesaian</a>:
                                    {{ $errors->first('resolution_notes') }}
                                </li>
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('teknisi.insiden.resolve', $incident) }}" method="POST" class="p-6">
                        @csrf

                        <div>
                            <x-input-label for="resolution_notes" value="Catatan Penyelesaian" />
                            <textarea id="resolution_notes" name="resolution_notes" rows="4" required maxlength="1000"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:cursor-not-allowed disabled:bg-neutral-100"
                                placeholder="Contoh: Sensor diganti dan dikalibrasi ulang.">{{ old('resolution_notes') }}</textarea>
                            <p id="resolution_notes-hint" class="mt-1 text-xs text-neutral-500">Tindakan yang dilakukan untuk menormalkan pembacaan sensor.</p>
                            <x-input-error id="resolution_notes-error" :messages="$errors->get('resolution_notes')" class="mt-1" />
                        </div>

                        <div class="mt-6 flex justify-end">
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Tandai Selesai
                            </button>
                        </div>
                    </form>
                </section>
            @else
                <p class="text-sm text-neutral-600">Insiden telah selesai.</p>
            @endif

            @if (in_array($incident->status, ['in_progress', 'resolved'], true))
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                    <p class="text-sm text-neutral-700">Sudah memperbaiki perangkat ini? Simpan hasilnya ke riwayat perawatan.</p>
                    <a href="{{ route('teknisi.riwayat.create', ['incident' => $incident->id]) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        Catat perbaikan
                    </a>
                </div>
            @endif

            <section class="rounded-lg bg-white shadow-sm sm:rounded-lg">
                @if ($errors->has('photo'))
                    <div x-data x-init="$el.focus()" tabindex="-1" role="alert" aria-labelledby="ringkasan-foto-judul"
                        class="rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800 ring-1 ring-tertiary-200 focus:outline-none focus:ring-2 focus:ring-tertiary-500">
                        <p id="ringkasan-foto-judul" class="font-semibold">Periksa kembali isian berikut:</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            <li>
                                <a href="#photo" class="underline hover:text-tertiary-900">Foto bukti</a>:
                                {{ $errors->first('photo') }}
                            </li>
                        </ul>
                    </div>
                @endif

                <div class="p-6">
                    <h3 class="font-semibold text-lg text-neutral">Foto Bukti Servis</h3>
                    <p class="mt-1 text-sm text-neutral-600">JPG atau PNG, maksimal 2 MB per unggahan.</p>

                    @if ($incident->photos->isNotEmpty())
                        <ul class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ($incident->photos as $foto)
                                <li>
                                    <img src="{{ Storage::disk('public')->url($foto->photo_path) }}" alt="Foto bukti servis"
                                        class="w-full rounded-lg ring-1 ring-neutral-200">
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-4 text-sm text-neutral-600">Belum ada foto bukti servis.</p>
                    @endif

                    <form action="{{ route('teknisi.insiden.store-photo', $incident) }}" method="POST"
                        enctype="multipart/form-data" class="mt-6">
                        @csrf

                        <div>
                            <x-input-label for="photo" value="Foto Bukti" />
                            <input id="photo" type="file" name="photo" accept="image/jpeg,image/png" required
                                class="mt-1 block w-full text-sm text-neutral-900 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary-700 file:px-3 file:py-2 file:font-mono file:text-xs file:font-semibold file:uppercase file:tracking-widest file:text-white hover:file:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2" />
                            <p id="photo-hint" class="mt-1 text-xs text-neutral-500">Unggah satu foto bukti sekali unggah.</p>
                            <x-input-error id="photo-error" :messages="$errors->get('photo')" class="mt-1" />
                        </div>

                        <div class="mt-6 flex justify-end">
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Unggah Foto Bukti
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
