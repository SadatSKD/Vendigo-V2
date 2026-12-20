{{--
    <x-ui.badge :status="$machine->lifecycle" />            any App\Enums\* (uses label() + color())
    <x-ui.badge color="amber" label="Pending" dot />        manual
--}}
@props(['status' => null, 'color' => 'gray', 'label' => null, 'dot' => false])
@php
    if ($status instanceof \BackedEnum) {
        $color = method_exists($status, 'color') ? $status->color() : $color;
        $label ??= method_exists($status, 'label') ? $status->label() : $status->value;
    }
    $palette = [
        'green' => ['bg-ok/10 text-ok border-ok/30', 'bg-ok'],
        'amber' => ['bg-warn/10 text-warn border-warn/30', 'bg-warn'],
        'red' => ['bg-bad/10 text-bad border-bad/30', 'bg-bad'],
        'blue' => ['bg-info/10 text-info border-info/30', 'bg-info'],
        'indigo' => ['bg-iris/10 text-iris border-iris/30', 'bg-iris'],
        'purple' => ['bg-orchid/10 text-orchid border-orchid/30', 'bg-orchid'],
        'gray' => ['bg-idle/10 text-muted border-line-strong', 'bg-idle'],
    ];
    [$classes, $dotClass] = $palette[$color] ?? $palette['gray'];
@endphp
<span {{ $attributes->class("inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold uppercase italic tracking-wider $classes") }}>
    @if ($dot)<span class="size-1.5 rounded-full {{ $dotClass }}"></span>@endif
    {{ $label ?? $slot }}
</span>
