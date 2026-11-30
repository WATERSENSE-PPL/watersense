<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">Master Data</h2>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <p class="text-sm text-neutral-600">Kelola referensi kawasan dan usaha sebelum mendaftarkan bak, perangkat, atau data operasional.</p>

            <div class="grid gap-6 md:grid-cols-2">
                <a href="{{ route('teknisi.master.areas.index') }}" class="rounded-lg bg-white p-6 shadow-sm transition hover:shadow-md">
                    <h3 class="font-semibold text-lg text-neutral">Kawasan</h3>
                    <p class="mt-1 text-sm text-neutral-600">{{ $areaCount }} kawasan terdaftar. Atur nama kawasan dan pengawas yang bertugas.</p>
                    <span class="mt-4 inline-block text-sm font-semibold text-primary-700">Kelola kawasan</span>
                </a>
                <a href="{{ route('teknisi.master.businesses.index') }}" class="rounded-lg bg-white p-6 shadow-sm transition hover:shadow-md">
                    <h3 class="font-semibold text-lg text-neutral">Usaha</h3>
                    <p class="mt-1 text-sm text-neutral-600">{{ $businessCount }} usaha terdaftar. Hubungkan kawasan dan akun pemilik.</p>
                    <span class="mt-4 inline-block text-sm font-semibold text-primary-700">Kelola usaha</span>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
