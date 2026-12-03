{{--
Stepper 3 tahap pembuatan agenda.
Simpan di: resources/views/agendas/partials/stepper.blade.php

Pakai:
Tahap 1 (create): @include('agendas.partials.stepper', ['step' => 1])
Tahap 1 (edit) : @include('agendas.partials.stepper', ['step' => 1, 'agenda' => $agenda])
Tahap 2 : @include('agendas.partials.stepper', ['step' => 2, 'agenda' => $agenda])
Tahap 3 : @include('agendas.partials.stepper', ['step' => 3, 'agenda' => $agenda])

Tahap yang sudah lewat otomatis hijau + bisa diklik (kalau $agenda ada).
--}}
@php
    $step = $step ?? 1;
    $agenda = $agenda ?? null;

    $steps = [
        1 => ['label' => 'Detail Agenda & Peserta', 'hint' => 'Tujuan, tanggal, peserta', 'route' => 'agendas.edit'],
        2 => ['label' => 'Rincian Biaya', 'hint' => 'Biaya tiap peserta', 'route' => 'agendas.peserta'],
        3 => ['label' => 'Anggaran & Memo', 'hint' => 'MAK dan nomor memo', 'route' => 'agendas.anggaran'],
    ];
    $total = count($steps);
@endphp

<nav aria-label="Langkah pengisian"
    class="bg-white rounded-2xl border border-slate-200 shadow-sm px-4 sm:px-6 py-4 sm:py-5 mb-6">

    {{-- HP: posisi sekarang + bar segmen --}}
    <div class="sm:hidden">
        <div class="flex items-baseline justify-between gap-3">
            <p class="text-sm font-semibold text-slate-900">{{ $steps[$step]['label'] }}</p>
            <p class="text-xs text-slate-500 tabular-nums shrink-0">{{ $step }} dari {{ $total }}</p>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">{{ $steps[$step]['hint'] }}</p>
        <div class="flex gap-1.5 mt-3" aria-hidden="true">
            @foreach ($steps as $n => $s)
                <span
                    class="h-1.5 flex-1 rounded-full {{ $n < $step ? 'bg-emerald-500' : ($n === $step ? 'bg-blue-600' : 'bg-slate-200') }}"></span>
            @endforeach
        </div>
    </div>

    {{-- Desktop: stepper horizontal --}}
    <ol class="hidden sm:flex items-center">
        @foreach ($steps as $n => $s)
            @php
                $done = $n < $step;
                $current = $n === $step;
                $href = $done && $agenda ? route($s['route'], $agenda) : null;

                if ($current) {
                    $dotClass = 'bg-blue-600 text-white ring-4 ring-blue-100';
                } elseif ($done) {
                    $dotClass = 'bg-emerald-500 text-white';
                } else {
                    $dotClass = 'bg-white text-slate-400 border border-slate-300';
                }

                $titleClass = $current ? 'text-slate-900 font-semibold' : ($done ? 'text-slate-700 font-medium' : 'text-slate-400 font-medium');
                $tag = $href ? 'a' : 'div';
            @endphp

            <li class="flex items-center {{ $loop->last ? '' : 'flex-1' }}" @if ($current) aria-current="step" @endif>

                <{{ $tag }} @if ($href) href="{{ $href }}" title="Kembali ke {{ $s['label'] }}" @endif
                    class="group flex items-center gap-3 shrink-0 rounded-lg focus:outline-none focus-visible:ring-2
                    focus-visible:ring-blue-600 focus-visible:ring-offset-2">

                    <span
                        class="h-9 w-9 rounded-full text-sm font-semibold flex items-center justify-center shrink-0 transition {{ $dotClass }} {{ $href ? 'group-hover:bg-emerald-600' : '' }}">
                        @if ($done)
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="3" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        @else
                            {{ $n }}
                        @endif
                    </span>

                    <span class="leading-tight">
                        <span
                            class="block text-sm {{ $titleClass }} {{ $href ? 'group-hover:text-blue-600 transition' : '' }}">
                            {{ $s['label'] }}
                        </span>
                        <span class="hidden lg:block text-xs text-slate-500 mt-0.5">{{ $s['hint'] }}</span>
                    </span>
                </{{ $tag }}>

                @unless ($loop->last)
                    <span class="flex-1 h-px mx-4 min-w-[1.5rem] {{ $done ? 'bg-emerald-400' : 'bg-slate-200' }}"
                        aria-hidden="true"></span>
                @endunless
            </li>
        @endforeach
    </ol>
</nav>