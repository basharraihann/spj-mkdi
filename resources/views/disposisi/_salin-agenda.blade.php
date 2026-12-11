{{--
    Popup "Salin agenda" (tab Daftar Disposisi, untuk TU).
    Pilih tanggal -> teks agenda lengkap siap tempel ke WhatsApp (jam, tempat, link, penyelenggara, yang hadir, instruksi).
    Teks dibuat server (DisposisiController@salinAgenda -> App\Services\SalinAgenda) dan masih bisa diedit sebelum disalin.
    Dibuka lewat event 'buka-salin-agenda' dari tombol di kartu atas.
--}}
@php
    $hariIni = today();
    $besok = today()->addDay();
    // Senin minggu ini sampai Jumat
    $senin = today()->startOfWeek();
    $jumat = today()->startOfWeek()->addDays(4);
@endphp

<div x-data="{
        buka: false,
        dari: '{{ $hariIni->toDateString() }}',
        sampai: '{{ $hariIni->toDateString() }}',
        pilihan: 'hari',
        unitSaja: true,
        teks: '',
        jumlah: 0,
        muat: false,
        galat: '',
        tersalin: false,
        set(p, d, s) { this.pilihan = p; this.dari = d; this.sampai = s; this.ambil(); },
        async ambil() {
            if (!this.dari || !this.sampai) return;
            if (this.sampai < this.dari) this.sampai = this.dari;
            this.muat = true; this.galat = ''; this.tersalin = false;
            try {
                const url = new URL(@js(route('disposisi.salin-agenda')));
                url.searchParams.set('dari', this.dari);
                url.searchParams.set('sampai', this.sampai);
                url.searchParams.set('unit', this.unitSaja ? 1 : 0);
                const r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const j = await r.json();
                if (!r.ok) throw new Error(j.message || 'Agendanya gagal dimuat.');
                this.teks = j.teks; this.jumlah = j.jumlah;
            } catch (e) {
                this.galat = e.message || 'Gagal memuat agenda. Coba lagi ya.';
            } finally {
                this.muat = false;
            }
        },
        async salin() {
            try {
                await navigator.clipboard.writeText(this.teks);
            } catch (e) {
                // Cadangan untuk browser/HTTP yang tidak mengizinkan clipboard API
                this.$refs.teks.select();
                document.execCommand('copy');
            }
            this.tersalin = true;
            setTimeout(() => this.tersalin = false, 2500);
        },
        wa() { return 'https://wa.me/?text=' + encodeURIComponent(this.teks); },
    }"
    @buka-salin-agenda.window="buka = true; if (!teks) ambil(); $nextTick(() => $refs.teks?.focus())"
    @keydown.escape.window="buka = false">

    <div x-show="buka" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/40 sm:items-center sm:p-4"
        @click.self="buka = false" role="dialog" aria-modal="true" aria-labelledby="judul-salin-agenda">
        <div class="flex max-h-[92vh] w-full max-w-xl flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl">

            <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 id="judul-salin-agenda" class="text-base font-semibold text-slate-900">Salin agenda untuk WhatsApp</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih tanggalnya, cek teksnya, lalu salin atau langsung buka WhatsApp.</p>
                </div>
                <x-tombol-aksi jenis="batal" :hanya-ikon="true" x-on:click="buka = false">Tutup</x-tombol-aksi>
            </div>

            <div class="space-y-3 overflow-y-auto px-5 py-4">
                {{-- Pilihan cepat --}}
                @php
                    $chip = 'inline-flex h-8 items-center rounded-full border px-3 text-xs font-medium transition';
                @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach ([
                        ['hari', 'Hari ini', $hariIni, $hariIni],
                        ['besok', 'Besok', $besok, $besok],
                        ['minggu', 'Minggu ini', $senin, $jumat],
                    ] as [$kode, $label, $d, $s])
                        <button type="button" @click="set('{{ $kode }}', '{{ $d->toDateString() }}', '{{ $s->toDateString() }}')"
                            :class="pilihan === '{{ $kode }}' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'"
                            class="{{ $chip }}">{{ $label }}</button>
                    @endforeach
                    <button type="button" @click="pilihan = 'atur'"
                        :class="pilihan === 'atur' ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'"
                        class="{{ $chip }}">Pilih tanggal</button>
                </div>

                <div x-show="pilihan === 'atur'" x-cloak class="grid grid-cols-2 gap-2">
                    <label class="text-xs font-medium text-slate-600">Dari
                        <input type="date" x-model="dari" @change="ambil()" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-100">
                    </label>
                    <label class="text-xs font-medium text-slate-600">Sampai
                        <input type="date" x-model="sampai" @change="ambil()" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-100">
                    </label>
                </div>

                @if (auth()->user()->unit_id)
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" x-model="unitSaja" @change="ambil()" class="rounded border-slate-300 text-blue-600 focus:ring-blue-200">
                        Hanya agenda unit saya ({{ auth()->user()->unit?->nama ?? 'unit kamu' }})
                    </label>
                @endif

                {{-- Pratinjau teks (bisa diedit) --}}
                <div class="relative">
                    <textarea x-ref="teks" x-model="teks" rows="14" aria-label="Teks agenda"
                        class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-3 font-mono text-[12.5px] leading-relaxed text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100"
                        :class="muat ? 'opacity-50' : ''"></textarea>
                    <p x-show="muat" class="absolute inset-0 grid place-items-center text-sm text-slate-500">Lagi nyiapin agendanya…</p>
                </div>
                <p x-show="galat" x-cloak x-text="galat" class="text-sm text-red-600"></p>
                <p x-show="!galat && !muat" class="text-xs text-slate-500"><span x-text="jumlah"></span> agenda. Teks masih bisa kamu edit sebelum disalin.</p>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end">
                <a :href="wa()" target="_blank" rel="noopener noreferrer"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                    Buka di WhatsApp
                </a>
                <button type="button" @click="salin()" :disabled="muat || !teks"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-md border border-blue-700 bg-blue-700 px-4 text-sm font-medium text-white transition hover:bg-blue-800 disabled:opacity-50">
                    <span x-text="tersalin ? 'Tersalin! Tinggal tempel di WA' : 'Salin teks'">Salin teks</span>
                </button>
            </div>
        </div>
    </div>
</div>
