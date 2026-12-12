{{--
    Logged-out shell (login, register, password reset).
    <x-guest-layout title="Log in" heading="Welcome back" subtitle="..."> ... </x-guest-layout>
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body class="min-h-full">
    <x-ui.toast />

    <div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        {{-- Brand panel (desktop only) --}}
        <aside class="vnd-backdrop relative hidden flex-col justify-between overflow-hidden border-r border-line bg-surface p-12 lg:flex">
            <a href="{{ url('/') }}" aria-label="Vendigo home"><x-ui.logo size="lg" /></a>

            <div class="relative z-10 max-w-lg">
                <p class="vnd-eyebrow mb-4 text-brand">Vending machine network</p>
                <h2 class="vnd-heading text-6xl leading-[0.92] xl:text-7xl">Every machine.<br><span class="text-brand">One live map.</span></h2>
                <p class="mt-6 max-w-md text-base text-muted">Stock, sales and faults across the whole Vendigo network, updated the moment someone buys a drink.</p>

                <ul class="mt-9 space-y-3.5 text-sm">
                    @foreach ([['zap', 'Live stock and sales on every machine'], ['truck', 'Operators dispatched the moment stock runs low'], ['shield', 'Online payments with a receipt for every fee']] as [$icon, $text])
                        <li class="flex items-center gap-3 font-semibold">
                            <span class="grid size-9 place-items-center rounded-xl bg-brand/10 text-brand"><x-ui.icon :name="$icon" :size="4" /></span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Decorative map card --}}
            <svg viewBox="0 0 520 260" class="pointer-events-none absolute -bottom-24 -right-24 w-[34rem] opacity-55" aria-hidden="true">
                <defs>
                    <pattern id="g" width="26" height="26" patternUnits="userSpaceOnUse"><path d="M26 0H0V26" fill="none" stroke="#242a27" stroke-width="1"/></pattern>
                    <linearGradient id="fade" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#111413" stop-opacity="0"/><stop offset="1" stop-color="#111413"/></linearGradient>
                </defs>
                <rect width="520" height="260" rx="22" fill="#0e1110" stroke="#242a27"/>
                <rect width="520" height="260" rx="22" fill="url(#g)"/>
                <path d="M-10 190 C 90 150, 140 210, 240 170 S 400 110, 540 150" fill="none" stroke="#1f4f4a" stroke-width="14" stroke-linecap="round" opacity=".7"/>
                <path d="M60 20 L 150 120 L 130 260" fill="none" stroke="#2a312d" stroke-width="3"/>
                <path d="M200 0 L 250 90 L 400 130 L 520 110" fill="none" stroke="#2a312d" stroke-width="3"/>
                @foreach ([[118, 96, 1], [232, 118, 0], [330, 86, 0], [406, 150, 1], [168, 168, 0], [452, 70, 0]] as [$x, $y, $live])
                    @if ($live)<circle cx="{{ $x }}" cy="{{ $y }}" r="16" fill="#b8f400" opacity=".16" class="animate-pulse-dot" style="transform-origin: {{ $x }}px {{ $y }}px"/>@endif
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="6" fill="{{ $live ? '#b8f400' : '#5f6863' }}" stroke="#0a0b0a" stroke-width="3"/>
                @endforeach
                <rect width="520" height="110" y="150" rx="22" fill="url(#fade)"/>
            </svg>
        </aside>

        {{-- Form panel --}}
        <main class="flex items-center justify-center px-5 py-10 sm:px-10">
            <div class="w-full max-w-md">
                <a href="{{ url('/') }}" class="mb-10 block lg:hidden" aria-label="Vendigo home"><x-ui.logo /></a>

                @if ($heading)
                    <header class="mb-8">
                        <h1 class="vnd-heading text-4xl leading-none sm:text-5xl" style="text-wrap: balance">{{ $heading }}</h1>
                        @if ($subtitle)<p class="mt-3 text-sm text-muted">{{ $subtitle }}</p>@endif
                    </header>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
