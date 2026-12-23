
<x-app-layout title="Activity log" :crumbs="['Activity log']">

    <x-ui.page-header
        eyebrow="M4-3"
        title="Company activity log"
        subtitle="Read-only activity for your company. Platform and other-company events are hidden."
    />

    {{-- Search and filters --}}
    <form method="GET" class="mb-4 grid gap-2 rounded-xl border border-line bg-surface p-3 sm:grid-cols-3">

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

        <input
            name="action"
            value="{{ request('action') }}"
            placeholder="Exact action type"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <input
            name="subject"
            value="{{ request('subject') }}"
            placeholder="Subject / ID"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <input
            type="date"
            name="from"
            value="{{ request('from') }}"
            class="rounded-lg border border-line bg-surface p-2 text-sm"
        >

        <div class="flex gap-2">
            <input
                type="date"
                name="to"
                value="{{ request('to') }}"
                class="min-w-0 flex-1 rounded-lg border border-line bg-surface p-2 text-sm"
            >

            <button type="submit" class="rounded-lg bg-brand px-4 text-white">
                Filter
            </button>
        </div>

    </form>

    {{-- Activity log table --}}
    <x-ui.table>

        <x-slot:head>
            <tr>
                <th>When</th>
                <th>User</th>
                <th>Action</th>
                <th>Subject</th>
                <th>IP / Details</th>
            </tr>
        </x-slot:head>

        @forelse ($logs as $log)
            <tr>
                <td>
                    {{ $log->created_at->format('d M Y H:i:s') }}
                </td>

                <td>
                    {{ $log->user?->name ?? 'System' }}
                </td>

                <td>
                    <code>{{ $log->action }}</code>
                </td>

                <td>
                    {{ class_basename($log->subject_type ?? '') }}
                    #{{ $log->subject_id ?? '—' }}
                </td>

                <td class="text-xs">
                    {{ $log->ip ?? '—' }}

                    <details class="mt-1">
                        <summary class="cursor-pointer text-brand">
                            Details
                        </summary>

                        <pre class="mt-2 max-w-sm overflow-auto whitespace-pre-wrap rounded bg-surface-2 p-2">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </details>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="p-6 text-center text-muted">
                    No activity found.
                </td>
            </tr>
        @endforelse

    </x-ui.table>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>

</x-app-layout>
