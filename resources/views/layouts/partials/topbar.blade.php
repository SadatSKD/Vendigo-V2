@props(['crumbs' => []])
@php $user = auth()->user(); @endphp
<header class="sticky top-0 z-30 flex h-20 items-center gap-3 border-b border-line bg-canvas/85 px-4 backdrop-blur-xl sm:px-6 lg:px-10">
    <button type="button" class="grid size-10 place-items-center rounded-xl border border-line bg-surface text-muted hover:text-fg lg:hidden" x-on:click="drawer = true" aria-label="Open menu">
        <x-ui.icon name="menu" />
    </button>

    <nav aria-label="Breadcrumb" class="min-w-0 flex-1">
        <ol class="flex items-center gap-2 truncate text-[11px] font-extrabold uppercase italic tracking-wider">
            <li class="text-subtle"><a href="{{ url('/') }}" class="hover:text-fg">Home</a></li>
            @foreach ($crumbs as $label => $url)
                @php $isLast = $loop->last; $text = is_int($label) ? $url : $label; @endphp
                <li class="text-subtle">/</li>
                <li class="truncate {{ $isLast ? 'text-fg' : 'text-subtle' }}">
                    @if (! is_int($label) && ! $isLast)<a href="{{ $url }}" class="hover:text-fg">{{ $text }}</a>@else{{ $text }}@endif
                </li>
            @endforeach
        </ol>
    </nav>

    <form action="{{ url('/') }}" method="GET" role="search" class="hidden w-72 md:block">
        <x-ui.input name="q" type="search" icon="search" placeholder="Search machines…" :value="request('q')" class="!bg-surface" />
    </form>

    @if (auth()->user()->isOperator() && auth()->user()->distributor)
        <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface-2 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-fg" title="You work for {{ auth()->user()->distributor->company_name }}">{{ auth()->user()->distributor->brand ?: auth()->user()->distributor->company_name }} employee</span>
    @endif

    <span data-live-pill class="hidden inline-flex items-center gap-1.5 rounded-full border border-brand/30 bg-brand/10 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-brand" title="Updates appear instantly"><span class="size-1.5 animate-pulse rounded-full bg-brand"></span>Live</span>

    <x-ui.bell />

    <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
        <button type="button" x-on:click="open = !open" class="rounded-full ring-2 ring-transparent transition hover:ring-brand/50" aria-label="Account menu" aria-haspopup="true" :aria-expanded="open">
            <x-ui.avatar :name="$user->name" />
        </button>
        <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 mt-3 w-60 overflow-hidden rounded-2xl border border-line-strong bg-surface shadow-card">
            <div class="border-b border-line px-4 py-3">
                <p class="truncate text-sm font-extrabold uppercase italic">{{ $user->name }}</p>
                <p class="truncate text-xs text-muted">{{ $user->email }}</p>
            </div>
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-muted hover:bg-surface-2 hover:text-fg"><x-ui.icon name="user" :size="4" /> My profile</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-muted hover:bg-bad/10 hover:text-bad"><x-ui.icon name="logout" :size="4" /> Log out</button>
            </form>
        </div>
    </div>
</header>
