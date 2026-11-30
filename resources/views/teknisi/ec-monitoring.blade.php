<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-neutral leading-tight">
                    Monitoring Real-time
                </h2>
                <p class="mt-1 text-sm text-neutral-500">
                    Data terbaru perangkat sensor, dikelompokkan berdasarkan bak
                </p>
            </div>
            <span id="status-pembaruan" role="status" class="rounded-full bg-neutral-100 px-3 py-1 font-mono text-xs text-neutral-600">
                Memuat status...
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="GET" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
                <label for="tank_id" class="min-w-64 flex-1 text-sm font-medium text-neutral-700">
                    Filter bak
                    <select id="tank_id" name="tank_id" onchange="this.form.submit()"
                        class="mt-1 block w-full rounded-lg border-neutral-300 text-sm">
                        <option value="">Semua bak dan perangkat belum terpasang</option>
                        @foreach ($baks as $bak)
                            <option value="{{ $bak->id }}" @selected($selectedTankId === $bak->id)>{{ $bak->code }} — {{ $bak->name }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($selectedTankId !== null)
                    <a href="{{ route('teknisi.ec.monitor') }}" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50">Hapus filter</a>
                @endif
            </form>
            <div id="daftar-monitoring">
                @include('teknisi.partials.monitoring-perangkat')
            </div>
        </div>
    </div>

    <script>
        const latestReadingUrl = @json(route('teknisi.ec.latest', request()->query()));
        const statusPembaruan = document.getElementById('status-pembaruan');
        const daftarMonitoring = document.getElementById('daftar-monitoring');

        async function refreshMonitoring() {
            try {
                const response = await fetch(latestReadingUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();
                daftarMonitoring.innerHTML = payload.html;

                statusPembaruan.textContent = 'Terhubung · diperbarui otomatis';
                statusPembaruan.className = 'rounded-full bg-tertiary-100 px-3 py-1 font-mono text-xs text-tertiary-800';
            } catch (error) {
                statusPembaruan.textContent = 'Gagal memuat data';
                statusPembaruan.className = 'rounded-full bg-red-100 px-3 py-1 font-mono text-xs text-red-700';
                console.error('Gagal memperbarui data sensor:', error);
            }
        }

        refreshMonitoring();
        window.setInterval(refreshMonitoring, 5000);
    </script>
</x-app-layout>
