{{-- M1-1 Add machine · Member 1 · Eeshan. Location picked on Google Maps (<x-map.location-picker>). --}}
<x-app-layout title="Add machine" :crumbs="['Machines' => route('admin.machines.index'), 'Add machine']">
    <x-ui.page-header eyebrow="M1-1" title="Add machine" subtitle="New machines join the Vendigo pool as Available. Allocate one to a company from its page." />

    <form method="POST" action="{{ route('admin.machines.store') }}" novalidate>
        @csrf
        @include('modules.machines.partials.form')
    </form>
</x-app-layout>
