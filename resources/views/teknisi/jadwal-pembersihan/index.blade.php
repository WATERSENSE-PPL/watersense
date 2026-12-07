<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-neutral leading-tight">Jadwal Pembersihan Siklus Bak</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ route('teknisi.dashboard') }}"
                class="inline-flex items-center gap-1.5 rounded px-4 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 sm:px-0">
                Kembali ke dashboard
            </a>

            @if (session('status'))
                <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($tanks->isEmpty())
                <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                    <h2 class="font-semibold text-lg text-neutral">Belum ada bak aktif untuk dijadwalkan.</h2>
                    <p class="mt-1 text-sm text-neutral-600">Tambahkan atau aktifkan bak terlebih dahulu melalui menu Kelola Bak.</p>
                </section>
            @else
                <form method="POST" action="{{ route('teknisi.jadwal-pembersihan.store') }}" class="space-y-6 rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                    @csrf

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="business_id" class="block font-mono text-sm font-medium text-neutral-700">Perusahaan</label>
                            <select id="business_id" name="business_id" required data-dependent-select="tank_id"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                                <option value="">Pilih perusahaan</option>
                                @foreach ($businesses as $business)
                                    <option value="{{ $business->id }}" @selected((string) old('business_id') === (string) $business->id)>
                                        {{ $business->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('business_id')" class="mt-2" />
                        </div>

                        <div>
                            <label for="tank_id" class="block font-mono text-sm font-medium text-neutral-700">Bak pembersihan</label>
                            <select id="tank_id" name="tank_id" required @disabled(! old('business_id'))
                                data-dependent-placeholder="Pilih perusahaan terlebih dahulu"
                                data-dependent-empty="Pilih bak pembersihan"
                                data-dependent-none="Belum ada bak aktif untuk perusahaan ini"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:cursor-not-allowed disabled:bg-neutral-100">
                                <option value="">Pilih perusahaan terlebih dahulu</option>
                                @foreach ($tanks as $tank)
                                    <option value="{{ $tank->id }}" data-depends-on="{{ $tank->business_id }}"
                                        @selected((string) old('tank_id') === (string) $tank->id)>
                                        {{ $tank->code }} — {{ $tank->name }} ({{ $tank->type_label }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('tank_id')" class="mt-2" />
                        </div>
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <label for="scheduled_at" class="block font-mono text-sm font-medium text-neutral-700">Jadwal pertama</label>
                            <input id="scheduled_at" name="scheduled_at" type="datetime-local" required
                                min="{{ now()->format('Y-m-d\TH:i') }}"
                                value="{{ old('scheduled_at', now()->addDay()->format('Y-m-d\TH:i')) }}"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <x-input-error :messages="$errors->get('scheduled_at')" class="mt-2" />
                        </div>

                        <div>
                            <label for="cycle_days" class="block font-mono text-sm font-medium text-neutral-700">Ulangi setiap (hari)</label>
                            <input id="cycle_days" name="cycle_days" type="number" min="1" max="65535" required
                                value="{{ old('cycle_days', 30) }}"
                                class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                            <p class="mt-1 text-sm text-neutral-600">Contoh: 30 untuk pembersihan setiap 30 hari.</p>
                            <x-input-error :messages="$errors->get('cycle_days')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-neutral-200 pt-5">
                        <button type="submit"
                            class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Simpan jadwal
                        </button>
                    </div>
                </form>
            @endif

            <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h2 class="font-semibold text-lg text-neutral">Jadwal aktif</h2>
                    <p class="mt-1 text-sm text-neutral-600">Jadwal pembersihan siklus bak yang dapat dilihat oleh pelaku usaha terkait. Pengingat dikirim ke notifikasi {{ config('maintenance.reminder_lead_hours') }} jam sebelum jadwal berikutnya.</p>
                </div>

                @if ($maintenances->isEmpty())
                    <p class="px-6 py-8 text-sm text-neutral-600">Belum ada jadwal pembersihan bak.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Usaha</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Bak</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Jadwal pertama</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Siklus</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Jadwal berikutnya</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Dibuat oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach ($maintenances as $maintenance)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $maintenance->tank->business->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $maintenance->tank->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $maintenance->scheduled_at->format('d M Y, H:i') }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">Setiap {{ $maintenance->cycle_days }} hari</td>
                                        @php
                                            $berikutnya = $maintenance->nextDueAt();
                                            $segera = $berikutnya && $berikutnya->lte(now()->addHours(config('maintenance.reminder_lead_hours')));
                                        @endphp
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">
                                            @if ($berikutnya)
                                                <span>{{ $berikutnya->format('d M Y, H:i') }}</span>
                                                @if ($segera)
                                                    <span class="ml-2 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-300">Segera</span>
                                                @endif
                                            @else
                                                <span class="text-neutral-500">Tidak ada</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $maintenance->creator->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-neutral-200 px-6 py-4">{{ $maintenances->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
