{{--
    Dasar kegiatan (surat disposisi) + IKU, untuk form agenda dan form memo mandiri.
    Variabel:
      $ikuDaftar       : SasaranKegiatan::pilihan(...)
      $suratPilihan    : Collection DisposisiSurat (id, nomor_surat, perihal, tanggal_kegiatan, iku_id, non_iku)
      $ikuNilai        : '' | 'non' | id IKU terpasang
      $suratNilai      : id surat terpasang / terpilih
      $alasanNilai     : alasan tersimpan
      $tanpaSuratWajib : true = tanpa surat wajib beralasan (agenda); false = memo mandiri
      $prefill         : nama field yang boleh diisi otomatis dari surat (mis. ['uraian_kegiatan','tanggal_mulai','tanggal_selesai'])
      $autoIsi         : true = isi otomatis saat halaman dibuka dengan surat sudah terpilih (mode buat)
      $ikuKunci        : true = IKU terkunci (memo sudah SAKTI/SP2D)
--}}
@php
    $ikuDaftar = $ikuDaftar ?? collect();
    $suratPilihan = $suratPilihan ?? collect();
    $tanpaSuratWajib = $tanpaSuratWajib ?? true;
    $prefill = $prefill ?? [];
    $ikuKunci = $ikuKunci ?? false;
    // 'disposisi' (memo mandiri) | 'surat_tugas' (agenda: dasar = surat tugas, disposisi asalnya ikut tersimpan)
    $sumber = $sumber ?? 'disposisi';
    $modeST = $sumber === 'surat_tugas';
    $suratIdAwal = $suratIdAwal ?? '';
    $banyakTahun = $ikuDaftar->pluck('tahun')->unique()->count() > 1;

    $adaOld = session()->hasOldInput();
    $pilihIku = (string) ($adaOld ? old('iku', '') : ($ikuNilai ?? ''));
    $pilihSurat = (string) ($adaOld ? old($modeST ? 'surat_tugas_id' : 'surat_id', '') : ($suratNilai ?? ''));
    $hiddenSurat = (string) ($adaOld ? old('surat_id', '') : ($modeST ? ($suratPilihan->firstWhere('id', (int) $pilihSurat)?->disposisi_surat_id ?: $suratIdAwal) : ''));
    $isiAlasan = (string) ($adaOld ? old('iku_alasan', '') : ($alasanNilai ?? ''));

    // Untuk label badge IKU di kartu pratinjau surat
    $ikuMap = $ikuDaftar->flatMap(fn($sk) => $sk->iku)->keyBy('id');

    $kelas = 'block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-none outline-none transition focus:ring-4 disabled:bg-slate-100 disabled:text-slate-500';
    $normal = 'border-slate-300 hover:border-slate-400 focus:border-blue-500 focus:ring-blue-100';
    $salah = 'border-red-400 focus:border-red-500 focus:ring-red-100';
    $lbl = 'mb-1.5 block text-xs font-semibold text-slate-600';
@endphp

