{{--
Pilihan Unit Kerja (combobox): bisa dicari, dikelompokkan, dan bisa dipakai dengan keyboard.
Dipasang di dalam form PK (_form.blade.php), jadi memakai state & method milik pkForm:
    unitId      -> unit terpilih (string)
    pilihUnit() -> mengisi Pihak Pertama, Pihak Kedua, dan IKU otomatis
Variabel: $unitGrup = [['label' => 'Nama grup', 'items' => [['id', 'kode', 'nama'], ...]], ...]
--}}
@once

    <script>
        // Komponen Alpine pilihan unit. Dipasang di dalam scope pkForm, jadi unitId & pilihUnit()
        // dipakai langsung dari markup (bukan dari method di bawah).
        window.pkUnitPicker = function (grup) {
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            return {
                grup: grup || [],
                buka: false,
                cari: '',
                sor: 0,

                // Hasil saring, tiap item membawa nomor urut global (idx) untuk navigasi keyboard
                get hasil() {
                    const kata = this.cari.toLowerCase().split(/\s+/).filter(Boolean);
                    let n = 0;
                    return this.grup
                        .map((g) => ({
                            label: g.label,
                            items: g.items
                                .filter((u) => {
                                    const h = (u.kode + ' ' + u.nama).toLowerCase();
                                    return kata.every((w) => h.includes(w));
                                })
                                .map((u) => ({ ...u, idx: n++ })),
                        }))
                        .filter((g) => g.items.length);
                },
                get rata() { return this.hasil.flatMap((g) => g.items); },
                get jumlah() { return this.rata.length; },

                item(id) {
                    for (const g of this.grup) {
                        const u = g.items.find((x) => x.id === String(id));
                        if (u) return { ...u, grup: g.label };
                    }
                    return null;
                },
                aktif() { return this.rata[this.sor] || null; },

                bukaPanel(id) {
                    this.cari = '';
                    this.buka = true;
                    const i = this.rata.findIndex((u) => u.id === String(id));
                    this.sor = i > -1 ? i : 0;
                    this.$nextTick(() => {
                        if (this.$refs.cari) this.$refs.cari.focus();
                        this.gulir();
                    });
                },
                tutup(fokus = true) {
                    this.buka = false;
                    if (fokus) this.$nextTick(() => { if (this.$refs.picu) this.$refs.picu.focus(); });
                },
                gerak(arah) {
                    if (!this.jumlah) return;
                    this.sor = (this.sor + arah + this.jumlah) % this.jumlah;
                    this.$nextTick(() => this.gulir());
                },
                gulir() {
                    const el = this.$refs.daftar && this.$refs.daftar.querySelector('[data-idx="' + this.sor + '"]');
                    if (el) el.scrollIntoView({ block: 'nearest' });
                },

                // Tandai kata yang cocok dengan pencarian (teks di-escape dulu)
                sorot(teks) {
                    const kata = this.cari.trim().split(/\s+/).filter(Boolean);
                    if (!kata.length) return esc(teks);
                    const re = new RegExp('(' + kata.map((w) => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|') + ')', 'gi');
                    return String(teks ?? '').split(re).map((p, i) => (i % 2 ? '<mark>' + esc(p) + '</mark>' : esc(p))).join('');
                },
            };
        };
    </script>
@endonce

<div x-data="pkUnitPicker(@js($unitGrup))" @keydown.escape="if (buka) { tutup() }"
    @click.outside="if (buka) { tutup(false) }">
    <span class="mb-1 block text-xs font-semibold text-gray-600" id="pk-unit-label">Unit kerja</span>

    <div class="relative">
        {{-- Pemicu --}}
        <button type="button" x-ref="picu" class="flex min-h-[2.9rem] w-full cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 bg-white py-2 pl-3 pr-14 text-left text-[13px] text-gray-900 transition hover:border-slate-300 focus-visible:border-blue-400 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-blue-400 motion-reduce:transition-none" role="combobox" :class="buka && '!border-blue-400 ring-1 ring-blue-400'" aria-haspopup="listbox"
            aria-controls="pk-unit-list" aria-labelledby="pk-unit-label" :aria-expanded="buka"
            @click="buka ? tutup() : bukaPanel(unitId)"
            @keydown.arrow-down.prevent="buka ? gerak(1) : bukaPanel(unitId)">
            <template x-if="item(unitId)">
                <span class="flex min-w-0 items-center gap-2.5">
                    <span class="min-w-[2.6rem] flex-none whitespace-nowrap rounded-md bg-blue-50 px-1.5 py-0.5 text-center text-xs font-bold text-blue-700" x-text="item(unitId).kode"></span>
                    <span class="flex min-w-0 flex-col leading-tight">
                        <span class="min-w-0 truncate" x-text="item(unitId).nama"></span>
                        <span class="truncate text-[11px] text-gray-400" x-text="item(unitId).grup"></span>
                    </span>
                </span>
            </template>
            <template x-if="!item(unitId)">
                <span class="text-gray-400">Pilih unit kerja</span>
            </template>
        </button>

        <button type="button" class="absolute right-9 top-1/2 -mt-[.8rem] h-[1.6rem] w-[1.6rem] cursor-pointer rounded-md border-0 bg-transparent text-[13px] leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-900" x-show="unitId" x-cloak title="Kosongkan unit"
            aria-label="Kosongkan unit" @click.stop="pilihUnit(''); if (buka) { tutup() }">✕</button>

        <svg class="pointer-events-none absolute right-3 top-1/2 -mt-2 h-4 w-4 text-slate-400 transition-transform motion-reduce:transition-none" :class="buka && 'rotate-180'" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 8l5 5 5-5" />
        </svg>

        {{-- Panel --}}
        <div class="absolute inset-x-0 top-[calc(100%+.35rem)] z-30 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xl" x-show="buka" x-cloak x-transition.opacity.duration.120ms>
            <div class="relative border-b border-slate-100 p-2 [&_input]:w-full [&_input]:rounded-lg [&_input]:border [&_input]:border-gray-200 [&_input]:bg-slate-50 [&_input]:py-2 [&_input]:pl-8 [&_input]:pr-3 [&_input]:text-[13px] [&_input]:text-gray-900 [&_input]:outline-none [&_input]:transition [&_input:focus]:border-blue-400 [&_input:focus]:bg-white [&_input:focus]:ring-1 [&_input:focus]:ring-blue-400 [&_svg]:pointer-events-none [&_svg]:absolute [&_svg]:left-[1.15rem] [&_svg]:top-1/2 [&_svg]:-mt-2 [&_svg]:h-4 [&_svg]:w-4 [&_svg]:text-slate-400">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    aria-hidden="true">
                    <circle cx="9" cy="9" r="5.5" />
                    <path d="M13.5 13.5L17 17" />
                </svg>
                <input type="text" x-ref="cari" x-model="cari" @input="sor = 0" autocomplete="off"
                    placeholder="Cari kode atau nama unit" aria-label="Cari unit"
                    @keydown.arrow-down.prevent="gerak(1)" @keydown.arrow-up.prevent="gerak(-1)"
                    @keydown.enter.prevent="if (aktif()) { pilihUnit(aktif().id); tutup(); }"
                    @keydown.tab="tutup(false)">
            </div>

            <div class="max-h-72 overflow-y-auto overscroll-contain px-1 pb-1 max-sm:max-h-56" id="pk-unit-list" role="listbox" x-ref="daftar">
                <template x-for="g in hasil" :key="g.label">
                    <div role="group" :aria-label="g.label">
                        <div class="sticky top-0 z-[1] bg-white px-2 pb-1 pt-2 text-xs font-semibold text-slate-500" x-text="g.label"></div>
                        <template x-for="u in g.items" :key="u.id">
                            <div role="option" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-[13px] text-gray-700 [&_mark]:rounded-sm [&_mark]:bg-yellow-200 [&_mark]:px-px [&_mark]:text-inherit [&_svg]:h-4 [&_svg]:w-4 [&_svg]:flex-none [&_svg]:text-blue-600" :data-idx="u.idx"
                                :aria-selected="String(unitId) === u.id"
                                :class="(String(unitId) === u.id ? (u.idx === sor ? 'bg-blue-100 text-blue-900 font-semibold' : 'bg-blue-50 text-blue-900 font-semibold') : (u.idx === sor ? 'bg-slate-100' : ''))"
                                @mouseenter="sor = u.idx" @click="pilihUnit(u.id); tutup()">
                                <span class="min-w-[2.6rem] flex-none whitespace-nowrap rounded-md bg-blue-50 px-1.5 py-0.5 text-center text-xs font-bold text-blue-700" x-html="sorot(u.kode)"></span>
                                <span class="min-w-0 truncate" x-html="sorot(u.nama)"></span>
                                <svg x-show="String(unitId) === u.id" viewBox="0 0 20 20" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4.5 10.5l3.5 3.5 7.5-8" />
                                </svg>
                            </div>
                        </template>
                    </div>
                </template>

                <p class="px-3 py-5 text-center text-xs text-gray-400" x-show="!jumlah" x-cloak>
                    Tidak ada unit yang cocok dengan “<span x-text="cari"></span>”.
                </p>
            </div>

            <div class="flex justify-between gap-2 border-t border-slate-100 bg-slate-50 px-3 py-1.5 text-[11px] text-slate-400 max-sm:[&>span:last-child]:hidden">
                <span x-text="jumlah + ' unit'"></span>
                <span>↑ ↓ pilih · Enter konfirmasi · Esc tutup</span>
            </div>
        </div>
    </div>
</div>
