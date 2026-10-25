<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-neutral leading-tight">
            Dashboard Pengawas Kawasan
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                Halo, {{ auth()->user()->name }}!
            </div>
        </div>
    </div>
</x-app-layout>