@if ($ikuDaftar->isNotEmpty() || $suratPilihan->isNotEmpty())
    <div id="iku-blok" data-tanpa-surat-wajib="{{ $tanpaSuratWajib ? 1 : 0 }}" data-prefill="{{ implode(',', $prefill) }}"
        data-auto-isi="{{ ($autoIsi ?? false) ? 1 : 0 }}" data-kunci="{{ $ikuKunci ? 1 : 0 }}"
        class="space-y-3 rounded-xl border border-blue-100 bg-blue-50/40 p-4">
        <div>
            <p class="text-sm font-semibold text-slate-800">{{ $modeST ? 'Dasar surat tugas' : 'Dasar kegiatan' }} &amp; IKU</p>
            <p class="text-xs text-slate-500">
                @if ($modeST)
                    Pilih surat tugas kalau kegiatan ini berdasar dari sana. Nomor ST, kegiatan, tanggal, dan IKU (dari disposisi asalnya) ikut terisi.
                @else
                    Pilih surat disposisi kalau kegiatan ini berasal dari sana. IKU ikut terisi dari surat dan tidak bisa diganti.
                @endif
            </p>
        </div>

        @if ($ikuKunci)
            <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                IKU terkunci karena memo sudah SAKTI/SP2D. Hubungi admin untuk mengubahnya.
            </p>
        @endif

        {{-- Surat disposisi --}}
        <div>
            <label for="iku-surat" class="{{ $lbl }}">{{ $modeST ? 'Surat tugas' : 'Surat disposisi' }} <span
                    class="font-normal text-slate-400">(opsional)</span></label>
            <div class="relative">
                @if ($modeST)
                    <input type="hidden" name="surat_id" id="iku-surat-disposisi" value="{{ $hiddenSurat }}" @disabled($ikuKunci)>
                @endif
                <select id="iku-surat" name="{{ $modeST ? 'surat_tugas_id' : 'surat_id' }}" data-allow-empty="1"
                    data-placeholder="{{ $modeST ? 'Cari surat tugas...' : 'Cari surat disposisi...' }}" @disabled($ikuKunci)
                    class="js-searchable {{ $kelas }} {{ $errors->has('surat_id') ? $salah : $normal }}">
                    <option value="">{{ $modeST ? 'Tanpa surat tugas' : 'Tanpa surat disposisi' }}</option>
                    @foreach ($suratPilihan as $s)
                        @if ($modeST)
                            @php
                                $dp = $s->disposisiSurat;
                                $tag = $dp?->iku_id ? (string) $dp->iku_id : ($dp?->non_iku ? 'non' : '');
                                $ikuLabel = $dp?->iku_id ? 'IKU ' . optional($ikuMap->get($dp->iku_id))->nomor : ($dp?->non_iku ? 'Non-IKU' : '');
                            @endphp
                            <option value="{{ $s->id }}" data-disposisi="{{ $s->disposisi_surat_id }}" data-iku="{{ $tag }}" data-iku-label="{{ $ikuLabel }}"
                                data-tgl="{{ $s->tanggal_mulai?->format('Y-m-d') }}"
                                data-tgl-selesai="{{ ($s->tanggal_selesai ?? $s->tanggal_mulai)?->format('Y-m-d') }}"
                                data-tgl-label="{{ $s->rentang_label }}"
                                data-nomor="{{ $s->nomor }}" data-perihal="{{ $s->kegiatan }}"
                                data-peserta="{{ $s->peserta->pluck('pegawai_id')->filter()->values()->toJson() }}"
                                @selected($pilihSurat === (string) $s->id)>
                                {{ $s->tanggal_mulai?->translatedFormat('d M Y') }} · {{ $s->nomor }} ·
                                {{ \Illuminate\Support\Str::limit($s->kegiatan, 80) }}
                            </option>
                            @continue
                        @endif
                        @php
                            $tag = $s->iku_id ? (string) $s->iku_id : ($s->non_iku ? 'non' : '');
                            $ikuLabel = $s->iku_id
                                ? 'IKU ' . optional($ikuMap->get($s->iku_id))->nomor
                                : ($s->non_iku ? 'Non-IKU' : '');
                        @endphp
                        <option value="{{ $s->id }}" data-iku="{{ $tag }}" data-iku-label="{{ $ikuLabel }}"
                            data-tgl="{{ $s->tanggal_kegiatan?->format('Y-m-d') }}"
                            data-tgl-selesai="{{ ($s->tanggal_selesai ?? $s->tanggal_kegiatan)?->format('Y-m-d') }}"
                            data-tgl-label="{{ $s->rentang_label }}"
                            data-nomor="{{ $s->nomor_surat }}" data-perihal="{{ $s->perihal }}"
                            @selected($pilihSurat === (string) $s->id)>
                            {{ $s->tanggal_kegiatan?->translatedFormat('d M Y') }} ·
                            {{ \Illuminate\Support\Str::limit($s->perihal, 90) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Kartu pratinjau surat terpilih (perihal lengkap, tanggal, nomor, badge IKU) --}}
            <div id="iku-surat-preview" class="mt-2 hidden gap-3 rounded-lg border border-blue-100 bg-white p-3">
                <div
                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p data-pv-perihal class="text-sm font-semibold leading-snug text-slate-800"></p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                        <span data-pv-tgl></span>
                        <span data-pv-nomor></span>
                        <span data-pv-iku
                            class="hidden rounded-full bg-blue-50 px-2 py-0.5 font-semibold text-blue-600"></span>
                    </div>
                </div>
            </div>

            @error($modeST ? 'surat_tugas_id' : 'surat_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
            @if ($modeST)
                @error('surat_id')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            @endif
        </div>

        {{-- IKU --}}
        @if ($ikuDaftar->isNotEmpty())
            <div>
                <label for="iku-pilih" class="{{ $lbl }}">IKU <span class="text-red-400">*</span></label>
                <div class="relative">
                    <select id="iku-pilih" name="iku" data-placeholder="Cari IKU..." @required(!$ikuKunci)
                        @disabled($ikuKunci)
                        class="js-searchable {{ $kelas }} {{ $errors->has('iku') ? $salah : $normal }}">
                        <option value="">Pilih IKU…</option>
                        @foreach ($ikuDaftar as $sk)
                            <optgroup
                                label="{{ $banyakTahun ? $sk->tahun . ' · ' : '' }}{{ $sk->kode }} · {{ \Illuminate\Support\Str::limit($sk->nama, 80) }}">
                                @foreach ($sk->iku as $i)
                                    <option value="{{ $i->id }}" @selected($pilihIku === (string) $i->id)>
                                        IKU {{ $i->nomor }} ·
                                        {{ \Illuminate\Support\Str::limit($i->nama, 90) }}{{ $i->aktif ? '' : ' (nonaktif)' }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                        <option value="non" @selected($pilihIku === 'non')>Non-IKU (di luar IKU)</option>
                    </select>
                </div>
                @error('iku')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Alasan: muncul bila tanpa surat (agenda) atau IKU berbeda dari surat --}}
            <p data-iku-dikunci hidden class="-mt-1 text-xs text-slate-500">IKU mengikuti surat disposisi dan tidak bisa diubah. Pilih "Tanpa surat disposisi" kalau mau mengganti IKU.</p>

            <div data-alasan hidden>
                <label for="iku-alasan" class="{{ $lbl }}"><span data-alasan-label>Alasan</span> <span
                        class="text-red-400">*</span></label>
                <input id="iku-alasan" type="text" name="iku_alasan" maxlength="255" value="{{ $isiAlasan }}"
                    @disabled($ikuKunci) placeholder="Singkat saja, mis. undangan lewat WhatsApp"
                    class="{{ $kelas }} {{ $errors->has('iku_alasan') ? $salah : $normal }}">
                @error('iku_alasan')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <script>
        (function () {
            var root = document.getElementById('iku-blok');
            if (!root) return;
            var surat = document.getElementById('iku-surat');
            var suratHidden = document.getElementById('iku-surat-disposisi'); // hanya mode surat tugas
            var iku = root.querySelector('[name="iku"]');
            var wrap = root.querySelector('[data-alasan]');
            var label = root.querySelector('[data-alasan-label]');
            var alasan = wrap ? wrap.querySelector('input') : null;
            var pv = document.getElementById('iku-surat-preview');
            var tanpaWajib = root.dataset.tanpaSuratWajib === '1';
            var kunci = root.dataset.kunci === '1';
            var prefill = (root.dataset.prefill || '').split(',').filter(Boolean);
            var diisiOtomatis = {}; // nama field -> nilai terakhir hasil autofill

            function opsi() { return surat && surat.selectedOptions[0]; }

            function perluAlasan() {
                if (!iku) return false;
                var o = opsi();
                if (!o || !o.value) return tanpaWajib;
                var tag = o.dataset.iku || '';
                return tag !== '' && iku.value !== '' && iku.value !== tag;
            }

            // IKU mengikuti surat disposisi (kalau surat itu sudah ber-tag): select dikunci, nilainya dikirim lewat input hidden
            var catatKunci = root.querySelector('[data-iku-dikunci]');
            var cermin = null;
            function kunciDariSurat() {
                if (!iku || kunci) return;
                var o = opsi();
                var tag = (o && o.value) ? (o.dataset.iku || '') : '';
                if (tag !== '') {
                    if (iku.value !== tag) {
                        iku.value = tag;
                        iku.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    iku.disabled = true;
                    if (!cermin) {
                        cermin = document.createElement('input');
                        cermin.type = 'hidden';
                        cermin.name = 'iku';
                        iku.parentNode.appendChild(cermin);
                    }
                    cermin.value = tag;
                } else {
                    iku.disabled = false;
                    if (cermin) { cermin.remove(); cermin = null; }
                }
                if (catatKunci) catatKunci.hidden = tag === '';
            }

            function segarkan() {
                kunciDariSurat();
                if (!wrap || kunci) return;
                var perlu = perluAlasan();
                var o = opsi();
                wrap.hidden = !perlu;
                alasan.required = perlu;
                if (label) label.textContent = (o && o.value) ? 'Alasan IKU berbeda dari surat' : 'Alasan tanpa surat disposisi';
            }

            function pratinjau() {
                if (!pv) return;
                var o = opsi();
                if (!o || !o.value) {
                    pv.classList.add('hidden');
                    pv.classList.remove('flex');
                    return;
                }
                pv.querySelector('[data-pv-perihal]').textContent = o.dataset.perihal || '';
                pv.querySelector('[data-pv-tgl]').textContent = o.dataset.tglLabel || '';
                pv.querySelector('[data-pv-nomor]').textContent = o.dataset.nomor ? 'No. ' + o.dataset.nomor : '';
                var b = pv.querySelector('[data-pv-iku]');
                b.textContent = o.dataset.ikuLabel || '';
                b.classList.toggle('hidden', !o.dataset.ikuLabel);
                pv.classList.remove('hidden');
                pv.classList.add('flex');
            }

            function isi(nama, nilai) {
                var el = document.querySelector('[name="' + nama + '"]');
                if (!el || !nilai) return;

                // Timpa hanya kalau kosong, atau isinya masih hasil autofill sebelumnya
                // (artinya belum diedit manual oleh user).
                var boleh = !el.value || el.value === diisiOtomatis[nama];
                if (!boleh) return;

                el.value = nilai;
                diisiOtomatis[nama] = nilai;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }

            // Peserta agenda ikut dari peserta surat tugas (centang kotak pegawai yang sama).
            // Mode buat: pilihan diganti sesuai surat tugas. Mode ubah: hanya menambah, supaya
            // peserta yang sudah punya rincian biaya tidak terlepas tanpa sengaja.
            function isiPeserta(o) {
                var ids;
                try { ids = JSON.parse(o.dataset.peserta || '[]').map(String); } catch (e) { return; }
                if (!ids.length) return;
                var modeBuat = root.dataset.autoIsi === '1';
                document.querySelectorAll('.peserta-checkbox').forEach(function (cb) {
                    var harus = ids.indexOf(String(cb.value)) !== -1;
                    var ubah = false;
                    if (harus && !cb.checked) { cb.checked = true; ubah = true; }
                    else if (!harus && cb.checked && modeBuat && cb.dataset.hasBiaya !== '1') { cb.checked = false; ubah = true; }
                    if (ubah) cb.dispatchEvent(new Event('change', { bubbles: true }));
                });
            }

            function dariSurat() {
                var o = opsi();
                if (suratHidden && !kunci) suratHidden.value = (o && o.value) ? (o.dataset.disposisi || '') : '';
                if (o && o.value) {
                    if (iku && !kunci && o.dataset.iku && iku.value !== o.dataset.iku) {
                        iku.value = o.dataset.iku;
                        // dispatch change supaya kotak searchable IKU ikut menampilkan pilihan baru
                        iku.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    var peta = { nomor_st: o.dataset.nomor, uraian_kegiatan: o.dataset.perihal, tanggal_mulai: o.dataset.tgl, tanggal_selesai: o.dataset.tglSelesai || o.dataset.tgl };
                    prefill.forEach(function (n) { isi(n, peta[n]); });
                    if (prefill.indexOf('peserta') !== -1) isiPeserta(o);
                }
                pratinjau();
                segarkan();
            }

            if (surat) surat.addEventListener('change', dariSurat);
            if (iku) iku.addEventListener('change', segarkan);

            document.addEventListener('DOMContentLoaded', function () {
                if (root.dataset.autoIsi === '1' && surat && surat.value) {
                    dariSurat();
                } else {
                    segarkan();
                    pratinjau();
                }
            });
        })();
    </script>
@endif