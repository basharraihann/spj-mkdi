{{-- Dashboard Admin / Super Admin. Data dikirim DashboardController@index. Ubah tampilan role ini cukup di file ini. --}}
<x-app-layout title="Dashboard">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Dashboard') }}</h2>
    </x-slot>

    @php $rp = fn($n) => number_format($n, 0, ',', '.'); @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            @include('dashboard.partials.sapaan')

            @include('dashboard.partials.ringkasan-admin')
            @include('dashboard.partials.stat-spj')
            @include('dashboard.partials.wawasan')
            @include('dashboard.partials.serapan')
            @include('dashboard.partials.tren-kalender')
        </div>
    </div>
</x-app-layout>
