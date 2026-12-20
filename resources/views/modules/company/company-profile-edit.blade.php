{{-- M1-4 Company profile · Member 1 · Eeshan. Read-only view built by the skeleton; turn it into an edit form. --}}
<x-app-layout title="Company profile" :crumbs="['Company profile']">
    <x-ui.page-header eyebrow="M1-4" title="Company profile" :subtitle="$company->company_name">
        <x-ui.badge :status="$company->status" dot />
    </x-ui.page-header>

    <x-ui.card title="Company details">
        <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
            @foreach ([
                'Company name' => $company->company_name, 'Brand' => $company->brand, 'Trade licence no.' => $company->trade_license_no, 'TIN' => $company->tin,
                'Address' => $company->address, 'Phone' => $company->phone, 'Company email' => $company->email,
                'Owner' => $company->owner?->name.' ('.$company->owner?->email.')', 'Member since' => $company->created_at->format('d M Y'),
            ] as $label => $value)
                <div><dt class="text-xs font-bold uppercase tracking-wide text-subtle">{{ $label }}</dt><dd class="mt-1">{{ $value ?: '—' }}</dd></div>
            @endforeach
        </dl>
    </x-ui.card>
</x-app-layout>
