
<x-app-layout title="Platform settings" :crumbs="['Settings']">

    <x-ui.page-header
        eyebrow="M4-4"
        title="Platform settings"
        subtitle="Defaults used by every company unless a company overrides an allowed setting."
    >
        <x-ui.button
            :href="route('admin.exports.index')"
            variant="secondary"
            icon="download"
        >
            Exports
        </x-ui.button>
    </x-ui.page-header>

    {{-- Platform settings form --}}
    <form
        method="POST"
        action="{{ route('admin.settings.update') }}"
        class="space-y-3"
    >
        @csrf
        @method('PUT')

        @foreach ($rows as $r)
            <x-ui.card>
                <label class="flex flex-wrap items-center justify-between gap-3">

                    <span>
                        <b>{{ $r['label'] }}</b>

                        <span class="block text-xs text-muted">
                            {{ $r['unit'] }}
                        </span>
                    </span>

                    <input
                        type="number"
                        name="{{ $r['key'] }}"
                        value="{{ old($r['key'], $r['value']) }}"
                        min="0"
                        step="{{ str_contains($r['key'], 'fee') ? '0.01' : '1' }}"
                        required
                        class="w-36 rounded-xl border border-line bg-surface p-2 text-right font-bold"
                    >

                </label>
            </x-ui.card>
        @endforeach

        {{-- Validation errors --}}
        @if ($errors->any())
            <div class="text-sm text-red-600">
                {{ $errors->first() }}
            </div>
        @endif

        <button
            type="submit"
            class="rounded-xl bg-brand px-5 py-3 font-semibold text-white"
        >
            Save platform settings
        </button>

    </form>

</x-app-layout>
