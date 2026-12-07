{{--
    Pemilih tujuan disposisi: penerima (kiri), instruksi + catatan + batas waktu (kanan), tombol kirim.
    Dipakai di dalam <form> pada halaman detail disposisi (show.blade.php).

    Variabel (dari include):
      idForm      id unik form (mis. teruskan-12)
      sudahDapat  array id user yang sudah punya disposisi di surat ini (terkunci, tidak bisa dipilih)
      awal        nilai awal saat mode ubah: kepada[], instruksi[], catatan, batas_waktu
      pakaiOld    true kalau form ini yang baru gagal validasi (pakai old())
      edit        true = mode ubah (penerima boleh dikosongkan)
      tombol      teks tombol kirim

    Variabel dari halaman induk:
      $penerima   koleksi dari DisposisiController::daftarPenerima()
                  tiap item: id, nama, role, unit, status, user

    Field yang dikirim ke server:
      kepada[], instruksi[], catatan, batas_waktu
--}}
@php
    $idForm = $idForm ?? 'tujuan';
    $pakaiOld = $pakaiOld ?? false;
    $edit = $edit ?? false;
    $tombol = $tombol ?? 'Kirim disposisi';
    $awal = $awal ?? [];

    $daftar = collect($penerima ?? []);
    $perUnit = $daftar->groupBy('unit');

    $kunci = collect($sudahDapat ?? [])->map(fn($i) => (string) $i)->values()->all();
    // PNS atau bukan: dibaca dari field 'status' pada daftarPenerima() (nilai "PNS" = PNS, selain itu Non-PNS)
    $adalahPns = fn($p) => strtolower(trim((string) ($p['status'] ?? ''))) === 'pns';
    $peta = $daftar->mapWithKeys(fn($p) => [(string) $p['id'] => ['nama' => $p['nama'], 'unit' => $p['unit'], 'pns' => $adalahPns($p)]])->all();

    $awalKepada = collect($pakaiOld ? (array) old('kepada', []) : ($awal['kepada'] ?? []))->map(fn($i) => (string) $i)->values()->all();
    $semuaIns = array_values($pakaiOld ? (array) old('instruksi', []) : (array) ($awal['instruksi'] ?? []));
    // Instruksi bawaan (dicentang) dan instruksi ketik manual dipisah
    $awalInstruksi = array_values(array_filter($semuaIns, fn($i) => array_key_exists($i, \App\Models\Disposisi::INSTRUKSI)));
    $awalLain = $pakaiOld && old('instruksi_lain') !== null
        ? (string) old('instruksi_lain')
        : implode('; ', array_filter($semuaIns, fn($i) => is_string($i) && !array_key_exists($i, \App\Models\Disposisi::INSTRUKSI)));
    $nilaiCatatan = $pakaiOld ? old('catatan') : ($awal['catatan'] ?? '');
    $nilaiBatas = $pakaiOld ? old('batas_waktu') : ($awal['batas_waktu'] ?? '');

    $lblStep = 'flex items-center gap-2 text-sm font-semibold text-slate-900';
    $noStep = 'grid h-6 w-6 flex-none place-items-center rounded-full bg-orange-600 text-xs font-bold text-white';
    $galat = 'mt-1.5 text-xs text-red-600';
    $inputDasar = 'block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400 outline-none transition hover:border-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100';
@endphp

