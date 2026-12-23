
<x-app-layout title="Exports" :crumbs="['Settings', 'Exports']">

    <x-ui.page-header
        eyebrow="M4-4"
        title="Data exports"
        subtitle="Download CSV or create a Google Sheet. Admin exports cover platform-wide data."
    />

    {{-- Create export --}}
    <x-ui.card>
        <form
            method="POST"
            action="{{ route('admin.exports.create') }}"
            class="flex flex-wrap items-end gap-3"
        >
            @csrf

            <label class="text-sm">
                Dataset
                <select
                    name="dataset"
                    class="mt-1 block rounded-lg border border-line bg-surface p-2"
                    required
                >
                    <option value="machines">Machines</option>
                    <option value="stock">Stock</option>
                    <option value="sales">Sales</option>
                    <option value="faults">Faults</option>
                </select>
            </label>

            <label class="text-sm">
                Format
                <select
                    name="format"
                    class="mt-1 block rounded-lg border border-line bg-surface p-2"
                    required
                >
                    <option value="csv">CSV download</option>
                    <option value="sheets">Google Sheets</option>
                </select>
            </label>

            <button
                type="submit"
                class="rounded-xl bg-brand px-5 py-2.5 font-semibold text-white"
            >
                Create export
            </button>
        </form>
    </x-ui.card>

    {{-- Export history --}}
    <div class="mt-4">
        <x-ui.table>

            <x-slot:head>
                <tr>
                    <th>Requested</th>
                    <th>By</th>
                    <th>Company scope</th>
                    <th>Dataset</th>
                    <th>Format</th>
                    <th>Status / link</th>
                </tr>
            </x-slot:head>

            @forelse ($exports as $e)
                <tr>
                    <td>
                        {{ $e->created_at->format('d M Y H:i') }}
                    </td>

                    <td>
                        {{ $e->user?->name ?? '—' }}
                    </td>

                    <td>
                        {{ $e->distributor?->brand ?: ($e->distributor?->company_name ?? 'Platform-wide') }}
                    </td>

                    <td class="capitalize">
                        {{ $e->dataset }}
                    </td>

                    <td>
                        {{ $e->format?->label() ?? '—' }}
                    </td>

                    <td>
                        @if ($e->sheet_url)
                            <a
                                class="text-brand underline"
                                target="_blank"
                                rel="noopener noreferrer"
                                href="{{ $e->sheet_url }}"
                            >
                                Open sheet
                            </a>

                        @elseif ($e->file_path)
                            <a
                                class="text-brand underline"
                                href="{{ route('admin.exports.download', $e) }}"
                            >
                                Download CSV
                            </a>

                        @else
                            {{ $e->status?->label() ?? 'Processing' }}
                        @endif
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="6" class="p-5 text-center text-muted">
                        No exports yet.
                    </td>
                </tr>
            @endforelse

        </x-ui.table>
    </div>

</x-app-layout>
