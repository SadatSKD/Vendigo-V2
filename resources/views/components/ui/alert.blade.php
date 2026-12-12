{{-- Inline message inside a page. <x-ui.alert type="warning">Your company is waiting for approval.</x-ui.alert> --}}
@props(['type' => 'info'])
@php
    $map = [
        'info' => ['border-info/30 bg-info/5 text-info', 'info'],
        'success' => ['border-ok/30 bg-ok/5 text-ok', 'check-circle'],
        'warning' => ['border-warn/30 bg-warn/5 text-warn', 'alert'],
        'error' => ['border-bad/30 bg-bad/5 text-bad', 'x-circle'],
    ];
    [$classes, $icon] = $map[$type] ?? $map['info'];
@endphp
<div {{ $attributes->class("flex items-start gap-3 rounded-2xl border p-4 text-sm $classes") }} role="alert">
    <x-ui.icon :name="$icon" :size="5" class="mt-px" />
    <div class="min-w-0 flex-1 text-fg">{{ $slot }}</div>
</div>
