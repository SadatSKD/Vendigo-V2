{{-- M1-1 Edit machine · Member 1 · Eeshan. --}}
<x-app-layout :title="'Edit '.$machine->code" :crumbs="['Machines' => route('admin.machines.index'), $machine->code => route('admin.machines.show', $machine), 'Edit']">
    <x-ui.page-header eyebrow="M1-1 · {{ $machine->code }}" title="Edit machine" :subtitle="$machine->name" />

    <form method="POST" action="{{ route('admin.machines.update', $machine) }}" novalidate>
        @csrf
        @method('PUT')
        @include('modules.machines.partials.form')
    </form>
</x-app-layout>
