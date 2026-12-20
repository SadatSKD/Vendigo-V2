{{--
    GET filter form that sits above every list.
    <x-ui.filter-bar>
        <x-ui.input name="q" :value="request('q')" placeholder="Search..." icon="search" />
        <x-ui.select name="status" :options="..." :selected="request('status')" placeholder="Any status" />
    </x-ui.filter-bar>
--}}
@props(['reset' => null])
<form method="GET" action="{{ url()->current() }}" {{ $attributes->class('mb-4 flex flex-col gap-3 rounded-2xl border border-line bg-surface p-3 sm:flex-row sm:items-center') }}>
    <div class="grid flex-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 [&>*]:min-w-0">{{ $slot }}</div>
    <div class="flex shrink-0 gap-2">
        <x-ui.button type="submit" icon="filter" class="flex-1 sm:flex-none">Apply</x-ui.button>
        @if (request()->query())
            <x-ui.button :href="$reset ?? url()->current()" variant="ghost" class="flex-1 sm:flex-none">Reset</x-ui.button>
        @endif
    </div>
</form>
