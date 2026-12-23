@php
    $user = auth()->user();
    $sections = \App\Support\Navigation::sections($user);
    $common = \App\Support\Navigation::common();
    $link = function (array $item) {
        $base = 'group flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13px] font-extrabold uppercase italic tracking-wide transition';
        if (! $item['enabled']) {
            return $base.' cursor-not-allowed text-subtle/55';
        }

        return $base.($item['active'] ? ' bg-surface-3 text-brand' : ' text-muted hover:bg-surface-2 hover:text-fg');
    };
@endphp
<div class="flex h-full flex-col">
    <div class="flex h-20 shrink-0 items-center justify-between px-5">
        <a href="{{ url('/') }}" aria-label="Vendigo home"><x-ui.logo /></a>
        <button type="button" class="rounded-lg p-1.5 text-muted hover:bg-surface-2 hover:text-fg lg:hidden" x-on:click="drawer = false" aria-label="Close menu"><x-ui.icon name="x" /></button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-6 pt-2" aria-label="Main">
        @foreach ($sections as $section)
            <div>
                <p class="vnd-eyebrow mb-2 px-3.5 text-subtle">{{ $section['label'] }}</p>
                <ul class="space-y-1">
                    @foreach ($section['items'] as $item)
                        <li>
                            @if ($item['enabled'])
                                <a href="{{ $item['href'] }}" class="{{ $link($item) }}" @if ($item['active']) aria-current="page" @endif>
                                    <x-ui.icon :name="$item['icon']" class="{{ $item['active'] ? 'text-brand' : 'text-subtle group-hover:text-fg' }}" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    @if ($item['active'])<span class="ml-auto size-1.5 rounded-full bg-brand"></span>@endif
                                </a>
                            @else
                                <span class="{{ $link($item) }}" title="Coming soon">
                                    <x-ui.icon :name="$item['icon']" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <div>
            <p class="vnd-eyebrow mb-2 px-3.5 text-subtle">Account</p>
            <ul class="space-y-1">
                @foreach ($common as $item)
                    <li>
                        @if ($item['enabled'])
                            <a href="{{ $item['href'] }}" class="{{ $link($item) }}" @if ($item['active']) aria-current="page" @endif>
                                <x-ui.icon :name="$item['icon']" class="{{ $item['active'] ? 'text-brand' : 'text-subtle group-hover:text-fg' }}" />
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @else
                            <span class="{{ $link($item) }}" title="Coming soon"><x-ui.icon :name="$item['icon']" /><span class="truncate">{{ $item['label'] }}</span></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>

    <div class="shrink-0 border-t border-line p-3">
        <div class="flex items-center gap-3 rounded-2xl bg-surface-2/60 p-2.5">
            <x-ui.avatar :name="$user->name" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-extrabold uppercase italic">{{ $user->name }}</p>
                <p class="vnd-eyebrow !text-[10px] !tracking-wider">{{ $user->isOperator() && $user->distributor ? ($user->distributor->brand ?: $user->distributor->company_name).' employee' : $user->role->label() }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg p-2 text-muted transition hover:bg-bad/10 hover:text-bad" title="Log out" aria-label="Log out"><x-ui.icon name="logout" :size="4" /></button>
            </form>
        </div>
    </div>
</div>
