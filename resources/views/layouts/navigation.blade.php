{{--
Sidebar utama. Semua gaya memakai kelas Tailwind (tanpa blok <style>).
Kelas sb-aside tetap dipakai oleh public/css/spj-ui.css (ruang aman notch).
Ikon: Heroicons v2 outline (stroke 1.6).
--}}
<aside x-cloak :class="[
        sidebarOpen ? 'translate-x-0 shadow-[12px_0_40px_-16px_rgba(15,23,42,.35)]' : '-translate-x-full lg:translate-x-0',
        sidebarCollapsed ? 'lg:w-20' : 'lg:w-60'
    ]"
    class="sb-aside fixed inset-y-0 left-0 z-40 flex w-[min(18rem,86vw)] flex-col rounded-r-2xl border-r lg:rounded-none border-slate-200/80 bg-gradient-to-b from-white via-white to-slate-50 lg:shadow-[4px_0_24px_-12px_rgba(15,23,42,.12)] transition-[transform,width] duration-[420ms] ease-[cubic-bezier(0.32,0.72,0,1)] lg:duration-300 will-change-[transform,width]">

    <!-- Desktop collapse toggle: sibling langsung dari aside, tidak kena overflow-hidden -->
    <button @click="sidebarCollapsed = !sidebarCollapsed" aria-label="Lipat / buka sidebar"
        class="group absolute -right-3 top-1/2 z-50 hidden h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-400 shadow-md transition-all duration-150 hover:border-blue-200 hover:text-blue-600 lg:flex">
        <svg class="h-3.5 w-3.5 transition-transform duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]" :class="sidebarCollapsed ? 'rotate-180' : ''"
            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
    </button>

    <!-- Wrapper isi sidebar: overflow-hidden di sini supaya tombol toggle di atas tidak ikut terpotong -->
    <div class="flex h-full flex-col overflow-hidden">

        <!-- Mobile: judul + tutup -->
        <div class="flex items-center justify-between px-5 pt-4 lg:hidden">
            <span class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Menu</span>
            <button @click="sidebarOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup menu">
                <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Profil singkat: avatar + nama + jabatan. Klik = ke halaman Profil. --}}
        @auth
            @php
                $saya = Auth::user();
                $jabatanSaya = $saya->jabatanTampil();
            @endphp
            <div class="px-3 pt-4 [@media(max-height:820px)]:pt-2">
                <a href="{{ route('profile.edit') }}" title="{{ $saya->name }}{{ $jabatanSaya ? ' · ' . $jabatanSaya : '' }}"
                    class="group/profil flex items-center gap-3 overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-[7px] py-2.5 transition-colors duration-300 hover:border-blue-200 hover:bg-blue-50/40 [@media(max-height:820px)]:px-[9px] [@media(max-height:820px)]:py-2"
                    :class="ikonSaja ? 'lg:border-transparent lg:bg-transparent' : ''">
                    <x-avatar :user="$saya" class="h-10 w-10 text-sm ring-2 ring-white shadow-sm [@media(max-height:820px)]:h-9 [@media(max-height:820px)]:w-9" />
                    <span :class="ikonSaja ? 'lg:opacity-0 lg:duration-100' : 'lg:delay-100'" class="w-[140px] flex-none transition-opacity duration-200">
                        <span class="block truncate text-[13.5px] font-semibold leading-tight text-slate-900">{{ $saya->name }}</span>
                        @if ($jabatanSaya)
                            <span class="mt-0.5 line-clamp-2 block text-[11.5px] leading-snug text-slate-500">{{ $jabatanSaya }}</span>
                        @else
                            <span class="mt-0.5 block truncate text-[11.5px] leading-snug text-slate-400">{{ \App\Models\User::ROLE_LABELS[\App\Support\MenuAkses::roleAsli($saya)] ?? $saya->roleLabel() }}</span>
                        @endif
                    </span>
                </a>

                {{-- Tahun anggaran aktif (dipilih saat login). Ganti = semua halaman ikut tahun ini. --}}
                @php $taAktif = \App\Support\TahunAnggaran::aktif(); @endphp
                <div class="relative mt-2 overflow-hidden" x-data="{
                        buka: false, x: 0, y: 0, lebar: 214,
                        bukaDi(el, kanan) {
                            const r = el.getBoundingClientRect();
                            this.lebar = kanan ? 232 : Math.max(r.width, 214);
                            this.x = kanan ? r.right + 10 : r.left;
                            this.y = kanan ? r.top : r.bottom + 6;
                            this.buka = true;
                            this.$nextTick(() => this.$refs.daftarTa?.querySelector('[aria-selected=true]')?.focus());
                        },
                        geser(arah) {
                            const b = [...this.$refs.daftarTa.querySelectorAll('button')];
                            const i = b.indexOf(document.activeElement);
                            b[(i + arah + b.length) % b.length]?.focus();
                        },
                        pilih(th) {
                            this.buka = false;
                            if (th === {{ $taAktif }}) return;
                            this.$refs.inputTa.value = th;
                            this.$refs.formTa.requestSubmit();
                        }
                    }" @keydown.escape.window="buka = false" @resize.window="buka = false">
                <form method="POST" action="{{ route('tahun-anggaran.set') }}" x-ref="formTa" class="transition-opacity duration-200"
                    :class="ikonSaja ? 'lg:pointer-events-none lg:opacity-0 lg:duration-100' : 'lg:delay-100'">
                    @csrf
                    <input type="hidden" name="tahun" x-ref="inputTa" value="{{ $taAktif }}">
                    {{-- Satu kartu polos; klik = panel pilihan tahun (dipindah ke <body> supaya tidak terpotong sidebar) --}}
                    <button type="button" @click.stop="buka ? buka = false : bukaDi($el, false)" :aria-expanded="buka" aria-haspopup="listbox"
                        aria-label="Tahun anggaran {{ $taAktif }}, ganti tahun"
                        class="flex h-10 w-full min-w-[214px] items-center gap-2.5 whitespace-nowrap rounded-xl border bg-white pl-[7px] pr-3 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/25 [@media(max-height:820px)]:h-9"
                        :class="buka ? 'border-blue-300 ring-2 ring-blue-500/15' : 'border-slate-200/80 hover:border-blue-200 hover:bg-blue-50/40'">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                        </span>
                        <span class="text-[12px] font-medium text-slate-500">Tahun Anggaran</span>
                        <span class="ml-auto text-[13.5px] font-bold tabular-nums text-slate-900">{{ $taAktif }}</span>
                        <svg class="-ml-1 h-3.5 w-3.5 shrink-0 text-slate-400 transition-transform duration-200" :class="buka && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                    </button>
                </form>
                {{-- Mode ikon: kotak kecil "TA 2026" setinggi pemilih di atas, pas di kolom ikon; klik = panel di kanan --}}
                <button type="button" @click.stop="buka ? buka = false : bukaDi($el, true)" :tabindex="ikonSaja ? 0 : -1"
                    class="absolute inset-y-0 left-0 hidden w-14 flex-col items-center justify-center rounded-xl border border-slate-200/80 bg-white leading-none text-blue-700 transition duration-200 hover:border-blue-200 hover:bg-blue-50/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/25 lg:flex"
                    :class="ikonSaja ? 'opacity-100 delay-100' : 'pointer-events-none opacity-0'" title="Tahun anggaran {{ $taAktif }}"
                    aria-label="Tahun anggaran {{ $taAktif }}, ganti tahun">
                    <span class="text-[8.5px] font-semibold uppercase tracking-wider text-blue-500">TA</span>
                    <span class="mt-0.5 text-[11.5px] font-bold tabular-nums">{{ $taAktif }}</span>
                </button>

                <template x-teleport="body">
                    <div x-show="buka" x-cloak @click.outside="buka = false"
                        x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1 scale-[.98]" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                        :style="`left:${x}px; top:${y}px; width:${lebar}px`"
                        class="fixed z-[80] origin-top-left overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xl shadow-slate-900/10 ring-1 ring-black/[0.02]"
                        @keydown.arrow-down.prevent="geser(1)" @keydown.arrow-up.prevent="geser(-1)">
                        <div class="border-b border-slate-100 px-3.5 pb-2.5 pt-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tahun Anggaran</p>
                            <p class="mt-0.5 text-[12px] leading-snug text-slate-500">Semua halaman menampilkan data tahun yang dipilih.</p>
                        </div>
                        <div class="space-y-0.5 p-1.5" role="listbox" aria-label="Pilih tahun anggaran" x-ref="daftarTa">
                            @foreach (\App\Support\TahunAnggaran::pilihan() as $th)
                                @php $dipilih = $th === $taAktif; @endphp
                                <button type="button" role="option" aria-selected="{{ $dipilih ? 'true' : 'false' }}" @click="pilih({{ $th }})"
                                    @class([
                                        'flex w-full items-center gap-2.5 rounded-xl px-2.5 py-2 text-left text-[13.5px] transition-colors focus:outline-none',
                                        'bg-gradient-to-r from-blue-600 to-indigo-600 font-semibold text-white shadow-sm shadow-blue-600/25' => $dipilih,
                                        'text-slate-700 hover:bg-slate-50 focus:bg-slate-50' => !$dipilih,
                                    ])>
                                    <span class="font-bold tabular-nums">{{ $th }}</span>
                                    @if ($th === (int) now()->year)
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-[10.5px] font-semibold',
                                            'bg-white/20 text-white' => $dipilih,
                                            'bg-emerald-50 text-emerald-700' => !$dipilih,
                                        ])>Berjalan</span>
                                    @elseif ($th > (int) now()->year)
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-[10.5px] font-semibold',
                                            'bg-white/20 text-white' => $dipilih,
                                            'bg-amber-50 text-amber-700' => !$dipilih,
                                        ])>Rencana</span>
                                    @endif
                                    @if ($dipilih)
                                        <svg class="ml-auto h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </template>
                </div>
            </div>
        @endauth

        @php
            // Ikon (path Heroicons outline 24px)
            $ikon = [
                'dashboard' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z',
                'agenda' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z',
                'surat-tugas' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z',
                'nominatif' => 'M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5',
                'memo' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
                'monitoring' => 'M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5m.75-9 3-3 2.148 2.148A12.061 12.061 0 0 1 16.5 7.605',
                'unduh' => 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3',
                'anggaran' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z',
                'mak' => 'M5.25 8.25h15m-16.5 7.5h15m-1.8-13.5-3.9 19.5m-2.1-19.5-3.9 19.5',
                'pemetaan' => 'M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z',
                'disposisi' => 'M9 3.75H6.912a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H15M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859M12 3v8.25m0 0-3-3m3 3 3-3',
                'kinerja' => 'M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941',
                'pk' => 'M10.125 2.25h-4.5c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125v-9M10.125 2.25h.375a9 9 0 0 1 9 9v.375M10.125 2.25A3.375 3.375 0 0 1 13.5 5.625v1.5c0 .621.504 1.125 1.125 1.125h1.5a3.375 3.375 0 0 1 3.375 3.375M9 15l2.25 2.25L15 12',
                'iku' => 'M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5',
                'pegawai' => 'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z',
                'users' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
                'profile' => 'M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
                'logout' => 'M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9',
            ];

            $admin = ['admin', 'super_admin'];

            // Menu dikelompokkan per fungsi. 'label' => null berarti item tanpa judul kelompok.
            // 'roles' => daftar role yang boleh melihat item (sama dengan aturan route). Tanpa 'roles' = semua role.
            $groups = [
                [
                    'label' => null,
                    'items' => [
                        ['route' => 'dashboard', 'active' => request()->routeIs('dashboard'), 'label' => __('Dashboard'), 'icon' => $ikon['dashboard']],
                    ],
                ],
                [
                    // Alur SPJ perjalanan dinas: agenda -> surat tugas -> nominatif -> memo -> monitoring -> unduh berkas
                    'label' => 'SPJ',
                    'items' => [
                        ['route' => 'agendas.index', 'roles' => ['user', 'admin', 'super_admin'], 'active' => request()->routeIs('agendas.*'), 'label' => __('Agenda'), 'icon' => $ikon['agenda']],
                        ['route' => 'surat-tugas.index', 'roles' => ['user', 'tu_unit', 'eselon2', 'admin', 'super_admin'], 'active' => request()->routeIs('surat-tugas.*'), 'label' => __('Surat Tugas'), 'icon' => $ikon['surat-tugas']],
                        ['route' => 'nominatif.index', 'roles' => ['user', 'admin', 'super_admin'], 'active' => request()->routeIs('nominatif.*'), 'label' => __('Nominatif'), 'icon' => $ikon['nominatif']],
                        ['route' => 'memo.index', 'roles' => ['user', 'admin', 'super_admin'], 'active' => request()->routeIs('memo.*'), 'label' => __('Memorandum'), 'icon' => $ikon['memo']],
                        ['route' => 'monitoring.index', 'roles' => ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'active' => request()->routeIs('monitoring.*'), 'label' => __('Monitoring Memo'), 'icon' => $ikon['monitoring']],
                        ['route' => 'unduh.index', 'roles' => ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'active' => request()->routeIs('unduh.*'), 'label' => __('Unduh Massal'), 'icon' => $ikon['unduh']],
                    ],
                ],
                [
                    'label' => 'Anggaran',
                    'items' => [
                        // Jangan ikut menyala di halaman Pemetaan Unit
                        ['route' => 'anggaran.index', 'active' => request()->routeIs('anggaran.*') && !request()->routeIs('anggaran.pemetaan*'), 'label' => __('Realisasi Anggaran'), 'icon' => $ikon['anggaran']],
                        ['route' => 'mak-options.index', 'roles' => ['tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'active' => request()->routeIs('mak-options.*'), 'label' => __('Nomor MAK'), 'icon' => $ikon['mak']],
                        ['route' => 'anggaran.pemetaan', 'roles' => $admin, 'active' => request()->routeIs('anggaran.pemetaan*'), 'label' => __('Pemetaan Unit'), 'icon' => $ikon['pemetaan']],
                    ],
                ],
                [
                    // Disposisi: semua akun yang punya akses route (badge = disposisi masuk yang belum dibaca, bila diisi)
                    'label' => 'Persuratan',
                    'items' => [
                        ['route' => 'disposisi.index', 'active' => request()->routeIs('disposisi.*'), 'label' => __('Disposisi'), 'icon' => $ikon['disposisi']],
                    ],
                ],
                [
                    'label' => 'Kinerja',
                    'items' => [
                        // Data dibatasi per unit di KinerjaController (admin melihat semua)
                        ['route' => 'kinerja.index', 'roles' => ['user', 'eselon2', 'tu_sekretariat', 'admin', 'super_admin'], 'active' => request()->routeIs('kinerja.*'), 'label' => __('Kinerja'), 'icon' => $ikon['kinerja']],
                        // Perjanjian Kinerja: semua akun (data PK dibatasi unit)
                        ['route' => 'pk.index', 'active' => request()->routeIs('pk.*'), 'label' => __('Perjanjian Kinerja'), 'icon' => $ikon['pk']],
                        ['route' => 'iku.index', 'roles' => $admin, 'active' => request()->routeIs('iku.*'), 'label' => __('Master IKU'), 'icon' => $ikon['iku']],
                    ],
                ],
                [
                    'label' => 'Master Data',
                    'items' => [
                        ['route' => 'pegawais.index', 'roles' => ['tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'active' => request()->routeIs('pegawais.*'), 'label' => __('Pegawai'), 'icon' => $ikon['pegawai']],
                        ['route' => 'users.index', 'roles' => $admin, 'active' => request()->routeIs('users.*'), 'label' => __('User Manajemen'), 'icon' => $ikon['users']],
                        // Super admin saja (tidak ikut diatur): ceklis menu yang muncul di tiap role
                        ['route' => 'menu-akses.edit', 'roles' => ['super_admin'], 'tetap' => true, 'active' => request()->routeIs('menu-akses.*'), 'label' => __('Menu per Role'), 'icon' => 'M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75'],
                    ],
                ],
            ];

            // Filter item sesuai role user yang login, lalu buang kelompok yang kosong.
            // Role tiap menu bisa diatur super admin (Menu per Role, App\Support\MenuAkses); 'roles' di atas = bawaan.
            $role = \App\Support\MenuAkses::roleAsli(Auth::user()); // role asli, bukan role acuan yang dipinjam
            $groups = collect($groups)
                ->map(function ($group) use ($role) {
                    $group['items'] = collect($group['items'])
                        ->filter(fn($item) => empty($item['tetap']) && isset(\App\Support\MenuAkses::MENU[$item['route']])
                            ? \App\Support\MenuAkses::boleh($item['route'], $role)
                            : (empty($item['roles']) || in_array($role, $item['roles'], true)))
                        ->values()
                        ->all();
                    return $group;
                })
                ->filter(fn($group) => count($group['items']) > 0)
                ->values()
                ->all();

            // Menu bawah: Profile + Log out
            $footer = [
                ['route' => 'profile.edit', 'active' => request()->routeIs('profile.*'), 'label' => __('Profile'), 'icon' => $ikon['profile']],
                ['route' => 'logout', 'post' => true, 'active' => false, 'label' => __('Log Out'), 'icon' => $ikon['logout']],
            ];

            // Kelas bersama (layar pendek < 820px otomatis dirapatkan)
            $link = 'group/link relative flex w-full items-center gap-3 overflow-hidden rounded-xl px-3.5 py-1 text-[13.5px] font-medium transition-all duration-150 [@media(max-height:820px)]:py-0.5';
            $linkAktif = 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-md shadow-blue-600/25';
            $linkBiasa = 'nav-hover text-slate-800';
            $tile = 'nav-tile flex h-7 w-7 shrink-0 items-center justify-center rounded-lg transition-colors duration-150';
            $tileAktif = 'bg-white/15 text-white';
            $tileBiasa = 'bg-slate-100 text-slate-700';
        @endphp

        <!-- Nav Links -->
        <nav class="min-h-0 flex-1 overflow-y-auto overflow-x-hidden px-3 pb-2 pt-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden [@media(max-height:820px)]:pt-2">
            @foreach ($groups as $group)
                {{-- open: kelompok terlipat/terbuka. Saat sidebar mode ikon (collapsed), semua item tetap tampil. --}}
                <div x-data="{ open: true }" class="{{ $loop->first ? '' : 'pt-3 [@media(max-height:820px)]:pt-1.5' }}">

                    @if ($group['label'])
                        {{-- Sidebar melebar: judul kelompok + panah lipat --}}
                        <div class="relative">
                        <button type="button" @click="open = !open" :tabindex="ikonSaja ? -1 : 0"
                            :class="ikonSaja ? 'lg:pointer-events-none lg:opacity-0 lg:duration-100' : 'lg:delay-100'"
                            class="mb-0.5 flex w-full items-center gap-2 whitespace-nowrap px-3.5 py-1 transition-opacity duration-200 text-[10.5px] font-bold uppercase tracking-[0.14em] text-slate-500 hover:text-slate-800 [@media(max-height:820px)]:py-0.5">
                            <span>{{ $group['label'] }}</span>
                            <span class="h-px flex-1 bg-gradient-to-r from-slate-200 to-transparent"></span>
                            <svg class="h-3 w-3 transition-transform duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]" :class="open ? '' : '-rotate-90'"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        {{-- Sidebar mode ikon: garis pemisah antar kelompok (memudar, tidak menggeser ikon) --}}
                        <div class="pointer-events-none absolute left-3 top-1/2 hidden w-8 border-t border-slate-200 transition-opacity duration-200 lg:block"
                            :class="ikonSaja ? 'opacity-100 delay-100' : 'opacity-0'"></div>
                        </div>
                    @elseif (!$loop->first)
                        <div class="mx-3 mb-2 border-t border-slate-200"></div>
                    @endif

                    <div x-show="open || !(sidebarOpen || !sidebarCollapsed)" class="space-y-0.5"
                        x-transition:enter="transition-[max-height,opacity] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] overflow-hidden"
                        x-transition:enter-start="max-h-0 opacity-0" x-transition:enter-end="max-h-96 opacity-100"
                        x-transition:leave="transition-[max-height,opacity] duration-200 ease-[cubic-bezier(0.32,0.72,0,1)] overflow-hidden"
                        x-transition:leave-start="max-h-96 opacity-100" x-transition:leave-end="max-h-0 opacity-0">
                        @foreach ($group['items'] as $item)
                            <a href="{{ route($item['route']) }}" :title="sidebarCollapsed ? '{{ $item['label'] }}' : ''"
                                @if ($item['active']) aria-current="page" @endif
                                class="{{ $link }} {{ $item['active'] ? $linkAktif : $linkBiasa }}">
                                <span class="{{ $tile }} {{ $item['active'] ? $tileAktif : $tileBiasa }}">
                                    <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                    </svg>
                                </span>
                                <span :class="ikonSaja ? 'lg:opacity-0 lg:duration-100' : 'lg:delay-100'" class="truncate whitespace-nowrap transition-opacity duration-200">{{ $item['label'] }}</span>
                                @if (!empty($item['badge']))
                                    <span :class="ikonSaja ? 'lg:opacity-0 lg:duration-100' : 'lg:delay-100'"
                                        class="ml-auto inline-flex transition-opacity duration-200 min-w-[20px] items-center justify-center rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <!-- Profile + Log out -->
        <div class="space-y-0.5 border-t border-slate-200/80 bg-white/60 px-3 pb-4 pt-3 [@media(max-height:820px)]:py-2">
            {{-- Tombol Web Push (dulu di menu pengguna kanan atas). Disembunyikan sampai public/js/push.js
                 memastikan browser mendukung, lalu teksnya diisi push.js ("Aktifkan/Matikan notifikasi HP"). --}}
            <div :class="ikonSaja ? 'lg:opacity-0 lg:duration-100' : 'lg:delay-100'" class="transition-opacity duration-200">
                <button type="button" role="switch" aria-checked="false" data-push-toggle hidden data-url-key="{{ route('push.key') }}"
                    data-url-simpan="{{ route('push.simpan') }}" data-url-hapus="{{ route('push.hapus') }}"
                    class="spj-push-switch group/push mb-1 flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left transition hover:bg-slate-50 disabled:cursor-not-allowed">
                    <span class="min-w-0 flex-1">
                        <span class="block whitespace-nowrap text-[13px] font-semibold text-slate-800">Notifikasi HP</span>
                        <span data-push-label class="block truncate text-[11px] text-slate-500">Mati</span>
                    </span>
                    <span class="spj-switch" aria-hidden="true"><span class="spj-switch-knob"></span></span>
                </button>
            </div>
            @foreach ($footer as $item)
                @if (!empty($item['post']))
                    <form method="POST" action="{{ route($item['route']) }}">
                        @csrf
                        <button type="submit" :title="sidebarCollapsed ? '{{ $item['label'] }}' : ''"
                            class="{{ $link }} text-slate-800 hover:bg-red-50 hover:text-red-600">
                            <span class="{{ $tile }} bg-slate-100 text-slate-700 group-hover/link:bg-red-100 group-hover/link:text-red-600">
                                <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                            </span>
                            <span :class="ikonSaja ? 'lg:opacity-0 lg:duration-100' : 'lg:delay-100'" class="whitespace-nowrap transition-opacity duration-200">{{ $item['label'] }}</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route($item['route']) }}" :title="sidebarCollapsed ? '{{ $item['label'] }}' : ''"
                        class="{{ $link }} {{ $item['active'] ? $linkAktif : $linkBiasa }}">
                        <span class="{{ $tile }} {{ $item['active'] ? $tileAktif : $tileBiasa }}">
                            <svg class="h-[17px] w-[17px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                        </span>
                        <span :class="ikonSaja ? 'lg:opacity-0 lg:duration-100' : 'lg:delay-100'" class="whitespace-nowrap transition-opacity duration-200">{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </div>

    </div>
</aside>
