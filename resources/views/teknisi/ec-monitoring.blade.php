<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Monitoring EC Real-time
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-lg bg-tertiary-100 p-4 text-sm text-tertiary-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg" aria-live="polite">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="font-mono text-xs uppercase tracking-widest text-neutral-500">Pembacaan terbaru</p>
                        <p class="mt-2 text-4xl font-bold text-neutral">
                            <span id="ec-value">{{ $latestReading?->ec_value ?? '--' }}</span>
                            <span class="text-lg font-medium">µS/cm</span>
                        </p>
                        <p id="ec-sensor" class="mt-2 text-sm text-neutral-600">
                            {{ $latestReading?->sensor_name ?? 'Belum ada data sensor' }}
                        </p>
                        <p id="ec-measured-at" class="mt-1 text-sm text-neutral-500">
                            {{ $latestReading?->measured_at?->format('d-m-Y H:i:s') ?? 'Menunggu pembacaan pertama' }}
                        </p>
                    </div>
                    <span id="ec-connection" class="rounded-full bg-neutral-100 px-3 py-1 font-mono text-xs text-neutral-600">
                        Memuat status...
                    </span>
                </div>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold text-lg text-neutral">Catat Pembacaan EC</h3>
                <p class="mt-1 text-sm text-neutral-600">Waktu laporan dicatat otomatis saat Anda menyimpan pembacaan.</p>

                <form method="POST" action="{{ route('teknisi.ec.store') }}" class="mt-5 grid gap-4 md:grid-cols-2">
                    @csrf
                    <div>
                        <label for="sensor_name" class="block text-sm font-medium text-neutral-700">Nama sensor</label>
                        <input id="sensor_name" name="sensor_name" type="text" value="{{ old('sensor_name', 'Sensor EC') }}" required maxlength="100"
                            class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('sensor_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ec_value" class="block text-sm font-medium text-neutral-700">EC (µS/cm)</label>
                        <input id="ec_value" name="ec_value" type="number" min="0" max="99999999.99" step="0.01" value="{{ old('ec_value') }}" required
                            class="mt-1 block w-full rounded-md border-neutral-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                        @error('ec_value') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-primary-700 px-4 py-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-white hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                            Simpan Pembacaan
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>

    <script>
        const latestReadingUrl = @json(route('teknisi.ec.latest'));
        const connectionStatus = document.getElementById('ec-connection');

        async function refreshEcReading() {
            try {
                const response = await fetch(latestReadingUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();
                if (payload.reading) {
                    document.getElementById('ec-value').textContent = Number(payload.reading.ec_value).toFixed(2);
                    document.getElementById('ec-sensor').textContent = payload.reading.sensor_name;
                    document.getElementById('ec-measured-at').textContent =
                        new Date(payload.reading.measured_at).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta' });
                }

                connectionStatus.textContent = payload.reading ? 'Terhubung · diperbarui otomatis' : 'Terhubung · belum ada data';
                connectionStatus.className = 'rounded-full bg-tertiary-100 px-3 py-1 font-mono text-xs text-tertiary-800';
            } catch (error) {
                connectionStatus.textContent = 'Gagal memuat data';
                connectionStatus.className = 'rounded-full bg-red-100 px-3 py-1 font-mono text-xs text-red-700';
                console.error('Gagal memperbarui pembacaan EC:', error);
            }
        }

        refreshEcReading();
        window.setInterval(refreshEcReading, 5000);
    </script>
</x-app-layout>
