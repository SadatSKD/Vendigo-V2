{{--
    Authenticated shell. Usage in any page:
    <x-app-layout title="Machines" :crumbs="['Machines' => route('company.machines.index'), 'VM-002']">
        <x-ui.page-header title="Machines" /> ...
    </x-app-layout>
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body class="min-h-full" x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false">
    <x-ui.toast />

    {{-- Desktop sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 border-r border-line bg-surface lg:block">
        @include('layouts.partials.sidebar')
    </aside>

    {{-- Phone drawer --}}
    <div class="lg:hidden" x-show="drawer" x-cloak>
        <div class="fixed inset-0 z-50 bg-canvas/80 backdrop-blur-sm" x-show="drawer" x-transition.opacity x-on:click="drawer = false"></div>
        <aside class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] border-r border-line bg-surface shadow-card" x-show="drawer"
               x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
            @include('layouts.partials.sidebar')
        </aside>
    </div>

    <div class="vnd-backdrop min-h-screen lg:pl-64">
        @include('layouts.partials.topbar', ['crumbs' => $crumbs])

        <main data-live class="mx-auto w-full max-w-[1500px] px-4 pb-28 pt-7 sm:px-6 lg:px-10 lg:pb-12">
            {{ $slot }}
        </main>
    </div>

    @include('layouts.partials.bottom-nav')
    @stack('scripts')
</body>
</html>
