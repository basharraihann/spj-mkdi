@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $per = $data['per'];
    $ringkasanBaris = fn(string $kunci) => $per[$kunci] ?? ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()];
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 gap-3 {{ $batasiUnit ? 'sm:grid-cols-2' : 'sm:grid-cols-3' }}">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs text-slate-500">Realisasi (SP2D)</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ $rp($data['total_realisasi']) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs text-slate-500">Dalam proses (outstanding + SAKTI)</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ $rp($data['total_proses']) }}</p>
        </div>
        @unless ($batasiUnit)
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs text-slate-500">Memo belum bertag IKU</p>
                @php $belum = $ringkasanBaris('belum'); @endphp
                <p class="mt-1 text-xl font-bold {{ $belum['jumlah'] ? 'text-red-600' : 'text-slate-900' }}">
                    {{ $belum['jumlah'] }} memo</p>
            </div>
        @endunless
    </div>

    @if ($sakti)
        <div class="rounded-xl border border-blue-100 bg-blue-50/50 px-4 py-3 text-sm text-slate-700">
            Realisasi SAKTI per {{ $sakti['per_tanggal']->translatedFormat('d M Y') }}:
            <b>{{ $rp($sakti['realisasi']) }}</b>. Yang terlacak ke kegiatan di aplikasi ini (SP2D):
            <b>{{ $rp($data['total_realisasi']) }}</b>
            @if ($sakti['realisasi'] > 0)
                ({{ round($data['total_realisasi'] / $sakti['realisasi'] * 100) }}%)
            @endif
            . Selisihnya wajar: SAKTI mencatat semua belanja, termasuk yang tidak lewat aplikasi ini.
        </div>
    @endif

    @if ($sasaran->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-600">
            {{ $batasiUnit ? 'Belum ada IKU untuk unit Anda' : 'Belum ada master IKU' }} pada tahun {{ $tahun }}.
        </div>
    @endif

    @foreach ($sasaran as $s)
        <section class="rounded-2xl border border-slate-200 bg-white">
            <header class="border-b border-slate-100 px-5 py-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">{{ $s->kode }}</p>
                <h3 class="mt-0.5 text-sm font-semibold leading-snug text-slate-900">{{ $s->nama }}</h3>
            </header>
            <div class="divide-y divide-slate-100">
                @foreach ($s->iku as $i)
                    @php $r = $ringkasanBaris((string) $i->id); @endphp
                    @include('iku._laporan-baris', ['judul' => 'IKU ' . $i->nomor . ' · ' . $i->nama, 'sub' => 'Target ' . ($i->target ?: '–'), 'r' => $r])
                @endforeach
            </div>
        </section>
    @endforeach

    @unless ($batasiUnit)
        <section class="rounded-2xl border border-slate-200 bg-white">
            <div class="divide-y divide-slate-100">
                @include('iku._laporan-baris', ['judul' => 'Non-IKU', 'sub' => 'Kegiatan di luar IKU', 'r' => $ringkasanBaris('non')])
                @include('iku._laporan-baris', ['judul' => 'Belum bertag', 'sub' => 'Perlu dilengkapi', 'r' => $ringkasanBaris('belum'), 'peringatan' => true])
            </div>
        </section>
    @endunless

    <p class="text-xs text-slate-500">
        Realisasi = memo berstatus SP2D. Dalam proses = outstanding dan SAKTI (di SAKTI status bisa kembali ke
        outstanding).
        Memo batal tidak dihitung. Tahun agenda mengikuti tanggal mulai, tahun memo mandiri mengikuti tanggal memo.
    </p>
</div>