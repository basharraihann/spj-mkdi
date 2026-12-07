{{-- Dipakai bersama oleh setiap section (PNS, Non PNS, Belum Diisi) di index.blade.php --}}

@if ($list->isEmpty())
    <div class="border border-dashed border-gray-200 rounded-xl px-6 py-10 text-center text-sm text-gray-400">
        Belum ada pegawai di kategori ini.
    </div>
@else

    {{-- Desktop / tablet: table view --}}
    <div class="hidden sm:block border border-gray-100 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-400">
                        <th class="w-8"></th>
                        <th class="text-center px-2 py-3.5 font-semibold w-10">No</th>
                        <th class="text-left px-5 py-3.5 font-semibold">Nama</th>
                        <th class="text-left px-5 py-3.5 font-semibold">NIP</th>
                        <th class="text-left px-5 py-3.5 font-semibold">Pangkat / Gol.</th>
                        <th class="text-left px-5 py-3.5 font-semibold">Jabatan</th>
                        <th class="text-center px-5 py-3.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="sortable-body divide-y divide-gray-100">
                    @foreach ($list as $pegawai)
                        @php
                            $searchBlob = strtolower(collect([
                                $pegawai->nama,
                                $pegawai->nip,
                                $pegawai->jabatan,
                                $pegawai->pangkat,
                                $pegawai->golongan,
                                $pegawai->role_penandatangan,
                            ])->filter()->implode(' '));
                        @endphp
                        <tr data-id="{{ $pegawai->id }}" class="js-pegawai-row group hover:bg-gray-50/60 transition"
                            data-search="{{ $searchBlob }}" data-jabatan="{{ strtolower($pegawai->jabatan ?? '') }}"
                            data-status="{{ $pegawai->status_kepegawaian ?? '' }}">
                            <td
                                class="pl-3 py-4 text-gray-300 group-hover:text-gray-400 drag-handle cursor-grab active:cursor-grabbing transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                    <circle cx="9" cy="6" r="1.5" />
                                    <circle cx="9" cy="12" r="1.5" />
                                    <circle cx="9" cy="18" r="1.5" />
                                    <circle cx="15" cy="6" r="1.5" />
                                    <circle cx="15" cy="12" r="1.5" />
                                    <circle cx="15" cy="18" r="1.5" />
                                </svg>
                            </td>
                            <td class="row-number px-2 py-4 text-center text-gray-400 tabular-nums">
                                {{ $loop->iteration }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-gray-800">{{ $pegawai->nama }}</div>
                                @if ($pegawai->role_penandatangan)
                                    <div class="text-xs text-gray-400 mt-0.5">{{ $pegawai->role_penandatangan }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-gray-500 whitespace-nowrap font-mono text-xs">
                                {{ $pegawai->nip ?: '—' }}
                            </td>
                            <td class="px-5 py-4 text-gray-500 whitespace-nowrap">
                                {{ $pegawai->pangkat ?: '—' }}{{ $pegawai->golongan ? ' / ' . $pegawai->golongan : '' }}
                            </td>
                            <td class="px-5 py-4 text-gray-500 max-w-xs">
                                <span class="line-clamp-2">{{ $pegawai->jabatan }}</span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-tombol-aksi jenis="ubah" :href="route('pegawais.edit', $pegawai)" />
                                    <x-delete-button :action="route('pegawais.destroy', $pegawai)" :label="'pegawai ' . $pegawai->nama" :id="'pegawai-' . $pegawai->id" class="flex-1" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile: stacked card view --}}
    <div class="sm:hidden sortable-body space-y-3">
        @foreach ($list as $pegawai)
            @php
                $searchBlob = strtolower(collect([
                    $pegawai->nama,
                    $pegawai->nip,
                    $pegawai->jabatan,
                    $pegawai->pangkat,
                    $pegawai->golongan,
                    $pegawai->role_penandatangan,
                ])->filter()->implode(' '));
            @endphp
            <div data-id="{{ $pegawai->id }}" class="js-pegawai-row border border-gray-100 rounded-xl p-4 bg-white"
                data-search="{{ $searchBlob }}" data-jabatan="{{ strtolower($pegawai->jabatan ?? '') }}"
                data-status="{{ $pegawai->status_kepegawaian ?? '' }}">
                <div class="flex items-start gap-3">
                    <div class="drag-handle cursor-grab active:cursor-grabbing text-gray-300 pt-1 flex-shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                            <circle cx="9" cy="6" r="1.5" />
                            <circle cx="9" cy="12" r="1.5" />
                            <circle cx="9" cy="18" r="1.5" />
                            <circle cx="15" cy="6" r="1.5" />
                            <circle cx="15" cy="12" r="1.5" />
                            <circle cx="15" cy="18" r="1.5" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-gray-800 truncate">{{ $pegawai->nama }}</div>
                                <div class="text-xs text-gray-400 mt-0.5">{{ $pegawai->jabatan }}</div>
                                @if ($pegawai->role_penandatangan)
                                    <div class="text-xs text-gray-400 mt-0.5">{{ $pegawai->role_penandatangan }}</div>
                                @endif
                            </div>
                            <span class="row-number flex-shrink-0 text-xs text-gray-300 tabular-nums pt-0.5">
                                #{{ $loop->iteration }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 mt-3 text-xs">
                            <div>
                                <span class="text-gray-400">NIP</span>
                                <div class="text-gray-600 font-mono">{{ $pegawai->nip ?: '—' }}</div>
                            </div>
                            <div>
                                <span class="text-gray-400">Pangkat / Gol.</span>
                                <div class="text-gray-600">
                                    {{ $pegawai->pangkat ?: '—' }}{{ $pegawai->golongan ? ' / ' . $pegawai->golongan : '' }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 mt-3.5 pt-3 border-t border-gray-50">
                            <x-tombol-aksi jenis="ubah" :href="route('pegawais.edit', $pegawai)" class="flex-1" />
                            <x-delete-button :action="route('pegawais.destroy', $pegawai)" :label="'pegawai ' . $pegawai->nama"
                                :id="'pegawai-' . $pegawai->id" class="flex-1" />
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif