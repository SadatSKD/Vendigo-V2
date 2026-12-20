@php $company = auth()->user()->ownedReplenisher; @endphp
<x-app-layout title="Awaiting approval" :crumbs="['Awaiting approval']">
    <x-ui.page-header eyebrow="VendPartner" title="Awaiting approval" subtitle="Vendigo reviews every company before it can run machines." />

    <x-ui.card>
        @if ($company)
            <div class="flex flex-wrap items-center gap-3">
                <p class="font-display text-xl font-extrabold uppercase italic">{{ $company->company_name }}</p>
                <x-ui.badge :status="$company->status" dot />
            </div>
            <p class="mt-3 max-w-prose text-sm text-muted">
                @if ($company->status === \App\Enums\ReplenisherStatus::Rejected)
                    Your application was not approved. {{ $company->review_note }}
                @elseif ($company->status === \App\Enums\ReplenisherStatus::Suspended)
                    Your company is suspended. Contact Vendigo to restore access.
                @else
                    We will email you as soon as a decision is made. Machine, stock and Relay Agent tools unlock once you are approved.
                @endif
            </p>
        @else
            <x-ui.empty-state icon="building" title="No company registered yet" message="The company registration form is part of the company feature (M1-4)." />
        @endif
    </x-ui.card>
</x-app-layout>
