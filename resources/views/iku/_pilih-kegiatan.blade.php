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
    $banyakTahun = $ikuDaftar->pluck('tahun')->unique()->count() > 1;

    $adaOld = session()->hasOldInput();
    $pilihIku = (string) ($adaOld ? old('iku', '') : ($ikuNilai ?? ''));
    $pilihSurat = (string) ($adaOld ? old('surat_id', '') : ($suratNilai ?? ''));
    $isiAlasan = (string) ($adaOld ? old('iku_alasan', '') : ($alasanNilai ?? ''));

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
            <p class="text-sm font-semibold text-slate-800">Dasar kegiatan &amp; IKU</p>
            <p class="text-xs text-slate-500">
                Pilih surat disposisi kalau kegiatan ini berasal dari sana. IKU ikut terisi dari surat dan bisa diganti.
            </p>
        </div>

        @if ($ikuKunci)
            <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                IKU terkunci karena memo sudah SAKTI/SP2D. Hubungi admin untuk mengubahnya.
            </p>
        @endif

        {{-- Surat disposisi --}}
        <div>
            <label for="iku-surat" class="{{ $lbl }}">Surat disposisi <span class="font-normal text-slate-400">(opsional)</span></label>
            <select id="iku-surat" name="surat_id" @disabled($ikuKunci) class="{{ $kelas }} {{ $errors->has('surat_id') ? $salah : $normal }}">
                <option value="">Tanpa surat disposisi</option>
                @foreach ($suratPilihan as $s)
                    @php $tag = $s->iku_id ? (string) $s->iku_id : ($s->non_iku ? 'non' : ''); @endphp
                    <option value="{{ $s->id }}" data-iku="{{ $tag }}" data-tgl="{{ $s->tanggal_kegiatan?->format('Y-m-d') }}"
                        data-perihal="{{ $s->perihal }}" @selected($pilihSurat === (string) $s->id)>
                        {{ $s->tanggal_kegiatan?->translatedFormat('d M Y') }} · {{ \Illuminate\Support\Str::limit($s->perihal, 70) }}{{ $s->nomor_surat ? ' (' . $s->nomor_surat . ')' : '' }}
                    </option>
                @endforeach
            </select>
            @error('surat_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- IKU --}}
        @if ($ikuDaftar->isNotEmpty())
            <div>
                <label for="iku-pilih" class="{{ $lbl }}">IKU <span class="text-red-400">*</span></label>
                <select id="iku-pilih" name="iku" @required(!$ikuKunci) @disabled($ikuKunci)
                    class="{{ $kelas }} {{ $errors->has('iku') ? $salah : $normal }}">
                    <option value="">Pilih IKU…</option>
                    @foreach ($ikuDaftar as $sk)
                        <optgroup label="{{ $banyakTahun ? $sk->tahun . ' · ' : '' }}{{ $sk->kode }} · {{ \Illuminate\Support\Str::limit($sk->nama, 80) }}">
                            @foreach ($sk->iku as $i)
                                <option value="{{ $i->id }}" @selected($pilihIku === (string) $i->id)>
                                    IKU {{ $i->nomor }} · {{ \Illuminate\Support\Str::limit($i->nama, 90) }}{{ $i->aktif ? '' : ' (nonaktif)' }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                    <option value="non" @selected($pilihIku === 'non')>Non-IKU (di luar IKU)</option>
                </select>
                @error('iku')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Alasan: muncul bila tanpa surat (agenda) atau IKU berbeda dari surat --}}
            <div data-alasan hidden>
                <label for="iku-alasan" class="{{ $lbl }}"><span data-alasan-label>Alasan</span> <span class="text-red-400">*</span></label>
                <input id="iku-alasan" type="text" name="iku_alasan" maxlength="255" value="{{ $isiAlasan }}" @disabled($ikuKunci)
                    placeholder="Singkat saja, mis. undangan lewat WhatsApp"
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
            var surat = root.querySelector('[name="surat_id"]');
            var iku = root.querySelector('[name="iku"]');
            var wrap = root.querySelector('[data-alasan]');
            var label = root.querySelector('[data-alasan-label]');
            var alasan = wrap ? wrap.querySelector('input') : null;
            var tanpaWajib = root.dataset.tanpaSuratWajib === '1';
            var kunci = root.dataset.kunci === '1';
            var prefill = (root.dataset.prefill || '').split(',').filter(Boolean);

            function opsi() { return surat && surat.selectedOptions[0]; }

            function perluAlasan() {
                if (!iku) return false;
                var o = opsi();
                if (!o || !o.value) return tanpaWajib;
                var tag = o.dataset.iku || '';
                return tag !== '' && iku.value !== '' && iku.value !== tag;
            }

            function segarkan() {
                if (!wrap || kunci) return;
                var perlu = perluAlasan();
                var o = opsi();
                wrap.hidden = !perlu;
                alasan.required = perlu;
                if (label) label.textContent = (o && o.value) ? 'Alasan IKU berbeda dari surat' : 'Alasan tanpa surat disposisi';
            }

            function isi(nama, nilai) {
                var el = document.querySelector('[name="' + nama + '"]');
                if (!el || el.value || !nilai) return;
                el.value = nilai;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }

            function dariSurat() {
                var o = opsi();
                if (o && o.value) {
                    if (iku && o.dataset.iku) iku.value = o.dataset.iku;
                    var peta = { uraian_kegiatan: o.dataset.perihal, tanggal_mulai: o.dataset.tgl, tanggal_selesai: o.dataset.tgl };
                    prefill.forEach(function (n) { isi(n, peta[n]); });
                }
                segarkan();
            }

            if (surat) surat.addEventListener('change', dariSurat);
            if (iku) iku.addEventListener('change', segarkan);

            document.addEventListener('DOMContentLoaded', function () {
                if (root.dataset.autoIsi === '1' && surat && surat.value) dariSurat(); else segarkan();
            });
        })();
    </script>
@endif
