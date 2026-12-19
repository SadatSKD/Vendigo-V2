{{--
    M1-3 Printable QR sheet · Member 1 · Eeshan. Standalone page (no sidebar) so it prints cleanly:
    one card per machine; scanning opens the public report page /report/{code}?src=qr.
    QR codes are drawn in the browser by the x-qr directive (resources/js/qr.js).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => 'Fault report QR codes'])
    <style>
        @media print {
            @page { margin: 10mm; }
            body { background: #fff !important; color: #000 !important; }
            .qr-card { break-inside: avoid; border-color: #000 !important; background: #fff !important; }
            .qr-card * { color: #000 !important; }
        }
    </style>
</head>
<body class="min-h-full">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-4 sm:px-6 print:hidden">
        <div>
            <p class="vnd-eyebrow">M1-3 · Fault reporting</p>
            <h1 class="vnd-heading text-xl">QR codes for {{ $machines->count() }} machine(s)</h1>
            <p class="text-sm text-muted">Print and stick one on each machine. Anyone can scan it to report a problem, no login needed.</p>
        </div>
        <div class="flex gap-2">
            <x-ui.button type="button" icon="download" onclick="window.print()">Print</x-ui.button>
            <x-ui.button :href="url()->previous()" variant="ghost">Back</x-ui.button>
        </div>
    </header>

    <main class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 sm:p-6 lg:grid-cols-3 print:grid-cols-3 print:gap-3 print:p-0">
        @forelse ($machines as $m)
            @php($url = route('faults.report', $m->code).'?src=qr')
            <section class="qr-card flex flex-col items-center rounded-2xl border border-line bg-surface p-5 text-center">
                <p class="text-xs font-extrabold uppercase italic tracking-widest text-brand">Something wrong?</p>
                <p class="vnd-heading text-lg">Scan to report a problem</p>
                <div class="my-3 aspect-square w-44 rounded-xl bg-white p-2" x-data x-qr="@js($url)"></div>
                <p class="font-mono text-base font-bold">{{ $m->code }}</p>
                <p class="text-sm">{{ $m->name }}</p>
                <p class="mt-2 break-all text-[10px] text-muted">{{ $url }}</p>
            </section>
        @empty
            <p class="text-muted">No machines to print.</p>
        @endforelse
    </main>
</body>
</html>
