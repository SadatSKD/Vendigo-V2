{{-- M4-4 Settings · Member 4 · Sadman. Read-only view built by the skeleton; turn it into an edit form (use SettingsService::set). --}}
<x-app-layout title="Settings" :crumbs="['Settings']">
    <x-ui.page-header eyebrow="M4-4" title="Settings" subtitle="Platform-wide values. A company can override some of them.">
        <x-ui.button :href="route('admin.exports.index')" variant="secondary" icon="download">Exports</x-ui.button>
    </x-ui.page-header>

    <x-ui.table>
        <x-slot:head><tr><th>Setting</th><th class="text-right">Value</th><th>Default</th><th>Company overrides</th></tr></x-slot:head>
        @foreach ($rows as $r)
            <tr>
                <td data-label="Setting"><b>{{ $r['label'] }}</b><p class="max-w-sm text-xs text-subtle">{{ $r['help'] }}</p></td>
                <td data-label="Value" class="text-right"><b class="text-lg">{{ number_format($r['value']) }}</b> <span class="text-xs text-muted">{{ $r['unit'] }}</span></td>
                <td data-label="Default" class="text-sm text-muted">{{ number_format($r['default']) }}</td>
                <td data-label="Company overrides" class="text-sm">
                    @forelse ($r['overrides'] as $o)
                        <span class="mr-2 inline-flex items-center gap-1 rounded-lg border border-line px-2 py-1">{{ $o->distributor?->brand ?: $o->distributor?->company_name }}: <b>{{ $o->value }}</b></span>
                    @empty
                        <span class="text-subtle">None</span>
                    @endforelse
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</x-app-layout>
