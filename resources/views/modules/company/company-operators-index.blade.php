{{-- M1-4 Operators · Member 1 · Eeshan. Built: invite, resend, deactivate / reactivate, assign machines. --}}
<x-app-layout title="Relay Agents" :crumbs="['Relay Agents']">
    <x-ui.page-header eyebrow="M1-4" title="Relay Agents" subtitle="The people who restock and repair your machines." />

    <x-ui.card class="mb-6" title="Add a Relay Agent" subtitle="We create their ID (first name + 4 digits) and email them a link to choose a password.">
        <form method="POST" action="{{ route('company.operators.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            @csrf
            <x-ui.field label="Full name" name="name"><x-ui.input name="name" :value="old('name')" required /></x-ui.field>
            <x-ui.field label="Email" name="email"><x-ui.input name="email" type="email" :value="old('email')" required /></x-ui.field>
            <x-ui.field label="Phone (optional)" name="phone"><x-ui.input name="phone" :value="old('phone')" /></x-ui.field>
            <x-ui.button type="submit" icon="plus">Add and send invite</x-ui.button>
        </form>
    </x-ui.card>

    @if ($operators->isEmpty())
        <x-ui.empty-state icon="users" title="No Relay Agents yet" message="Add your first Relay Agent above." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Relay Agent</th><th>Sign-in ID</th><th>Contact</th><th>Machines</th><th>Status</th><th>Actions</th></tr></x-slot:head>
            @foreach ($operators as $o)
                @php($mine = $machines->where('assigned_operator_id', $o->id))
                <tr>
                    <td data-label="Relay Agent"><b>{{ $o->name }}</b></td>
                    <td data-label="Sign-in ID"><code class="rounded bg-surface-2 px-2 py-1 text-xs text-brand">{{ $o->user_code }}</code></td>
                    <td data-label="Contact" class="text-sm">{{ $o->email }}<p class="text-xs text-subtle">{{ $o->phone }}</p></td>
                    <td data-label="Machines" class="text-sm">{{ $mine->count() }}@if ($mine->isNotEmpty())<p class="text-xs text-subtle">{{ $mine->pluck('code')->join(', ') }}</p>@endif</td>
                    <td data-label="Status"><x-ui.badge :status="$o->status" dot /></td>
                    <td data-label="Actions" class="min-w-60">
                        <div x-data="{ open: false }" class="space-y-2">
                            <div class="flex flex-wrap gap-2">
                                @if ($o->isActive())
                                    <x-ui.button type="button" size="sm" variant="secondary" x-on:click="open = !open">Machines</x-ui.button>
                                    <form method="POST" action="{{ route('company.operators.resend', $o) }}">@csrf<x-ui.button type="submit" size="sm" variant="ghost">Resend invite</x-ui.button></form>
                                @endif
                                <form method="POST" action="{{ route('company.operators.toggle', $o) }}" @if ($o->isActive()) onsubmit="return confirm('Deactivate {{ $o->name }}? They will be signed out and their machines unassigned.')" @endif>@csrf
                                    <x-ui.button type="submit" size="sm" :variant="$o->isActive() ? 'outline' : 'primary'">{{ $o->isActive() ? 'Deactivate' : 'Reactivate' }}</x-ui.button>
                                </form>
                            </div>
                            @if ($o->isActive())
                                <form x-show="open" x-cloak method="POST" action="{{ route('company.operators.assign', $o) }}" class="rounded-xl border border-line bg-canvas p-3">@csrf
                                    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-subtle">Machines {{ $o->name }} looks after</p>
                                    <div class="grid max-h-48 gap-1 overflow-y-auto">
                                        @foreach ($machines as $m)
                                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="machines[]" value="{{ $m->id }}" @checked($m->assigned_operator_id === $o->id) class="rounded border-line bg-surface text-brand focus:ring-brand"> {{ $m->code }} <span class="truncate text-muted">{{ $m->name }}</span>@if ($m->assigned_operator_id && $m->assigned_operator_id !== $o->id)<span class="text-xs text-subtle">(taken)</span>@endif</label>
                                        @endforeach
                                    </div>
                                    <x-ui.button type="submit" size="sm" class="mt-3">Save</x-ui.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
