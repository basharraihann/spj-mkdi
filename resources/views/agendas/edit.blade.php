<x-app-layout title="Edit Agenda">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight break-words">Edit Agenda</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @include('agendas.partials.stepper', ['step' => 1, 'agenda' => $agenda])

            @include('agendas._form', ['agenda' => $agenda])
        </div>
    </div>
</x-app-layout>
