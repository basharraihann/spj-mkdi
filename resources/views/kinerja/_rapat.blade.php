@php
    $btnSm = 'inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50';
@endphp

<div class="space-y-4">
    @if (session('galat'))
        <div class="rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('galat') }}
        </div>
    @endif

    @if (session('status'))
        <div class="rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 px-1">
        <p class="text-sm text-slate-500">{{ $ringkasan->count() }} ringkasan pada tahun {{ $tahun }}.</p>
        <a href="{{ route('kinerja.index', ['tampil' => 'kegiatan', 'tahun' => $tahun]) }}" class="{{ $btnSm }}">Pilih
            kegiatan untuk diringkas</a>
    </div>

    @forelse ($ringkasan as $r)
        @php
            $sumber = collect($r->surat_ids)->map(fn($id) => $suratMap->get($id))->filter();
            $ikuUnik = $sumber->pluck('iku')->filter()->unique('id');
        @endphp
        <article x-data="{ sumber: false }" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <header
                class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4">
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-semibold leading-snug text-slate-900">{{ $r->judul }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $r->created_at->translatedFormat('d M Y H:i') }}
                        @if ($r->pembuat) · {{ $r->pembuat->name }} @endif
                        · {{ $sumber->count() }} kegiatan
                    </p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($ikuUnik as $i)
                            <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700">
                                IKU {{ $i->nomor }} · {{ $i->sasaran->kode ?? '–' }}
                            </span>
                        @endforeach
                        @if ($sumber->contains(fn($s) => !$s->iku))
                            <span
                                class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Non-IKU
                                / belum bertag</span>
                        @endif
                    </div>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('kinerja.ringkas.ai', $r) }}"
                        onsubmit="var b=this.querySelector('button'); if(b.disabled){return false;} b.disabled=true; b.textContent='Meringkas…';">
                        @csrf
                        <button type="submit" class="{{ $btnSm }}">{{ $r->isi ? 'Ringkas ulang dengan AI' : 'Ringkas dengan AI' }}</button>
                    </form>
                    <form method="POST" action="{{ route('kinerja.ringkas.hapus', $r) }}"
                        onsubmit="return confirm('Hapus ringkasan ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="{{ $btnSm }} text-red-600 hover:bg-red-50">Hapus</button>
                    </form>
                </div>
            </header>

            <div class="space-y-3 px-5 py-4">
                {{-- Hasil ringkasan --}}
                <div id="ringkasan-ai-{{ $r->id }}"
                    class="rounded-xl border border-blue-100 bg-blue-50/50 px-4 py-3 text-sm leading-relaxed text-slate-700 whitespace-pre-line">
                    @if ($r->isi){{ $r->isi }}@else<span class="text-slate-400">Belum diringkas. Klik "Ringkas dengan AI"
                    untuk membuat ringkasan dari laporan kegiatan di bawah.</span>@endif
                </div>

                <button type="button" @click="sumber = !sumber" class="text-xs font-medium text-blue-700 hover:underline"
                    x-text="sumber ? 'Sembunyikan kegiatan sumber' : 'Lihat {{ $sumber->count() }} kegiatan sumber'"></button>

                <div x-show="sumber" x-cloak class="space-y-2">
                    @foreach ($sumber as $s)
                        @php $tgl = \Illuminate\Support\Carbon::parse($s->tanggal_kegiatan ?? $s->tanggal_terima); @endphp
                        <div class="rounded-lg border border-slate-100 bg-slate-50 px-4 py-3">
                            <p class="text-xs text-slate-500">
                                {{ $tgl->translatedFormat('d M Y') }}
                                @if ($s->iku) · IKU {{ $s->iku->nomor }} @endif
                            </p>
                            <p class="text-sm font-semibold text-slate-900">{{ $s->perihal }}</p>
                            @forelse ($s->disposisi->where('ikut', 0)->whereNotNull('selesai_at') as $d)
                                <p class="mt-1.5 text-sm text-slate-600">
                                    <span class="font-medium text-slate-700">{{ $d->kepada->name ?? '–' }}:</span>
                                    <span class="whitespace-pre-line">{{ $d->laporan ?: '(selesai tanpa laporan teks)' }}</span>
                                </p>
                            @empty
                                <p class="mt-1 text-xs text-slate-400">Belum ada disposisi yang diselesaikan.</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>
        </article>
    @empty
        <div
            class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center text-sm text-slate-600">
            Belum ada ringkasan pada tahun {{ $tahun }}.<br>
            Buka tab <b>Kegiatan dan IKU</b>, centang beberapa kegiatan, lalu klik <b>Buat ringkasan</b>.
        </div>
    @endforelse
</div>