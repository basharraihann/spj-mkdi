{{--
    Badge status (titik + teks), warnanya dari App\Support\Warna.
    <x-status-badge kelompok="status" kunci="sakti" />
    <x-status-badge kelompok="tahap" :kunci="$tahap">Verifikasi PPK</x-status-badge>
    Slot kosong = label bawaan dari Warna.
--}}
@props(['kelompok' => 'status', 'kunci' => null, 'dot' => true])

@php $w = \App\Support\Warna::data($kelompok, $kunci); @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border px-2 py-0.5 text-[11px] font-semibold ' . $w['badge']]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $w['dot'] }}" aria-hidden="true"></span>
    @endif
    {{ $slot->isEmpty() ? $w['label'] : $slot }}
</span>
