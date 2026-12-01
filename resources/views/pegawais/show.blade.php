<x-app-layout title="Detail Pegawai">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Pegawai</h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg p-5 sm:p-6">
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-3 text-sm">
                    @foreach ($pegawai->only(array_diff(array_keys($pegawai->getAttributes()), ['id','created_at','updated_at','password','remember_token'])) as $k => $v)
                        <dt class="text-gray-500">{{ \Illuminate\Support\Str::headline($k) }}</dt>
                        <dd class="sm:col-span-2 font-medium text-gray-900 break-words">{{ $v ?: '-' }}</dd>
                    @endforeach
                </dl>
                <div class="mt-5 flex gap-2">
                    <a href="{{ route('pegawais.index') }}" class="px-4 py-2 rounded-lg border text-sm">Kembali</a>
                    <a href="{{ route('pegawais.edit', $pegawai) }}" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm">Edit</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
