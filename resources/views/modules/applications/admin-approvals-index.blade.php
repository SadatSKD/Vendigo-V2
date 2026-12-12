{{-- M2-1 Approvals · Member 2 · Mehbub. Company decisions built; add approve / reject / request-info for machine applications. --}}
<x-app-layout title="Approvals" :crumbs="['Approvals']">
    <x-ui.page-header eyebrow="M2-1" title="Approvals" subtitle="Companies waiting to be approved, and machine applications from users." />

    <h2 class="vnd-heading mb-3 text-xl">Companies awaiting approval <span class="text-muted">({{ $pendingCompanies->count() }})</span></h2>
    @if ($pendingCompanies->isEmpty())
        <x-ui.empty-state icon="building" title="No companies waiting" message="New replenisher sign-ups appear here for review." class="mb-8" />
    @else
        <x-ui.table class="mb-8">
            <x-slot:head><tr><th>Company</th><th>Owner</th><th>Trade licence</th><th>TIN</th><th>Applied</th><th>Decision</th></tr></x-slot:head>
            @foreach ($pendingCompanies as $c)
                <tr>
                    <td data-label="Company"><b>{{ $c->company_name }}</b><p class="text-xs text-subtle">{{ $c->brand }}</p></td>
                    <td data-label="Owner">{{ $c->owner?->name }}<p class="text-xs text-subtle">{{ $c->owner?->email }}</p></td>
                    <td data-label="Trade licence">{{ $c->trade_license_no }}</td>
                    <td data-label="TIN">{{ $c->tin }}</td>
                    <td data-label="Applied" class="text-sm text-muted">{{ $c->created_at->diffForHumans() }}</td>
                    <td data-label="Decision" class="min-w-56">@include('modules.applications.partials.company-actions', ['company' => $c])</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    @if ($reviewedCompanies->isNotEmpty())
        <h2 class="vnd-heading mb-3 text-xl">Rejected and suspended companies (can be reinstated)</h2>
        <x-ui.table class="mb-8">
            <x-slot:head><tr><th>Company</th><th>Owner</th><th>Status</th><th>Note</th><th>Decision</th></tr></x-slot:head>
            @foreach ($reviewedCompanies as $c)
                <tr>
                    <td data-label="Company"><b>{{ $c->company_name }}</b></td>
                    <td data-label="Owner">{{ $c->owner?->name }}</td>
                    <td data-label="Status"><x-ui.badge :status="$c->status" dot /></td>
                    <td data-label="Note" class="text-sm text-muted">{{ $c->review_note ?? '—' }}</td>
                    <td data-label="Decision" class="min-w-56">@include('modules.applications.partials.company-actions', ['company' => $c])</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    <h2 class="vnd-heading mb-3 text-xl">Machine applications</h2>
    <x-ui.filter-bar>
        <x-ui.select name="status" :options="$statusOptions" :selected="$selected" placeholder="Any status" />
    </x-ui.filter-bar>

    @if ($applications->isEmpty())
        <x-ui.empty-state icon="inbox" title="No applications match" message="Try another status." />
    @else
        <x-ui.table>
            <x-slot:head><tr><th>Applicant</th><th>Machine</th><th>Business</th><th>Message</th><th>Status</th><th>Applied</th></tr></x-slot:head>
            @foreach ($applications as $a)
                <tr>
                    <td data-label="Applicant"><b>{{ $a->applicant?->name }}</b><p class="text-xs text-subtle">{{ $a->phone }}</p></td>
                    <td data-label="Machine"><a href="{{ route('finder.show', $a->machine->code) }}" class="font-semibold hover:text-brand">{{ $a->machine->name }}</a><p class="text-xs text-subtle">{{ $a->machine->code }}</p></td>
                    <td data-label="Business">{{ $a->business_name }}<p class="text-xs text-subtle">{{ $a->business_type }}</p></td>
                    <td data-label="Message" class="max-w-xs text-sm text-muted">{{ $a->message }}@if ($a->admin_note)<p class="mt-1 text-xs text-warn">Admin: {{ $a->admin_note }}</p>@endif</td>
                    <td data-label="Status"><x-ui.badge :status="$a->status" dot /></td>
                    <td data-label="Applied" class="text-sm text-muted">{{ $a->created_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-app-layout>
