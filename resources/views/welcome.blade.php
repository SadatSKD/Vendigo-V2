<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('layouts.partials.head', ['title' => 'Find a vending machine'])
</head>
<body class="vnd-backdrop min-h-full">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-6 sm:px-8">
        <a href="{{ url('/') }}" aria-label="Vendigo home"><x-ui.logo /></a>
        <nav class="flex items-center gap-2">
            @auth
                <x-ui.button :href="url('/dashboard')" size="sm" iconRight="chevron-right">Dashboard</x-ui.button>
            @else
                <x-ui.button :href="route('login')" variant="ghost" size="sm">Log in</x-ui.button>
                <x-ui.button :href="route('register')" size="sm">Sign up</x-ui.button>
            @endauth
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-5 pb-20 pt-10 sm:px-8 sm:pt-16">
        <p class="vnd-eyebrow mb-5 text-brand">Online vending machine network</p>
        <h1 class="vnd-heading max-w-4xl text-5xl leading-[0.92] sm:text-7xl lg:text-8xl" style="text-wrap: balance">Find a machine. <span class="text-brand">Watch it sell.</span></h1>
        <p class="mt-7 max-w-xl text-lg text-muted">Vendigo owns the machines. Companies stock them. You can see every one on a live map, report a problem with a scan, or apply to run your own.</p>

        <div class="mt-9 flex flex-wrap gap-3">
            <x-ui.button :href="route('register')" size="lg" iconRight="chevron-right">Get started</x-ui.button>
            <x-ui.button :href="route('login')" size="lg" variant="secondary">Log in</x-ui.button>
        </div>

        <ul class="mt-20 grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['pin', 'Find', 'Every machine on one map, with the products and prices inside.'],
                ['inbox', 'Apply', 'Request a machine, get approved, pay online and go live.'],
                ['truck', 'Operate', 'Low stock alerts your Relay Agents can act on, with directions.'],
            ] as [$icon, $title, $text])
                <li class="rounded-2xl border border-line bg-surface p-6 shadow-card">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand/10 text-brand"><x-ui.icon :name="$icon" :size="5" /></span>
                    <h2 class="vnd-heading mt-5 text-xl">{{ $title }}</h2>
                    <p class="mt-1.5 text-sm text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </main>
</body>
</html>
