{{-- Bottom navigation: hanya tampil di HP/tablet kecil (< lg). Di desktop memakai sidebar. --}}
@php
    // Item bottom bar mengikuti role (aturannya sama dengan sidebar & middleware route),
    // jadi tidak ada tombol yang membuka halaman 403. Maksimal 4 item + tombol Menu.
    $bnRole = \App\Support\MenuAkses::roleAsli(auth()->user());
    $bnSemua = [
        ['route' => 'dashboard', 'active' => request()->routeIs('dashboard*'), 'label' => 'Beranda',
            'roles' => null,
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['route' => 'agendas.index', 'active' => request()->routeIs('agendas.*'), 'label' => 'Agenda',
            'roles' => ['user', 'admin', 'super_admin'],
            'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['route' => 'memo.index', 'active' => request()->routeIs('memo.*'), 'label' => 'Memo',
            'roles' => ['user', 'admin', 'super_admin'],
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ['route' => 'nominatif.index', 'active' => request()->routeIs('nominatif.*'), 'label' => 'Nominatif',
            'roles' => ['user', 'admin', 'super_admin'],
            'icon' => 'M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
        ['route' => 'monitoring.index', 'active' => request()->routeIs('monitoring.*'), 'label' => 'Monitoring',
            'roles' => ['tu_unit', 'tu_sekretariat'],
            'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['route' => 'disposisi.index', 'active' => request()->routeIs('disposisi.*'), 'label' => 'Disposisi',
            'roles' => ['tu_unit', 'tu_sekretariat', 'eselon2'],
            'icon' => 'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4'],
        ['route' => 'iku.laporan', 'active' => request()->routeIs('iku.laporan'), 'label' => 'Serapan IKU',
            'roles' => ['eselon2'],
            'icon' => 'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055zM20.488 9H15V3.512A9.025 9.025 0 0120.488 9z'],
        ['route' => 'unduh.index', 'active' => request()->routeIs('unduh.*'), 'label' => 'Unduh',
            'roles' => ['tu_unit', 'tu_sekretariat'],
            'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4'],
    ];
    $bn = collect($bnSemua)
        ->filter(fn($i) => \Illuminate\Support\Facades\Route::has($i['route'])
            // Menu yang sudah diatur super admin (Menu per Role) mengikuti pengaturan itu
            && (array_key_exists($i['route'], \App\Support\MenuAkses::override())
                ? \App\Support\MenuAkses::boleh($i['route'], $bnRole)
                : (empty($i['roles']) || in_array($bnRole, $i['roles'], true))))
        ->take(4)
        ->values();
@endphp

<nav class="spj-bottomnav" aria-label="Navigasi utama" style="grid-template-columns: repeat({{ $bn->count() + 1 }}, minmax(0, 1fr));">
    @foreach ($bn as $item)
        <a href="{{ route($item['route']) }}" class="spj-bn-item {{ $item['active'] ? 'is-active' : '' }}"
            @if ($item['active']) aria-current="page" @endif>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $item['active'] ? 2.25 : 1.75 }}"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
            </svg>
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach

    {{-- Menu: buka drawer sidebar (Anggaran, Pegawai, Nomor MAK, Profile, Log out, dst) --}}
    <button type="button" class="spj-bn-item" :class="sidebarOpen ? 'is-active' : ''" @click="sidebarOpen = true"
        aria-label="Buka menu lainnya">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
        </svg>
        <span>Menu</span>
    </button>
</nav>
