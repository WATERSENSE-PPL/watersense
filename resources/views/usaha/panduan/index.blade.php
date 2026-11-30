<x-app-layout>
    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 font-sans text-slate-900" x-data="{ tab: @js(request('tab', 'mulai')) }">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.18em] text-primary-700">Pelaku Usaha Kuliner</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Panduan Pengelolaan Limbah</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Informasi umum yang perlu Anda ketahui. Perawatan alat dilakukan oleh teknisi.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-4">
                <div class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
                    @foreach(['mulai' => 'Mulai di Sini', 'fitur' => 'Cara Pakai Fitur', 'mutu' => 'Baku Mutu', 'bak' => 'Bak Saya', 'bantuan' => 'Kapan Hubungi Teknisi', 'faq' => 'FAQ'] as $key => $label)
                        <button type="button" @click="tab = '{{ $key }}'"
                                :aria-pressed="tab === '{{ $key }}'"
                                :class="tab === '{{ $key }}' ? 'bg-primary-700 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-primary-50 hover:text-primary-900'"
                                class="rounded-xl border border-transparent px-4 py-2.5 text-left font-mono text-xs font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">{{ $label }}</button>
                    @endforeach
                </div>

                <section x-show="tab === 'mulai'" class="space-y-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="rounded-2xl border-2 border-l-4 border-emerald-500 bg-emerald-50 p-5 shadow-sm">
                        <h2 class="mb-2 font-bold text-emerald-950">Yang perlu diingat</h2>
                        <ul class="list-disc space-y-1 pl-5 text-sm leading-6 text-slate-800">
                            @foreach($c['prinsip'] as $prinsip)<li>{{ $prinsip }}</li>@endforeach
                        </ul>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-900 mb-3">Alur kerja sistem</h2>
                        <ol class="space-y-3">
                            @foreach($c['alur'] as $i => $alur)
                                <li class="flex gap-3">
                                    <span class="w-8 h-8 shrink-0 rounded-full bg-teal-700 text-white flex items-center justify-center font-mono text-sm">{{ $i + 1 }}</span>
                                    <div><p class="font-semibold text-slate-900">{{ $alur['judul'] }}</p><p class="text-sm text-slate-600">{{ $alur['isi'] }}</p></div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                    <div>
                        <h2 class="font-bold text-slate-900 mb-3">Siapa melakukan apa</h2>
                        <div class="grid md:grid-cols-3 gap-3">
                            @foreach($c['peran'] as $peran)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="font-semibold text-slate-900">{{ $peran['peran'] }}</p>
                                    <p class="text-sm text-slate-600 mt-1">{{ $peran['tugas'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section x-show="tab === 'fitur'" x-cloak class="space-y-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ open: 0 }">
                    <h2 class="font-bold text-slate-900">Fitur untuk Pelaku Usaha</h2>
                    @foreach($c['fitur'] as $i => $fitur)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50">
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="w-full flex justify-between items-center p-4 text-left">
                                <span class="font-semibold text-slate-900">{{ $fitur['nama'] }}</span>
                                <span class="font-mono text-slate-500" x-text="open === {{ $i }} ? '-' : '+'"></span>
                            </button>
                            <div x-show="open === {{ $i }}" x-cloak class="px-4 pb-4 space-y-3">
                                <p class="text-sm text-slate-700"><span class="font-semibold">Pengertian:</span> {{ $fitur['pengertian'] }}</p>
                                <ol class="list-decimal pl-5 text-sm text-slate-700 space-y-1">
                                    @foreach($fitur['langkah'] as $langkah)<li>{{ $langkah }}</li>@endforeach
                                </ol>
                            </div>
                        </div>
                    @endforeach
                </section>

                <section x-show="tab === 'mutu'" x-cloak class="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ q: '' }">
                    <div>
                        <h2 class="font-bold text-slate-900">Baku mutu air limbah</h2>
                        <p class="text-sm text-slate-600">Acuan: Permen LHK 68/2016. Peraturan daerah dapat berbeda, konfirmasi ke DLH setempat.</p>
                    </div>
                    <input type="text" x-model="q" placeholder="Cari parameter..." class="w-full rounded-md border-slate-300 text-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead><tr class="text-left font-mono text-xs uppercase text-slate-500"><th class="p-3">Parameter</th><th class="p-3">Batas maks.</th><th class="p-3">Satuan</th><th class="p-3">Artinya</th></tr></thead>
                            <tbody>
                            @foreach($bakuMutu as $baku)
                                <tr class="border-t border-slate-300/60" x-show="@js(strtolower($baku['param'])).includes(q.toLowerCase())">
                                    <td class="p-3 font-semibold">{{ $baku['param'] }}</td>
                                    <td class="p-3 font-mono">{{ $baku['batas'] }}</td>
                                    <td class="p-3 font-mono text-xs">{{ $baku['satuan'] }}</td>
                                    <td class="p-3 text-slate-600">{{ $baku['arti'] }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 mb-2">Yang diukur sensor WaterSense</h3>
                        <div class="grid md:grid-cols-2 gap-3">
                            @foreach($c['sensor'] as $sensor)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4"><p class="font-semibold">{{ $sensor['param'] }}</p><p class="text-sm text-slate-600">{{ $sensor['arti'] }}</p></div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section x-show="tab === 'bak'" x-cloak class="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div>
                        <h2 class="font-bold text-slate-900">Bak Pengolahan</h2>
                        <p class="text-sm text-slate-600">Pilih bak untuk memahami fungsinya dan melihat kondisi terkini. Perawatan dilakukan oleh teknisi.</p>
                    </div>

                    @if ($baks->isEmpty())
                        <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada bak aktif yang terhubung ke usaha Anda.</p>
                    @else
                        <form method="GET" class="flex gap-2">
                            <input type="hidden" name="tab" value="bak">
                            <select name="bak" onchange="this.form.submit()" class="flex-1 rounded-xl border-slate-300 text-sm">
                                <option value="">Pilih bak...</option>
                                @foreach ($baks as $bak)
                                    <option value="{{ $bak->id }}" @selected(($bakInfo['bak']->id ?? null) === $bak->id)>
                                        {{ $bak->code }} - {{ $bak->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    @if ($bakInfo)
                        <div class="space-y-4 rounded-2xl bg-[#EBEDFD] p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $bakInfo['bak']->name }}</p>
                                    <p class="font-mono text-xs text-slate-600">{{ $bakInfo['bak']->code }} · {{ $bakInfo['bak']->type_label }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 font-mono text-xs {{ config("bak.statuses.{$bakInfo['bak']->status}.class", 'bg-slate-200 text-slate-700') }}">
                                    {{ config("bak.statuses.{$bakInfo['bak']->status}.label", 'Status tidak diketahui') }}
                                </span>
                            </div>

                            @if ($bakInfo['fungsi'])
                                <p class="text-sm leading-6 text-slate-700">{{ $bakInfo['fungsi'] }}</p>
                            @endif

                            @if ($bakInfo['latest'])
                                <p class="font-mono text-xs text-slate-600">Pembacaan sensor terakhir: {{ $bakInfo['latest']->recorded_at->format('d/m/Y H:i') }}</p>
                            @else
                                <p class="text-sm text-slate-600">Belum ada data sensor untuk bak ini.</p>
                            @endif

                            @if (! $bakInfo['latest_lab'])
                                <p class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
                                    Belum ada hasil uji lab terolah yang terhubung ke perangkat pada bak ini.
                                </p>
                            @endif

                            <div class="space-y-2">
                                @foreach ($bakInfo['evaluasi'] as $evaluasi)
                                    <div class="grid grid-cols-[1fr_auto_auto] items-center gap-3 border-t border-slate-300/70 pt-2 text-sm">
                                        <span class="font-medium text-slate-800">{{ $evaluasi['label'] }}</span>
                                        <span class="font-mono text-slate-700">{{ $evaluasi['value'] !== null ? number_format((float) $evaluasi['value'], 2, ',', '.') : '—' }} {{ $evaluasi['unit'] }}</span>
                                        @if ($evaluasi['ok'] === true)
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">Dalam batas</span>
                                        @elseif ($evaluasi['ok'] === false)
                                            <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Di luar batas</span>
                                        @else
                                            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Belum ada data</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if (collect($bakInfo['evaluasi'])->contains(fn ($evaluasi) => $evaluasi['ok'] === false))
                                <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                                    Ada parameter di luar batas. Jangan memperbaiki sendiri; segera hubungi teknisi melalui kartu kontak.
                                </div>
                            @endif
                        </div>
                    @endif
                </section>

                <section x-show="tab === 'bantuan'" x-cloak class="space-y-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="font-bold text-slate-900">Segera hubungi teknisi jika...</h2>
                    <ul class="space-y-2">
                        @foreach($c['hubungi_teknisi'] as $bantuan)
                            <li class="flex gap-2 text-sm text-slate-700"><span class="mt-1.5 w-2 h-2 rounded-full bg-red-500 shrink-0"></span>{{ $bantuan }}</li>
                        @endforeach
                    </ul>
                    <p class="text-sm text-slate-600">Jangan mencoba memperbaiki sendiri. Cukup laporkan, teknisi yang menangani.</p>
                </section>

                <section x-show="tab === 'faq'" x-cloak class="space-y-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ open: null }">
                    <h2 class="font-bold text-slate-900">Pertanyaan umum</h2>
                    @foreach($c['faq'] as $i => $faq)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50">
                            <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" class="w-full flex justify-between p-4 text-left font-semibold text-slate-900">
                                {{ $faq['q'] }}<span class="font-mono text-slate-500" x-text="open === {{ $i }} ? '-' : '+'"></span>
                            </button>
                            <p x-show="open === {{ $i }}" x-cloak class="px-4 pb-4 text-sm text-slate-700">{{ $faq['a'] }}</p>
                        </div>
                    @endforeach
                </section>
            </div>

            <aside class="space-y-4">
                <div class="space-y-4 rounded-3xl border-2 border-primary-800 bg-primary-800 p-6 text-white shadow-lg lg:sticky lg:top-6">
                    <div>
                        <p class="font-mono text-xs font-semibold uppercase tracking-[0.16em] text-emerald-100">Butuh bantuan?</p>
                        <h2 class="mt-1 text-xl font-bold text-white">Kontak Teknisi</h2>
                        <p class="mt-1 text-sm text-emerald-100">{{ $c['kontak_default']['jam'] }}</p>
                    </div>
                    @forelse($teknisi as $technician)
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4">
                            <p class="font-semibold text-white">{{ $technician->name }}</p>
                            <a href="mailto:{{ $technician->email }}" class="mt-1 block break-all text-sm font-medium text-emerald-100 underline decoration-emerald-300 underline-offset-2 hover:text-white">{{ $technician->email }}</a>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4">
                            <p class="font-semibold text-white">{{ $c['kontak_default']['nama'] }}</p>
                        </div>
                    @endforelse
                    <div class="flex flex-col gap-2">
                        @if($c['kontak_default']['wa'])
                            <a href="https://wa.me/{{ $c['kontak_default']['wa'] }}" target="_blank" rel="noopener" class="rounded-xl bg-green-700 px-4 py-2.5 text-center font-mono text-sm font-semibold text-white shadow-sm transition hover:bg-green-800">WhatsApp Teknisi</a>
                        @endif
                        @if($c['kontak_default']['email'])
                            <a href="mailto:{{ $c['kontak_default']['email'] }}" class="rounded-xl border border-white bg-white px-4 py-2.5 text-center font-mono text-sm font-semibold text-primary-900 transition hover:bg-emerald-50">Kirim Email</a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
