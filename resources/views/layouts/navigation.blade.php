<nav x-data="{ open: false }" @keydown.escape.window="open = false" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2" aria-label="WaterSense">
                        <x-application-logo class="block h-9 w-9 fill-current text-primary-700" />
                        <span class="text-base font-bold tracking-tight text-slate-900">WaterSense</span>
                    </a>
                </div>

                <div class="hidden items-center gap-2 sm:ms-10 sm:flex">
                    <a href="{{ route('dashboard') }}" aria-label="Beranda" title="Beranda"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.dashboard', 'teknisi.dashboard', 'pengawas.dashboard') ? 'bg-primary-50 text-primary-800' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
                        </svg>
                    </a>
                    @if (request()->routeIs('usaha.dashboard'))
                        <a href="#dashboard-search" aria-label="Search" title="Search"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <circle cx="11" cy="11" r="7" />
                                <path d="m16 16 4 4" />
                            </svg>
                        </a>
                    @endif
                    @if (Auth::user()->role === \App\Enums\Role::PelakuUsaha)
                        <a href="{{ route('notifications.index') }}" aria-label="Notifikasi" title="Notifikasi"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 {{ request()->routeIs('notifications.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800' }}">
                            <span class="sr-only">Notifikasi</span>
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                                <path d="M10 21h4" />
                            </svg>
                            @if (Auth::user()->unreadNotifications()->count() > 0)
                                <span class="sr-only">{{ Auth::user()->unreadNotifications()->count() }} belum dibaca</span>
                            @endif
                        </a>
                    @endif
                    @if (Auth::user()->role === \App\Enums\Role::PelakuUsaha)
                        <a href="{{ route('usaha.surat.index') }}" aria-label="Surat dari pengawas" title="Surat dari pengawas"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.surat.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800' }}">
                            <span class="sr-only">Surat dari pengawas</span>
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path d="m3 7 9 6 9-6" />
                            </svg>
                        </a>
                        <a href="{{ route('usaha.laporan-kepatuhan.index') }}" aria-label="Laporan Kepatuhan Baku Mutu" title="Laporan Kepatuhan Baku Mutu"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.laporan-kepatuhan.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800' }}">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <rect x="8" y="2" width="8" height="4" rx="1" />
                                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                <path d="m9 14 2 2 4-4" />
                            </svg>
                        </a>
                        <a href="{{ route('usaha.panduan.index') }}" aria-label="Panduan Pengelolaan Limbah" title="Panduan Pengelolaan Limbah"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.panduan.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800' }}">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H11v16H6.5A2.5 2.5 0 0 0 4 21.5z" />
                                <path d="M20 5.5A2.5 2.5 0 0 0 17.5 3H13v16h4.5a2.5 2.5 0 0 1 2.5 2.5z" />
                            </svg>
                        </a>
                    @endif
                    @if (Auth::user()->role === \App\Enums\Role::TeknisiOperasional)
                        <a href="{{ route('teknisi.histori.index') }}" aria-label="Histori Data Sensor" title="Histori Data Sensor"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 {{ request()->routeIs('teknisi.histori.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800' }}">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <path d="M3 3v18h18" />
                                <path d="m7 16 4-5 3 3 5-7" />
                            </svg>
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" aria-label="Profil" title="Profil"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 {{ request()->routeIs('profile.edit') ? 'bg-primary-50 text-primary-800' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-800' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 21a8 8 0 0 1 16 0" />
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" :aria-expanded="open" :aria-label="open ? 'Tutup menu navigasi' : 'Buka menu navigasi'" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 focus-visible:ring-2 focus-visible:ring-primary-700 focus-visible:ring-offset-2 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <a href="{{ route('dashboard') }}" @click="open = false" aria-label="Beranda" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.dashboard', 'teknisi.dashboard', 'pengawas.dashboard') ? 'bg-primary-50 text-primary-800' : 'text-gray-700 hover:text-primary-800' }}">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                    <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
                </svg>
                Beranda
            </a>
            @if (request()->routeIs('usaha.dashboard'))
                <a href="#dashboard-search" @click="open = false" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium text-gray-700 hover:bg-gray-100 hover:text-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m16 16 4 4" />
                    </svg>
                    Search
                </a>
            @endif
                @if (Auth::user()->role === \App\Enums\Role::PelakuUsaha)
                    <a href="{{ route('notifications.index') }}" @click="open = false" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700 {{ request()->routeIs('notifications.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-700 hover:text-primary-800' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                            <path d="M10 21h4" />
                        </svg>
                        Notifikasi
                        @if (Auth::user()->unreadNotifications()->count() > 0)
                            <span class="rounded-full bg-primary-100 px-2 py-0.5 text-xs font-semibold text-primary-800">{{ Auth::user()->unreadNotifications()->count() }}</span>
                        @endif
                    </a>
                @endif
                @if (Auth::user()->role === \App\Enums\Role::PelakuUsaha)
                    <a href="{{ route('usaha.surat.index') }}" @click="open = false" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.surat.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-700 hover:text-primary-800' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path d="m3 7 9 6 9-6" />
                        </svg>
                        Surat dari pengawas
                    </a>
                    <a href="{{ route('usaha.laporan-kepatuhan.index') }}" @click="open = false" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.laporan-kepatuhan.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-700 hover:text-primary-800' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <rect x="8" y="2" width="8" height="4" rx="1" />
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                            <path d="m9 14 2 2 4-4" />
                        </svg>
                        Laporan Kepatuhan Baku Mutu
                    </a>
                    <a href="{{ route('usaha.panduan.index') }}" @click="open = false" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700 {{ request()->routeIs('usaha.panduan.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-700 hover:text-primary-800' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H11v16H6.5A2.5 2.5 0 0 0 4 21.5z" />
                            <path d="M20 5.5A2.5 2.5 0 0 0 17.5 3H13v16h4.5a2.5 2.5 0 0 1 2.5 2.5z" />
                        </svg>
                        Panduan Pengelolaan Limbah
                    </a>
                @endif
                @if (Auth::user()->role === \App\Enums\Role::TeknisiOperasional)
                    <a href="{{ route('teknisi.histori.index') }}" @click="open = false" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700 {{ request()->routeIs('teknisi.histori.*') ? 'bg-primary-50 text-primary-800' : 'text-gray-700 hover:text-primary-800' }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                            <path d="M3 3v18h18" />
                            <path d="m7 16 4-5 3 3 5-7" />
                        </svg>
                        Histori Data Sensor
                    </a>
                @endif
                <a href="{{ route('profile.edit') }}" @click="open = false" class="flex min-h-11 items-center gap-3 px-4 text-sm font-medium text-gray-700 hover:bg-gray-100 hover:text-primary-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-700">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
                Profil
            </a>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
