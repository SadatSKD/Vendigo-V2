{{-- M4-4 Settings (company) · Member 4 · Sadman. Read-only view built by the skeleton; turn it into an edit form (SettingsService::set). --}}
<x-app-layout title="Settings" :crumbs="['Settings']">
    <x-ui.page-header eyebrow="M4-4" title="Settings" subtitle="Values for your machines. Anything you do not change follows the Vendigo default.">
        <x-ui.button :href="route('company.exports.index')" variant="secondary" icon="download">Data export</x-ui.button>
    </x-ui.page-header>

    <x-ui.table>
        <x-slot:head><tr><th>Setting</th><th class="text-right">Your value</th><th>Vendigo default</th></tr></x-slot:head>
        @foreach ($rows as $r)
            <tr>
                <td data-label="Setting"><b>{{ $r['label'] }}</b><p class="max-w-sm text-xs text-subtle">{{ $r['help'] }}</p></td>
                <td data-label="Your value" class="text-right"><b class="text-lg">{{ number_format($r['value']) }}</b> <span class="text-xs text-muted">{{ $r['unit'] }}</span>@if ($r['value'] != $r['default'])<p class="text-xs text-brand">customised</p>@endif</td>
                <td data-label="Vendigo default" class="text-sm text-muted">{{ number_format($r['default']) }}</td>
            </tr>
        @endforeach
    </x-ui.table>
</x-app-layout>
