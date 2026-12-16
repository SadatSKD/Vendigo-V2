{{-- M1-3 Report a fault (signed-in users, any role) · Member 1 · Eeshan. --}}
<x-app-layout title="Report a fault" :crumbs="['Faults' => $back, 'Report a fault']">
    <x-ui.page-header eyebrow="M1-3" title="Report a fault" subtitle="Minor problems go to the company that runs the machine; hardware problems go to Vendigo." />

    @if ($machines->isEmpty())
        <x-ui.empty-state icon="machine" title="No machines to report on" message="You can report a problem on machines you can see. Every machine also has a QR code that opens a report page." />
    @else
        <form method="POST" action="{{ route('faults.store') }}" class="max-w-2xl space-y-5 rounded-2xl border border-line bg-surface p-5 sm:p-6" novalidate>
            @csrf
            <x-ui.field label="Machine" name="machine" required>
                <x-ui.select name="machine" :selected="old('machine', $selected)" placeholder="Choose the machine" required
                    :options="$machines->mapWithKeys(fn ($m) => [$m->code => $m->code.' · '.$m->name])->all()" />
            </x-ui.field>
            @include('modules.faults.partials.report-fields')
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-ui.button :href="$back" variant="ghost">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="alert">Report fault</x-ui.button>
            </div>
        </form>
    @endif
</x-app-layout>