<div class="space-y-4"
    x-data="{
        cari: '',
        hanya: false,
        jenis: 'semua',
        maks: 30,
        bolehKosong: @js((bool) $edit),
        dipilih: @js($awalKepada),
        instruksi: @js($awalInstruksi),
        lain: @js($awalLain),
        batas: @js((string) $nilaiBatas),
        peta: @js((object) $peta),
        kunci: @js($kunci),

        tampil(id) {
            id = String(id);
            const p = this.peta[id];
            if (!p) return false;
            const k = this.cari.trim().toLowerCase();
            const cocok = !k || p.nama.toLowerCase().includes(k) || p.unit.toLowerCase().includes(k);
            const jenisOk = this.jenis === 'semua' || (this.jenis === 'pns') === !!p.pns;
            return cocok && jenisOk && (!this.hanya || this.dipilih.includes(id));
        },
        ada() { return Object.keys(this.peta).some((i) => this.tampil(i)); },
        nama(id) { return this.peta[String(id)]?.nama ?? ''; },
        lepas(id) { this.dipilih = this.dipilih.filter((i) => i !== String(id)); },
        hitung(j) { return Object.values(this.peta).filter((p) => j === 'semua' || (j === 'pns') === !!p.pns).length; },
        terlihat(ids) { return ids.map(String).filter((i) => this.tampil(i)); },
        bisaDipilih(ids) { return this.terlihat(ids).filter((i) => !this.kunci.includes(i)); },
        semua(ids) { const s = this.bisaDipilih(ids); return s.length > 0 && s.every((i) => this.dipilih.includes(i)); },
        gabung(ids) {
            if (this.semua(ids)) {
                const lepas = this.terlihat(ids);
                this.dipilih = this.dipilih.filter((i) => !lepas.includes(i));
            } else {
                this.bisaDipilih(ids).forEach((i) => { if (!this.dipilih.includes(i)) this.dipilih.push(i); });
            }
        },
        atur(hari) {
            const d = new Date();
            d.setDate(d.getDate() + hari);
            this.batas = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        },
        get pesan() {
            if (this.dipilih.length > this.maks) return 'Maksimal ' + this.maks + ' penerima';
            if (!this.bolehKosong && this.dipilih.length === 0) return 'Pilih minimal satu penerima';
            if (this.jumlahIns === 0) return 'Pilih atau ketik minimal satu instruksi';
            return '';
        },
        get jumlahIns() { return this.instruksi.length + this.lain.split(';').filter((x) => x.trim() !== '').length; },
        get siap() { return this.pesan === ''; },
    }">

    <div class="grid gap-5 lg:grid-cols-2 lg:items-start">

        {{-- ============ KIRI: 1. Penerima ============ --}}
        <section aria-labelledby="{{ $idForm }}-h-penerima" class="min-w-0 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h4 id="{{ $idForm }}-h-penerima" class="{{ $lblStep }}">
                    <span class="{{ $noStep }}">1</span>
                    Pilih penerima
                </h4>
                <button type="button" @click="hanya = !hanya" x-show="dipilih.length > 0" x-cloak
                    :class="hanya ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                    class="rounded-full border px-3 py-1 text-xs font-medium transition focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                    <span x-text="hanya ? 'Tampilkan semua' : 'Lihat yang dipilih (' + dipilih.length + ')'"></span>
                </button>
            </div>

            {{-- Pencarian --}}
            <div class="relative">
                <label for="{{ $idForm }}-cari" class="sr-only">Cari penerima</label>
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                </svg>
                <input id="{{ $idForm }}-cari" type="search" x-model="cari" autocomplete="off"
                    placeholder="Cari nama atau unit…" @keydown.enter.prevent
                    class="{{ $inputDasar }} px-3 py-2 pl-9">
            </div>

            {{-- Filter jenis kepegawaian --}}
            <div class="inline-flex w-full rounded-lg bg-slate-100 p-0.5 text-xs font-medium" role="group"
                aria-label="Filter jenis kepegawaian">
                @foreach ([['semua', 'Semua'], ['pns', 'PNS'], ['nonpns', 'Non-PNS']] as [$nilaiJ, $teksJ])
                    <button type="button" @click="jenis = '{{ $nilaiJ }}'"
                        :class="jenis === '{{ $nilaiJ }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        class="flex-1 rounded-md px-3 py-1.5 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                        {{ $teksJ }} <span class="text-slate-400" x-text="'(' + hitung('{{ $nilaiJ }}') + ')'"></span>
                    </button>
                @endforeach
            </div>

            {{-- Penerima terpilih --}}
            <div x-show="dipilih.length > 0" x-cloak
                class="flex max-h-20 flex-wrap gap-1.5 overflow-y-auto rounded-lg bg-blue-50/70 p-2">
                <template x-for="id in dipilih" :key="id">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-blue-600 py-0.5 pl-2.5 pr-1 text-xs font-medium text-white">
                        <span x-text="nama(id)"></span>
                        <button type="button" @click="lepas(id)" aria-label="Lepas penerima"
                            class="grid h-4 w-4 place-items-center rounded-full bg-white/20 transition hover:bg-white/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                            <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="3" stroke-linecap="round" aria-hidden="true">
                                <path d="M6 6l12 12M18 6L6 18" />
                            </svg>
                        </button>
                    </span>
                </template>
            </div>

            {{-- Daftar per unit --}}
            <div class="max-h-[22rem] space-y-3 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50/50 p-2.5">
                @forelse ($perUnit as $unit => $anggota)
                    @php $idUnit = $anggota->pluck('id')->map(fn($i) => (string) $i)->values()->all(); @endphp
                    <div x-data="{ ids: @js($idUnit) }" x-show="ids.some((i) => tampil(i))">
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $unit }}</p>
                            <button type="button" @click="gabung(ids)" x-show="bisaDipilih(ids).length > 0"
                                class="rounded-md px-2 py-0.5 text-xs font-medium text-blue-700 transition hover:bg-blue-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                                <span x-text="semua(ids) ? 'Lepas semua' : 'Pilih semua'"></span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-1.5 xl:grid-cols-2">
                            @foreach ($anggota as $p)
                                @php
                                    $id = (string) $p['id'];
                                    $terkunci = in_array($id, $kunci, true);
                                @endphp
                                <label x-show="tampil('{{ $id }}')"
                                    class="relative block {{ $terkunci ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                                    <input type="checkbox" name="kepada[]" value="{{ $id }}" x-model="dipilih"
                                        @disabled($terkunci) class="peer sr-only">
                                    <div @if ($terkunci) class="flex min-h-[2.75rem] items-center gap-2 rounded-lg border border-slate-200 bg-slate-100 p-2 opacity-70"
                                    @else
                                            :class="dipilih.includes('{{ $id }}') ? 'border-blue-600 bg-blue-50 ring-1 ring-blue-600' : 'border-slate-200 bg-white hover:border-slate-300'"
                                        class="flex min-h-[2.75rem] items-center gap-2 rounded-lg border p-2 transition peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100" @endif>
                                        <x-avatar :user="$p['user']" class="h-8 w-8 flex-none text-xs" />
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-[13px] font-medium text-slate-900">{{ $p['nama'] }}</p>
                                            <p class="truncate text-xs text-slate-500">
                                                {{ $terkunci ? 'Sudah mendapat disposisi' : $p['role'] }}</p>
                                        </div>
                                        @unless ($terkunci)
                                            <span
                                                class="grid h-5 w-5 flex-none place-items-center rounded-full border transition"
                                                :class="dipilih.includes('{{ $id }}') ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 text-transparent'">
                                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="3" stroke-linecap="round"
                                                    stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M5 13l4 4L19 7" />
                                                </svg>
                                            </span>
                                        @else
                                            <svg class="h-4 w-4 flex-none text-slate-400" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M5 13l4 4L19 7" />
                                            </svg>
                                        @endunless
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-slate-500">Belum ada penerima yang bisa dipilih.</p>
                @endforelse

                <p x-show="!ada()" x-cloak class="py-4 text-center text-sm text-slate-500">
                    Nggak ada penerima yang cocok sama pencarianmu.
                </p>
            </div>

            @if ($pakaiOld)
                @error('kepada')
                    <p class="{{ $galat }}">{{ $message }}</p>
                @enderror
            @endif
        </section>

        {{-- ============ KANAN: 2. Instruksi + 3. Catatan & batas waktu ============ --}}
        <div class="min-w-0 space-y-4">

            {{-- 2. Instruksi --}}
            <section aria-labelledby="{{ $idForm }}-h-instruksi" class="space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 id="{{ $idForm }}-h-instruksi" class="{{ $lblStep }}">
                        <span class="{{ $noStep }}">2</span>
                        Pilih instruksi
                    </h4>
                    <p class="text-xs text-slate-500">Boleh pilih lebih dari satu, atau ketik sendiri</p>
                </div>

                <div class="grid grid-cols-2 gap-1.5">
                    @foreach (\App\Models\Disposisi::INSTRUKSI as $kunciIns => $labelIns)
                        <label class="relative block cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="{{ $kunciIns }}" x-model="instruksi"
                                class="peer sr-only">
                            <div :class="instruksi.includes('{{ $kunciIns }}') ? 'border-blue-600 bg-blue-50 text-blue-900 ring-1 ring-blue-600' : 'border-slate-200 bg-white text-slate-800 hover:border-slate-300'"
                                class="flex min-h-[2.25rem] items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 transition peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100">
                                <span class="text-[13px] font-medium leading-tight">{{ $labelIns }}</span>
                                <span
                                    class="grid h-5 w-5 flex-none place-items-center rounded-full border transition"
                                    :class="instruksi.includes('{{ $kunciIns }}') ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 text-transparent'">
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="3" stroke-linecap="round" stroke-linejoin="round"
                                        aria-hidden="true">
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div>
                    <label for="{{ $idForm }}-instruksi-lain" class="mb-1 block text-xs font-medium text-slate-600">
                        Instruksi lainnya <span class="font-normal text-slate-400">(ketik manual, pisahkan dengan titik koma bila lebih dari satu)</span>
                    </label>
                    <input type="text" id="{{ $idForm }}-instruksi-lain" name="instruksi_lain" x-model="lain" maxlength="300"
                        placeholder="Contoh: Siapkan paparan untuk rapat Senin"
                        class="{{ $inputDasar }} px-3 py-2">
                </div>

                @if ($pakaiOld)
                    @error('instruksi')
                        <p class="{{ $galat }}">{{ $message }}</p>
                    @enderror
                @endif
            </section>

            {{-- 3. Catatan & batas waktu --}}
            <section aria-labelledby="{{ $idForm }}-h-catatan" class="space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 id="{{ $idForm }}-h-catatan" class="{{ $lblStep }}">
                        <span class="{{ $noStep }}">3</span>
                        Catatan dan batas waktu
                    </h4>
                    <p class="text-xs text-slate-500">Opsional</p>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="{{ $idForm }}-catatan"
                            class="mb-1 block text-sm font-medium text-slate-700">Catatan untuk penerima</label>
                        <textarea id="{{ $idForm }}-catatan" name="catatan" rows="2" maxlength="2000"
                            placeholder="Arahan tambahan, misalnya hal yang perlu disiapkan"
                            class="{{ $inputDasar }} px-3 py-2">{{ $nilaiCatatan }}</textarea>
                        @if ($pakaiOld)
                            @error('catatan')
                                <p class="{{ $galat }}">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div>
                        <label for="{{ $idForm }}-batas"
                            class="mb-1 block text-sm font-medium text-slate-700">Batas waktu</label>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <input id="{{ $idForm }}-batas" type="date" name="batas_waktu" x-model="batas"
                                class="{{ $inputDasar }} !w-auto px-3 py-1.5">
                            @foreach ([['Besok', 1], ['3 hari', 3], ['1 minggu', 7], ['2 minggu', 14]] as [$teks, $hari])
                                <button type="button" @click="atur({{ $hari }})"
                                    class="rounded-full border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">{{ $teks }}</button>
                            @endforeach
                            <button type="button" @click="batas = ''" x-show="batas" x-cloak
                                class="rounded-full px-2.5 py-1 text-xs font-medium text-slate-500 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-slate-200">Hapus</button>
                        </div>
                        @if ($pakaiOld)
                            @error('batas_waktu')
                                <p class="{{ $galat }}">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- ============ Kirim ============ --}}
    <div class="flex flex-col gap-3 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">
            <span x-show="siap">
                <b class="text-slate-900" x-text="dipilih.length"></b> penerima ·
                <b class="text-slate-900" x-text="jumlahIns"></b> instruksi
            </span>
            <span x-show="!siap" x-cloak class="text-amber-700" x-text="pesan"></span>
        </p>
        <button type="submit" :disabled="!siap"
            class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-blue-600">{{ $tombol }}</button>
    </div>
</div>