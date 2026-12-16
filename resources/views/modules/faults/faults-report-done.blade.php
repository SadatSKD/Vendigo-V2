{{-- M1-3 Thank-you page after a report · Member 1 · Eeshan. --}}
<x-public-layout title="Thank you">
    <div class="mx-auto max-w-md py-10 text-center">
        <span class="mx-auto grid size-16 place-items-center rounded-full bg-ok/15 text-ok"><x-ui.icon name="check" :size="8" /></span>
        <h1 class="vnd-heading mt-5 text-2xl">Thanks, we got it</h1>
        <p class="mt-2 text-muted">Your report about <b class="text-fg">{{ $machine->name }}</b> ({{ $machine->code }}) has been sent to the people who look after it.</p>
        @if ($ref)
            <p class="mt-4 inline-block rounded-xl border border-line bg-surface px-4 py-2 font-mono text-sm">Reference #{{ $ref }}</p>
        @endif
        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            @auth
                <x-ui.button :href="\App\Modules\Faults\Http\Controllers\FaultController::indexRoute(auth()->user())">See my reports</x-ui.button>
            @endauth
            <x-ui.button :href="route('home')" variant="secondary">Find another machine</x-ui.button>
        </div>
    </div>
</x-public-layout>
