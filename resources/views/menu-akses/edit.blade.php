<x-app-layout title="Menu per Role">
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Menu per Role</h2>
    </x-slot>

    @php
        $semuaKunci = $menu->flatten(1)->pluck('kunci')->values()->all();
        $awal = $menu->flatten(1)->mapWithKeys(fn($m) => [$m['kunci'] => array_values(array_diff($m['aktif'], ['super_admin']))])->all();
        $bawaan = $menu->flatten(1)->mapWithKeys(fn($m) => [$m['kunci'] => array_values(array_diff($m['bawaanRoles'], ['super_admin']))])->all();
    @endphp

    <x-halaman-kartu judul="Menu per Role" keterangan="Centang menu yang muncul dan boleh dibuka oleh tiap role. Super admin selalu bisa semua."
        ikon="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75">
        <x-slot name="aksi">
            <form method="POST" action="{{ route('menu-akses.reset') }}" id="reset-menu-akses">
                @csrf @method('DELETE')
                <button type="button" onclick="if (confirm('Kembalikan semua menu ke aturan bawaan?')) document.getElementById('reset-menu-akses').submit()"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Kembalikan ke bawaan
                </button>
            </form>
        </x-slot>

        <form method="POST" action="{{ route('menu-akses.update') }}" class="space-y-4"
            x-data="{
                akses: @js((object) $awal),
                bawaan: @js((object) $bawaan),
                roles: @js(array_keys($roles)),
                cek(k, r) { return (this.akses[k] || []).includes(r); },
                ubah(k, r, on) { const a = this.akses[k] || []; this.akses[k] = on ? [...new Set([...a, r])] : a.filter((x) => x !== r); },
                beda(k, r) { return this.cek(k, r) !== (this.bawaan[k] || []).includes(r); },
                kolomPenuh(r) { return @js($semuaKunci).every((k) => this.cek(k, r)); },
                kolom(r, on) { @js($semuaKunci).forEach((k) => this.ubah(k, r, on)); },
            }">
            @csrf @method('PUT')

            <div class="flex items-start gap-2.5 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                <div class="space-y-1">
                    <p><b>Dicabut</b> (centang dilepas): role itu tidak melihat menunya dan tidak bisa membuka halamannya.</p>
                    <p><b>Ditambahkan</b>: role itu dapat hak setara role acuan menu (mis. Agenda = Staf / User). Halaman khusus Keuangan / Admin di menu yang sama tetap mengikuti aturan aslinya.</p>
                    <p class="text-blue-700">Kotak bergaris kuning = berbeda dari aturan bawaan.</p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="sticky left-0 z-10 bg-slate-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Menu</th>
                            @foreach ($roles as $r => $label)
                                <th class="px-3 py-3 text-center text-xs font-semibold text-slate-600">
                                    <span class="block whitespace-nowrap">{{ $label }}</span>
                                    <label class="mt-1 inline-flex cursor-pointer items-center gap-1 text-[10px] font-normal text-slate-400">
                                        <input type="checkbox" :checked="kolomPenuh('{{ $r }}')" @change="kolom('{{ $r }}', $event.target.checked)"
                                            class="h-3 w-3 rounded border-slate-300 text-blue-600 focus:ring-blue-500">semua
                                    </label>
                                </th>
                            @endforeach
                            <th class="px-3 py-3 text-center text-xs font-semibold text-slate-600">Super Admin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($menu as $kelompok => $items)
                            <tr class="bg-slate-50/60">
                                <td colspan="{{ count($roles) + 2 }}" class="sticky left-0 px-4 py-2 text-[10.5px] font-bold uppercase tracking-[0.14em] text-slate-500">{{ $kelompok }}</td>
                            </tr>
                            @foreach ($items as $m)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5">
                                        <p class="font-medium text-slate-900">{{ $m['label'] }}</p>
                                        <p class="text-[11px] text-slate-400">Acuan: {{ $roles[$m['acuan']] ?? $m['acuan'] }}@if ($m['diubah']) · <span class="font-medium text-amber-600">diubah</span>@endif</p>
                                    </td>
                                    @foreach ($roles as $r => $label)
                                        <td class="px-3 py-2.5 text-center">
                                            <label class="inline-grid h-8 w-8 cursor-pointer place-items-center rounded-lg ring-1 ring-inset transition"
                                                :class="beda('{{ $m['kunci'] }}', '{{ $r }}') ? 'bg-amber-50 ring-amber-300' : 'ring-transparent hover:bg-slate-100'"
                                                title="{{ $m['label'] }} untuk {{ $label }}">
                                                <input type="checkbox" name="akses[{{ $m['kunci'] }}][]" value="{{ $r }}"
                                                    :checked="cek('{{ $m['kunci'] }}', '{{ $r }}')"
                                                    @change="ubah('{{ $m['kunci'] }}', '{{ $r }}', $event.target.checked)"
                                                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                            </label>
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2.5 text-center">
                                        <input type="checkbox" checked disabled aria-label="Super admin selalu boleh"
                                            class="h-4 w-4 rounded border-slate-300 text-slate-400">
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sticky bottom-4 flex items-center justify-end gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-lg">
                <p class="mr-auto text-xs text-slate-500">Dashboard, Profil, dan menu ini selalu tampil untuk super admin. Perubahan berlaku saat halaman dimuat ulang.</p>
                <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">Simpan pengaturan</button>
            </div>
        </form>
    </x-halaman-kartu>
</x-app-layout>
