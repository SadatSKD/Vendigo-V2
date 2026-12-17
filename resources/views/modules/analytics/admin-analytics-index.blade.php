{{-- M3-4 Analytics (admin) · Member 3 · Sadat. Shared report partial; the page refreshes live on SaleRecorded. --}}
<x-app-layout title="Analytics" :crumbs="['Analytics']">
    <x-ui.page-header eyebrow="M3-4" title="Analytics" subtitle="{{ 'Admin' === 'Admin' ? 'Sales across every company.' : 'Your sales.' }}" />
    @include('modules.analytics.partials.report')
</x-app-layout>
