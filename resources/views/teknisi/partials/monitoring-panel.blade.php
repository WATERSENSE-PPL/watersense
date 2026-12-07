<section class="space-y-5 rounded-2xl bg-slate-100 p-4 sm:p-6" aria-labelledby="monitoring-heading">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="monitoring-heading" class="text-xl font-semibold text-neutral">Monitoring Real-time</h2>
            <p class="mt-1 text-sm text-neutral-600">Data terbaru perangkat sensor, dikelompokkan berdasarkan bak.</p>
            <p class="mt-1 text-xs text-neutral-500">Aman = hijau · Waspada = amber · Kritis/gangguan = merah · Data lama = perlu diperiksa.</p>
        </div>
        <span id="status-pembaruan" role="status" class="rounded-full bg-neutral-200 px-3 py-1 font-mono text-xs text-neutral-700">
            Memuat status...
        </span>
    </div>

    <form method="GET" action="{{ $monitoringRoute }}" class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm">
        <label for="dashboard-tank-filter" class="min-w-64 flex-1 text-sm font-medium text-neutral-700">
            Filter bak
            <select id="dashboard-tank-filter" name="tank_id" onchange="this.form.submit()"
                class="mt-1 block w-full rounded-lg border-neutral-300 text-sm">
                <option value="">Semua bak dan perangkat belum terpasang</option>
                @foreach ($baks as $bak)
                    <option value="{{ $bak->id }}" @selected($selectedTankId === $bak->id)>{{ $bak->code }} — {{ $bak->name }}</option>
                @endforeach
            </select>
        </label>
        @if ($selectedTankId !== null)
            <a href="{{ $monitoringRoute }}" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50">Hapus filter</a>
        @endif
    </form>

    <div id="daftar-monitoring" aria-live="polite">
        @include('teknisi.partials.monitoring-perangkat')
    </div>
</section>

<script>
    const monitoringStatus = document.getElementById('status-pembaruan');
    const monitoringList = document.getElementById('daftar-monitoring');
    const latestEndpoint = @json(route('teknisi.ec.latest', [], false));
    const selectedTankId = @json($selectedTankId);

    async function refreshMonitoring() {
        const url = new URL(latestEndpoint, window.location.origin);
        if (selectedTankId !== null) url.searchParams.set('tank_id', selectedTankId);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            monitoringList.innerHTML = payload.html;
            monitoringStatus.textContent = 'Terhubung · diperbarui otomatis';
            monitoringStatus.className = 'rounded-full bg-tertiary-100 px-3 py-1 font-mono text-xs text-tertiary-800';
        } catch (error) {
            monitoringStatus.textContent = 'Gagal memuat data';
            monitoringStatus.className = 'rounded-full bg-red-100 px-3 py-1 font-mono text-xs text-red-700';
            console.error('Gagal memperbarui data sensor:', error);
        }
    }

    refreshMonitoring();
    window.setInterval(refreshMonitoring, 5000);
</script>
