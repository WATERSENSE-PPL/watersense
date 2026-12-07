<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">Monitoring Real-time</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('teknisi.partials.monitoring-panel', [
                'monitoringRoute' => route('teknisi.ec.monitor'),
            ])
        </div>
    </div>
</x-app-layout>
