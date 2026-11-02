<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-neutral leading-tight">
                    Monitoring Real-time
                </h2>
                <p class="mt-1 text-sm text-neutral-500">
                    Data terbaru dari setiap perangkat sensor terdaftar
                </p>
            </div>
            <span id="status-pembaruan" role="status" class="rounded-full bg-neutral-100 px-3 py-1 font-mono text-xs text-neutral-600">
                Memuat status...
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div id="daftar-monitoring">
                @include('teknisi.partials.monitoring-perangkat')
            </div>
        </div>
    </div>

    <script>
        const latestReadingUrl = @json(route('teknisi.ec.latest'));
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
