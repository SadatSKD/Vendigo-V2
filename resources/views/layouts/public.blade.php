{{--
    Shell for pages that work without logging in.
    <x-public-layout title="Find a machine"> ... </x-public-layout>
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body class="min-h-full">
    <x-ui.toast />

    <header class="sticky top-0 z-30 border-b border-line bg-canvas/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" aria-label="Vendigo home"><x-ui.logo /></a>
            <nav class="flex items-center gap-2">
                @auth
                    <x-ui.button :href="route('dashboard')" size="sm" iconRight="chevron-right">Dashboard</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm">Log in</x-ui.button>
                    <x-ui.button :href="route('register')" size="sm">Sign up</x-ui.button>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        {{ $slot }}
    </main>
</body>
</html>
