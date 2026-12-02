@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $per = $data['per'];
    $ringkasanBaris = fn(string $kunci) => $per[$kunci] ?? ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()];
    $belum = $ringkasanBaris('belum');
    $totalGabung = $data['total_realisasi'] + $data['total_proses'];
    $pctTotal = $totalGabung > 0 ? (int) round($data['total_realisasi'] / $totalGabung * 100) : 0;
@endphp

<div class="space-y-5">
    {{-- Kartu ringkasan --}}
    <div class="grid grid-cols-1 gap-4 {{ $batasiUnit ? 'md:grid-cols-2' : 'md:grid-cols-3' }}">
        <div
            class="relative overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-100 text-emerald-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">Realisasi (SP2D)</p>
                    <p class="text-2xl font-bold tabular-nums text-emerald-700">{{ $rp($data['total_realisasi']) }}</p>
                </div>
            </div>
            @if ($totalGabung > 0)
                <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-emerald-100">
                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pctTotal }}%"></div>
                </div>
                <p class="mt-1.5 text-xs text-slate-500">{{ $pctTotal }}% dari total anggaran berjalan</p>
            @endif
        </div>

        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">Dalam proses (outstanding + SAKTI)</p>
                    <p class="text-2xl font-bold tabular-nums text-amber-700">{{ $rp($data['total_proses']) }}</p>
                </div>
            </div>
        </div>

        @unless ($batasiUnit)
            <div
                class="rounded-2xl border p-5 {{ $belum['jumlah'] ? 'border-red-100 bg-gradient-to-br from-red-50 to-white' : 'border-slate-200 bg-gradient-to-br from-slate-50 to-white' }}">
                <div class="flex items-center gap-3">
                    <span
                        class="grid h-11 w-11 place-items-center rounded-xl {{ $belum['jumlah'] ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-600' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3zM6 6h.008v.008H6V6z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Memo belum bertag IKU</p>
                        <p
                            class="text-2xl font-bold tabular-nums {{ $belum['jumlah'] ? 'text-red-600' : 'text-slate-900' }}">
                            {{ $belum['jumlah'] }} memo</p>
                    </div>
                </div>
            </div>
        @endunless
    </div>

    @if ($sakti)
        <div
            class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-slate-700">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <p>
                Realisasi SAKTI per {{ $sakti['per_tanggal']->translatedFormat('d M Y') }}:
                <b>{{ $rp($sakti['realisasi']) }}</b>. Yang terlacak ke kegiatan di aplikasi ini (SP2D):
                <b>{{ $rp($data['total_realisasi']) }}</b>
                @if ($sakti['realisasi'] > 0)
                    ({{ round($data['total_realisasi'] / $sakti['realisasi'] * 100) }}%)
                @endif
                . Selisihnya wajar: SAKTI mencatat semua belanja, termasuk yang tidak lewat aplikasi ini.
            </p>
        </div>
    @endif

    @if ($sasaran->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-600">
            {{ $batasiUnit ? 'Belum ada IKU untuk unit Anda' : 'Belum ada master IKU' }} pada tahun {{ $tahun }}.
        </div>
    @endif

    {{-- Per sasaran kegiatan --}}
    @foreach ($sasaran as $s)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <header class="flex items-start gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4">
                <span
                    class="mt-0.5 inline-flex shrink-0 items-center rounded-lg bg-blue-600 px-2.5 py-1 text-xs font-bold tracking-wide text-white">{{ $s->kode }}</span>
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-semibold leading-snug text-slate-900">{{ $s->nama }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $s->iku->count() }} indikator kinerja</p>
                </div>
            </header>
            <div class="divide-y divide-slate-100">
                @foreach ($s->iku as $i)
                    @include('kinerja._baris-iku', [
                        'nomor' => $i->nomor,
                        'judul' => $i->nama,
                        'target' => $i->target ?: null,
                        'r' => $ringkasanBaris((string) $i->id),
                    ])
                @endforeach
            </div>
        </section>
    @endforeach

    @unless ($batasiUnit)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <header class="border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Di luar IKU</h3>
            </header>
            <div class="divide-y divide-slate-100">
                @include('kinerja._baris-iku', ['judul' => 'Non-IKU', 'sub' => 'Kegiatan di luar IKU', 'r' => $ringkasanBaris('non')])
                @include('kinerja._baris-iku', ['judul' => 'Belum bertag', 'sub' => 'Perlu dilengkapi', 'r' => $belum, 'peringatan' => true])
            </div>
        </section>
    @endunless

    <p class="px-1 text-xs leading-relaxed text-slate-500">
        Realisasi = memo berstatus SP2D. Dalam proses = outstanding dan SAKTI (di SAKTI status bisa kembali ke
        outstanding).
        Memo batal tidak dihitung. Tahun agenda mengikuti tanggal mulai, tahun memo mandiri mengikuti tanggal memo.
    </p>
</div>