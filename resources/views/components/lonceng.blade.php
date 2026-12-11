{{-- Lonceng notifikasi. Pakai: <x-lonceng /> (taruh di navbar). Butuh Alpine.js dan meta csrf-token. --}}
<style>
    @keyframes lonceng-getar {

        0%,
        100% {
            transform: rotate(0);
        }

        15% {
            transform: rotate(14deg);
        }

        30% {
            transform: rotate(-12deg);
        }

        45% {
            transform: rotate(8deg);
        }

        60% {
            transform: rotate(-5deg);
        }

        75% {
            transform: rotate(2deg);
        }
    }

    .lonceng-getar {
        transform-origin: 50% 10%;
        animation: lonceng-getar .8s ease-in-out;
    }

    @media (prefers-reduced-motion: reduce) {
        .lonceng-getar {
            animation: none;
        }
    }
</style>

<div class="relative" x-data="{
        buka: false, belum: 0, daftar: [], memuat: true, tab: 'semua', getar: false,
        hal: 1, perHal: 5,

        get tampil() { return this.tab === 'belum' ? this.daftar.filter(n => !n.dibaca) : this.daftar; },
        get totalHal() { return Math.max(1, Math.ceil(this.tampil.length / this.perHal)); },
        get halaman() { return this.tampil.slice((this.hal - 1) * this.perHal, this.hal * this.perHal); },
        get dari() { return this.tampil.length ? (this.hal - 1) * this.perHal + 1 : 0; },
        get sampai() { return Math.min(this.hal * this.perHal, this.tampil.length); },
        jepit() { if (this.hal > this.totalHal) this.hal = this.totalHal; },

        async muat() {
            try {
                const r = await fetch('{{ route('notifikasi.data') }}', { headers: { 'Accept': 'application/json' } });
                if (!r.ok) return;
                const d = await r.json();
                if (!this.memuat && d.belum > this.belum) {
                    this.getar = true;
                    setTimeout(() => this.getar = false, 900);
                }
                this.belum = d.belum;
                this.daftar = d.daftar;
                this.jepit();
            } catch (e) {} finally { this.memuat = false; }
        },
        async bacaSemua() {
            this.daftar = this.daftar.map(n => ({ ...n, dibaca: true }));
            this.belum = 0;
            this.jepit();
            try {
                await fetch('{{ route('notifikasi.baca-semua') }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
                });
            } catch (e) {}
            this.muat();
        }
    }" x-init="muat(); setInterval(() => muat(), 30000)" @click.outside="buka = false"
    @keydown.escape.window="buka = false">

    {{-- Tombol lonceng --}}
    <button type="button" @click="buka = !buka; if (buka) { hal = 1; }" aria-label="Notifikasi" aria-haspopup="true"
        :aria-expanded="buka"
        class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border bg-white text-gray-600 shadow-sm transition hover:bg-gray-50 hover:text-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        :class="buka ? 'border-blue-200 bg-blue-50 text-blue-700 ring-4 ring-blue-100' : 'border-gray-200'">
        <svg class="h-5 w-5" :class="getar ? 'lonceng-getar' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 1112 0c0 7 3 9 3 9H3s3-2 3-9" />
            <path d="M10.3 21a1.9 1.9 0 003.4 0" />
        </svg>
        <span x-show="belum > 0" x-text="belum > 9 ? '9+' : belum" x-cloak
            class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-semibold leading-none text-white ring-2 ring-white"></span>
    </button>

    {{-- Panel --}}
    <div x-show="buka" x-cloak x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="fixed inset-x-3 top-16 z-50 origin-top-right overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl shadow-gray-900/10 ring-1 ring-black/5 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-[23rem]">

        {{-- Header --}}
        <div class="px-4 pb-2.5 pt-3">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-gray-900">Notifikasi</h2>
                    <span x-show="belum > 0" x-cloak x-text="belum + ' baru'"
                        class="rounded-full bg-blue-100 px-1.5 py-0.5 text-[11px] font-medium leading-none text-blue-700"></span>
                </div>
                <button type="button" x-show="belum > 0" x-cloak @click="bacaSemua()"
                    class="inline-flex items-center gap-1 rounded-md px-1.5 py-1 text-xs font-medium text-blue-700 transition hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12.5l5 5L17 7" />
                        <path d="M12 15.5l1.5 1.5L22 8.5" />
                    </svg>
                    Tandai semua dibaca
                </button>
            </div>

            {{-- Tab --}}
            <div class="mt-2.5 grid grid-cols-2 gap-0.5 rounded-lg bg-gray-100 p-0.5 text-xs font-medium"
                role="tablist">
                <button type="button" role="tab" @click="tab = 'semua'; hal = 1" :aria-selected="tab === 'semua'"
                    class="rounded-md py-1 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600"
                    :class="tab === 'semua' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'">
                    Semua
                </button>
                <button type="button" role="tab" @click="tab = 'belum'; hal = 1" :aria-selected="tab === 'belum'"
                    class="rounded-md py-1 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600"
                    :class="tab === 'belum' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700'">
                    Belum dibaca
                </button>
            </div>
        </div>

        {{-- Daftar (tanpa scroll: dipotong per halaman, tinggi dikunci supaya tombol halaman tidak loncat) --}}
        <div class="border-t border-gray-100" :class="totalHal > 1 ? 'min-h-[20.25rem]' : ''">

            {{-- Skeleton saat memuat --}}
            <template x-if="memuat">
                <div class="divide-y divide-gray-100" aria-hidden="true">
                    <template x-for="i in 3" :key="i">
                        <div class="flex h-16 animate-pulse items-center gap-3 px-4">
                            <div class="h-8 w-8 flex-none rounded-lg bg-gray-100"></div>
                            <div class="flex-1 space-y-1.5">
                                <div class="h-3 w-1/3 rounded bg-gray-100"></div>
                                <div class="h-2.5 w-5/6 rounded bg-gray-100"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <ul x-show="!memuat" class="divide-y divide-gray-100">
                <template x-for="n in halaman" :key="n.id">
                    <li>
                        <a :href="n.url" :title="n.pesan"
                            class="flex h-16 items-center gap-3 px-4 transition hover:bg-gray-50 focus-visible:bg-gray-50 focus-visible:outline-none"
                            :class="n.dibaca ? '' : 'bg-blue-50/40'">

                            {{-- Ikon (titik biru = belum dibaca) --}}
                            <span class="relative flex h-8 w-8 flex-none items-center justify-center rounded-lg"
                                :class="n.dibaca ? 'bg-gray-100 text-gray-500' : 'bg-blue-100 text-blue-700'">
                                <svg x-show="n.tipe === 'rapat'" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                    stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="16" rx="2" />
                                    <path d="M16 3v4M8 3v4M3 11h18" />
                                </svg>
                                <svg x-show="n.tipe !== 'rapat'" class="h-4 w-4" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                    stroke-linejoin="round" aria-hidden="true">
                                    <path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z" />
                                    <path d="M14 3v5h5" />
                                    <path d="M9 14h6M9 17h4" />
                                </svg>
                                <span x-show="!n.dibaca"
                                    class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-blue-600 ring-2 ring-white"
                                    aria-label="Belum dibaca"></span>
                            </span>

                            {{-- Isi: judul, pesan 1 baris, waktu --}}
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[13px] leading-[18px]"
                                    :class="n.dibaca ? 'font-medium text-gray-700' : 'font-semibold text-gray-900'"
                                    x-text="n.judul"></span>
                                <span class="block truncate text-xs leading-4 text-gray-500" x-text="n.pesan"></span>
                                <span class="block text-[11px] leading-[14px] text-gray-400" x-text="n.waktu"></span>
                            </span>
                        </a>
                    </li>
                </template>
            </ul>

            {{-- Kosong --}}
            <div x-show="!memuat && tampil.length === 0" x-cloak
                class="flex flex-col items-center px-6 py-9 text-center">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 8a6 6 0 1112 0c0 7 3 9 3 9H3s3-2 3-9" />
                        <path d="M10.3 21a1.9 1.9 0 003.4 0" />
                    </svg>
                </span>
                <p class="mt-2.5 text-[13px] font-semibold text-gray-900"
                    x-text="tab === 'belum' ? 'Semua sudah dibaca' : 'Belum ada notifikasi nih'"></p>
                <p class="mt-0.5 max-w-[15rem] text-xs text-gray-500"
                    x-text="tab === 'belum' ? 'Udah beres semua, nggak ada notifikasi baru.' : 'Nanti disposisi dan feedback buat kamu muncul di sini.'">
                </p>
            </div>
        </div>

        {{-- Paginasi (hanya muncul kalau lebih dari satu halaman) --}}
        <div x-show="!memuat && totalHal > 1" x-cloak
            class="flex items-center justify-between border-t border-gray-100 px-4 py-2">
            <p class="text-xs text-gray-500">
                <span x-text="dari + '–' + sampai"></span> dari <span x-text="tampil.length"></span>
            </p>
            <div class="flex items-center gap-1">
                <button type="button" @click="hal--" :disabled="hal <= 1" aria-label="Halaman sebelumnya"
                    class="flex h-7 w-7 items-center justify-center rounded-md border border-gray-200 text-gray-600 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 6l-6 6 6 6" />
                    </svg>
                </button>
                <span class="min-w-[2.75rem] text-center text-xs tabular-nums text-gray-600"
                    x-text="hal + ' / ' + totalHal"></span>
                <button type="button" @click="hal++" :disabled="hal >= totalHal" aria-label="Halaman berikutnya"
                    class="flex h-7 w-7 items-center justify-center rounded-md border border-gray-200 text-gray-600 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 6l6 6-6 6" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Footer (tampil jika route notifikasi.index ada) --}}
        @if (Route::has('notifikasi.index'))
            <a href="{{ route('notifikasi.index') }}"
                class="block border-t border-gray-100 bg-gray-50/60 px-4 py-2 text-center text-xs font-medium text-blue-700 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600">
                Lihat semua notifikasi
            </a>
        @endif
    </div>
</div>