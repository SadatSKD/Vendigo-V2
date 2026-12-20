@props(['messages' => null])
@if ($messages)
    <ul {{ $attributes->class('space-y-1') }} role="alert">
        @foreach ((array) $messages as $message)
            <li class="flex items-center gap-1.5 text-xs font-semibold text-bad"><x-ui.icon name="alert" :size="3" />{{ $message }}</li>
        @endforeach
    </ul>
@endif
