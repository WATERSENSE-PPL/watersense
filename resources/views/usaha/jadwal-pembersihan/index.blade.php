<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-neutral leading-tight">Jadwal Pembersihan Bak Usaha</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <a href="{{ route('usaha.dashboard') }}"
                class="inline-flex items-center gap-1.5 rounded px-4 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-600 hover:text-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 sm:px-0">
                Kembali ke dashboard
            </a>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h2 class="font-semibold text-lg text-neutral">Jadwal pembersihan siklus bak</h2>
                    <p class="mt-1 text-sm text-neutral-600">Jadwal bak untuk usaha yang terhubung dengan akun Anda.</p>
                </div>

                @if ($maintenances->isEmpty())
                    <p class="px-6 py-8 text-sm text-neutral-600">Belum ada jadwal pembersihan untuk usaha Anda.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Usaha</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Bak</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Jadwal pertama</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-neutral-600">Siklus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200">
                                @foreach ($maintenances as $maintenance)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $maintenance->tank->business->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $maintenance->tank->name }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">{{ $maintenance->scheduled_at->format('d M Y, H:i') }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-neutral-800">Setiap {{ $maintenance->cycle_days }} hari</td>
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
