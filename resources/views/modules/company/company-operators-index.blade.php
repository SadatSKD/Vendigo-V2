{{-- M1-4 Operators · Member 1 · Eeshan. List built by the skeleton; add the invite form, resend and deactivate (App\Services\OperatorInvitation). --}}
<x-app-layout title="Operators" :crumbs="['Operators']">
    <x-ui.page-header eyebrow="M1-4" title="Operators" subtitle="The people who restock and repair your machines." />

    @if ($operators->isEmpty())
        <x-ui.empty-state icon="users" title="No operators yet" message="Invite an operator and they receive their sign-in ID by email." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Operator</th><th>Sign-in ID</th><th>Contact</th><th>Machines</th><th>Status</th></tr></x-slot:head>
            @foreach ($operators as $o)
                <tr>
                    <td data-label="Operator"><b>{{ $o->name }}</b></td>
                    <td data-label="Sign-in ID"><code class="rounded bg-surface-2 px-2 py-1 text-xs text-brand">{{ $o->user_code }}</code></td>
                    <td data-label="Contact" class="text-sm">{{ $o->email }}<p class="text-xs text-subtle">{{ $o->phone }}</p></td>
                    <td data-label="Machines" class="text-sm">{{ $o->machines_count }}@if (isset($machines[$o->id]))<p class="text-xs text-subtle">{{ $machines[$o->id]->pluck('code')->join(', ') }}</p>@endif</td>
                    <td data-label="Status"><x-ui.badge :status="$o->status" dot /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
