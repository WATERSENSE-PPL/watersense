<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-neutral leading-tight">
                    Status Mutu Air Reaktor
                </h2>
                <p class="mt-1 text-sm text-neutral-500">
                    Hijau aman, kuning waspada, merah kritis. Reaktor paling rawan tampil di paling atas.
                </p>
            </div>
            <span id="status-pembaruan-reaktor" role="status" class="rounded-full bg-neutral-100 px-3 py-1 font-mono text-xs text-neutral-600">
                Memuat status...
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div id="daftar-reaktor">
                @include('teknisi.reaktor.partials.daftar-reaktor')
            </div>
        </div>
    </div>

    <script>
        const reaktorLatestUrl = @json(route('teknisi.reaktor.latest'));
        const statusPembaruanReaktor = document.getElementById('status-pembaruan-reaktor');
        const daftarReaktor = document.getElementById('daftar-reaktor');

        async function refreshReaktor() {
            try {
                const response = await fetch(reaktorLatestUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();
                daftarReaktor.innerHTML = payload.html;

                statusPembaruanReaktor.textContent = 'Terhubung · diperbarui otomatis';
                statusPembaruanReaktor.className = 'rounded-full bg-tertiary-100 px-3 py-1 font-mono text-xs text-tertiary-800';
            } catch (error) {
                statusPembaruanReaktor.textContent = 'Gagal memuat data';
                statusPembaruanReaktor.className = 'rounded-full bg-red-100 px-3 py-1 font-mono text-xs text-red-700';
                console.error('Gagal memperbarui status mutu air:', error);
            }
        }

        refreshReaktor();
        window.setInterval(refreshReaktor, 10000);
    </script>
</x-app-layout>
