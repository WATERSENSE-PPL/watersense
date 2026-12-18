<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk - WaterSense</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-neutral bg-neutral-100">
        <div class="min-h-screen lg:grid lg:grid-cols-2">

            {{-- Panel kiri: identitas aplikasi (tampil di layar besar) --}}
            <section class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-gradient-to-br from-neutral via-neutral-800 to-primary-900 p-12 text-white">
                <div class="absolute -top-24 -right-24 h-80 w-80 rounded-full bg-secondary/20 blur-3xl"></div>
                <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-tertiary/20 blur-3xl"></div>

                <div class="relative flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary-700 text-white">
                        <svg aria-hidden="true" focusable="false" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />
                        </svg>
                    </span>
                    <span class="text-lg font-bold tracking-tight">WaterSense</span>
                </div>

                <div class="relative max-w-md">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary-300">WaterSense</p>
                    <h1 class="mt-4 text-4xl font-bold leading-tight">Pantau kondisi limbah.</h1>
                    <p class="mt-3 text-lg font-semibold leading-relaxed text-white">
                        Pengelolaan Limbah untuk Sektor Rumah Makan dan UMKM
                    </p>
                    <p class="mt-3 leading-relaxed text-neutral-300">
                        Pantau data sensor dan status pengolahan dalam satu dashboard yang dirancang untuk pelaku usaha, teknisi, dan pengawas kawasan.
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        <span class="rounded-full bg-secondary-50 px-4 py-1.5 font-mono text-xs font-medium text-secondary-800">Data real time</span>
                        <span class="rounded-full bg-secondary-50 px-4 py-1.5 font-mono text-xs font-medium text-secondary-800">Status perangkat</span>
                        <span class="rounded-full bg-secondary-50 px-4 py-1.5 font-mono text-xs font-medium text-secondary-800">Akses sesuai peran</span>
                    </div>
                </div>

                <p class="relative font-mono text-xs text-neutral-400">&copy; {{ date('Y') }} WaterSense</p>
            </section>

            {{-- Panel kanan: form login --}}
            <main class="flex min-h-screen items-center justify-center px-6 py-12 lg:min-h-0">
                <div class="w-full max-w-md">

                    {{-- Logo untuk layar kecil --}}
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary-700 text-white">
                            <svg aria-hidden="true" focusable="false" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />
                            </svg>
                        </span>
                        <span class="text-lg font-bold tracking-tight">WaterSense</span>
                    </div>

                    <div class="mb-6 lg:hidden">
                        <h1 class="text-2xl font-bold leading-tight text-neutral-900">Pantau kondisi limbah.</h1>
                        <p class="mt-2 text-sm font-medium leading-relaxed text-neutral-600">
                            Pengelolaan Limbah untuk Sektor Rumah Makan dan UMKM
                        </p>
                    </div>

                    <div class="rounded-2xl bg-white p-8 shadow-xl shadow-neutral/5 ring-1 ring-neutral-200">
                        <h2 class="text-2xl font-bold">Masuk</h2>
                        <p class="mt-1 text-sm text-neutral-500">Gunakan email dan kata sandi akun Anda untuk melanjutkan.</p>

                        <x-auth-session-status class="mt-4" :status="session('status')" />

                        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                            @csrf

                            {{-- Email --}}
                            <div>
                                <label for="email" class="block font-mono text-xs font-medium uppercase tracking-wider text-neutral-600">Email</label>
                                <div class="relative mt-2">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-400">
                                        <svg aria-hidden="true" focusable="false" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                        </svg>
                                    </span>
                                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                                        required autocomplete="username" placeholder="nama@contoh.com"
                                        class="w-full rounded-lg border-neutral-300 bg-neutral-100 py-2.5 pl-10 pr-3 text-sm placeholder:text-neutral-400 focus:border-primary focus:bg-white focus:ring-primary">
                                </div>
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>

                            {{-- Password --}}
                            <div x-data="{ show: false }">
                                <label for="password" class="block font-mono text-xs font-medium uppercase tracking-wider text-neutral-600">Kata sandi</label>
                                <div class="relative mt-2">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-neutral-400">
                                        <svg aria-hidden="true" focusable="false" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                    </span>
                                    <input id="password" name="password" :type="show ? 'text' : 'password'"
                                        required autocomplete="current-password" placeholder="Masukkan kata sandi"
                                        class="w-full rounded-lg border-neutral-300 bg-neutral-100 py-2.5 pl-10 pr-11 text-sm placeholder:text-neutral-400 focus:border-primary focus:bg-white focus:ring-primary">
                                    <button type="button" @click="show = !show" aria-label="Tampilkan atau sembunyikan kata sandi"
                                        class="absolute inset-y-0 right-3 flex items-center text-neutral-400 hover:text-primary-700">
                                        <svg aria-hidden="true" focusable="false" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>

                            {{-- Ingat saya + lupa sandi --}}
                            <div class="flex items-center justify-between">
                                <label for="remember_me" class="inline-flex items-center gap-2">
                                    <input id="remember_me" name="remember" type="checkbox"
                                        class="rounded border-neutral-300 text-primary focus:ring-primary">
                                    <span class="text-sm text-neutral-600">Ingat saya</span>
                                </label>

                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" class="font-mono text-xs font-medium text-secondary hover:text-secondary-800">
                                        Lupa kata sandi?
                                    </a>
                                @endif
                            </div>

                            {{-- Tombol Primary --}}
                            <button type="submit"
                                class="w-full rounded-lg bg-primary-700 px-4 py-3 font-mono text-sm font-semibold uppercase tracking-widest text-white transition hover:bg-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                                Masuk
                            </button>
                        </form>

                        {{-- Link registrasi --}}
                        @if (Route::has('register'))
                            <p class="mt-6 text-center text-sm text-neutral-600">
                                Belum punya akun?
                                <a href="{{ route('register') }}" class="font-mono text-xs font-semibold text-primary-700 hover:text-primary-800">Daftar</a>
                            </p>
                        @endif
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>