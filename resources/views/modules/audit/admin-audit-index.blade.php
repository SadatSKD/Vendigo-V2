
<x-app-layout title="Audit log" :crumbs="['Audit log']">

    <x-ui.page-header
        eyebrow="M4-3"
        title="Activity audit log"
        subtitle="Platform-wide, append-only activity. Entries cannot be edited or deleted."
    />

    {{-- Search and filters --}}
    <form method="GET" class="mb-4 grid gap-2 rounded-xl border border-line bg-surface p-3 sm:grid-cols-3 lg:grid-cols-6">

        <input
            name="q"
            value="{{ request('q') }}"
            placeholder="Search action"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <input
            name="user"
            value="{{ request('user') }}"
            placeholder="User name"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <select name="action" class="rounded-lg border border-line bg-surface p-2 text-sm">
            <option value="">Any action</option>

            @foreach ($areas as $a)
                <option value="{{ $a }}" @selected(request('action') === $a)>
                    {{ $a }}
                </option>
            @endforeach
        </select>

        <select name="company" class="rounded-lg border border-line bg-surface p-2 text-sm">
            <option value="">Any company</option>

            @foreach ($companyOptions as $id => $n)
                <option value="{{ $id }}" @selected(request('company') == $id)>
                    {{ $n }}
                </option>
            @endforeach
        </select>

        <input
            name="subject"
            value="{{ request('subject') }}"
            placeholder="Subject / ID"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <div class="flex gap-1">
            <input
                type="date"
                name="from"
                value="{{ request('from') }}"
                class="w-1/2 rounded-lg border border-line bg-surface p-2 text-xs"
            >

            <input
                type="date"
                name="to"
                value="{{ request('to') }}"
                class="w-1/2 rounded-lg border border-line bg-surface p-2 text-xs"
            >
        </div>

        <button
            type="submit"
            class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white"
        >
            Apply filters
        </button>

        <a href="{{ route('admin.audit.index') }}" class="px-3 py-2 text-sm underline">
            Reset
        </a>

    </form>

    {{-- Audit log table --}}
    <x-ui.table>

        <x-slot:head>
            <tr>
                <th>When</th>
                <th>User</th>
                <th>Action</th>
                <th>Subject</th>
                <th>Company</th>
                <th>IP / Details</th>
            </tr>
        </x-slot:head>

        @forelse ($logs as $log)
            <tr>
                <td class="whitespace-nowrap text-sm">
                    {{ $log->created_at->format('d M Y H:i:s') }}
                </td>

                <td>
                    {{ $log->user?->name ?? 'System' }}
                    <p class="text-xs text-muted">
                        {{ $log->user?->role?->label() }}
                    </p>
                </td>

                <td>
                    <code>{{ $log->action }}</code>
                </td>

                <td class="text-xs">
                    {{ class_basename($log->subject_type ?? '') }}
                    #{{ $log->subject_id ?? '—' }}
                </td>

                <td>
                    {{ $log->replenisher?->brand ?: ($log->replenisher?->company_name ?? 'Platform') }}
                </td>

                <td class="text-xs">
                    {{ $log->ip ?? '—' }}

                    <details class="mt-1">
                        <summary class="cursor-pointer text-brand">
                            View before / after
                        </summary>

                        <pre class="mt-2 max-w-sm overflow-auto whitespace-pre-wrap rounded bg-surface-2 p-2">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </details>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="p-6 text-center text-muted">
                    No audit events match.
                </td>
            </tr>
        @endforelse

    </x-ui.table>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>

</x-app-layout>
