<x-app-layout title="Buat Surat Tugas">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Buat Surat Tugas</h2>
    </x-slot>

    <div class="min-h-full">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            @include('surat-tugas._form')
        </div>
    </div>
</x-app-layout>
