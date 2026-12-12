{{-- Phone-only tab bar: the first four items of the user's menu + "More" (opens the drawer). --}}
@php $items = \App\Support\Navigation::primary(auth()->user(), 4); @endphp
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Quick navigation">
    <ul class="mx-auto grid max-w-xl grid-cols-5">
        @foreach ($items as $item)
            <li>
                @if ($item['enabled'])
                    <a href="{{ $item['href'] }}" class="flex flex-col items-center gap-1 px-1 py-2.5 text-[9px] font-extrabold uppercase italic tracking-normal {{ $item['active'] ? 'text-brand' : 'text-subtle' }}" @if ($item['active']) aria-current="page" @endif>
                        <x-ui.icon :name="$item['icon']" />
                        <span class="max-w-full truncate">{{ \Illuminate\Support\Str::words($item['label'], 1, '') }}</span>
                    </a>
                @else
                    <span class="flex flex-col items-center gap-1 px-1 py-2.5 text-[9px] font-extrabold uppercase italic tracking-normal text-subtle/50"><x-ui.icon :name="$item['icon']" /><span class="max-w-full truncate">{{ \Illuminate\Support\Str::words($item['label'], 1, '') }}</span></span>
                @endif
            </li>
        @endforeach
        <li>
            <button type="button" x-on:click="drawer = true" class="flex w-full flex-col items-center gap-1 px-1 py-2.5 text-[9px] font-extrabold uppercase italic tracking-normal text-subtle">
                <x-ui.icon name="menu" /><span>More</span>
            </button>
        </li>
    </ul>
</nav>

