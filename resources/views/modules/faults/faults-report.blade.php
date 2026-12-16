{{-- M1-3 Public "Report a problem" page · Member 1 · Eeshan. The machine's QR code opens /report/{code}?src=qr. No login needed. --}}
<x-public-layout title="Report a problem · {{ $machine->code }}">
    <div class="mx-auto max-w-xl">
        <x-ui.page-header eyebrow="Report a problem" :title="$machine->name" :subtitle="$machine->code.($machine->address ? ' · '.$machine->address : '')" />

        @auth
            <x-ui.alert type="info" class="mb-4">Reporting as <b>{{ auth()->user()->name }}</b>. You can follow it under your fault reports.</x-ui.alert>
        @endauth

        <form method="POST" action="{{ route('faults.report.store', $machine->code) }}" class="space-y-5 rounded-2xl border border-line bg-surface p-5 sm:p-6" novalidate>
            @csrf
            <input type="hidden" name="source" value="{{ $source }}">
            @include('modules.faults.partials.report-fields', ['guest' => ! auth()->check()])
            <x-ui.button type="submit" icon="check" class="w-full">Send report</x-ui.button>
        </form>

        <p class="mt-4 text-center text-xs text-muted">Thank you for helping keep this machine working.</p>
    </div>
</x-public-layout>
