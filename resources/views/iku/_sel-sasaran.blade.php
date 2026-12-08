{{-- Dua sel sasaran (kode + nama) ber-rowspan di tabel Master IKU. Mode ubah: jadi isian + tombol. Dipanggil dari iku/_unit-tabel. --}}
<td rowspan="{{ $span }}" class="iku-doc-kode">
    <span x-show="!ubah">{{ $s->kode }}</span>
    <input x-show="ubah" x-cloak form="sk-{{ $s->id }}" name="kode" value="{{ $s->kode }}" required maxlength="20" aria-label="Kode sasaran" class="{{ $sel }} !w-20 !px-1.5">
</td>
<td rowspan="{{ $span }}" class="iku-doc-sasaran">
    <span x-show="!ubah">{{ $s->nama }}</span>
    <div x-show="ubah" x-cloak class="space-y-1.5">
        <textarea form="sk-{{ $s->id }}" name="nama" rows="3" required aria-label="Nama sasaran" class="{{ $sel }}">{{ $s->nama }}</textarea>
        <div class="flex flex-wrap items-center gap-1.5">
            <label class="{{ $cek }} mr-1"><input form="sk-{{ $s->id }}" type="checkbox" name="aktif" value="1" @checked($s->aktif) class="rounded border-slate-300 text-blue-600 focus:ring-blue-200"> Aktif</label>
            <button form="sk-{{ $s->id }}" class="{{ $btnSimpan }}">Simpan</button>
            <button type="button" @click="tambahIku = tambahIku === {{ $s->id }} ? null : {{ $s->id }}" class="{{ $btnHapus }} !text-slate-700">+ IKU</button>
            @if ($s->iku->isEmpty())
                <button type="button" class="{{ $btnHapus }}"
                    onclick="confirmDelete('hapus-sasaran-{{ $s->id }}', {{ \Illuminate\Support\Js::from('sasaran ' . $s->kode) }})">Hapus</button>
            @endif
        </div>
    </div>
</td>
