{{--
    <x-ui.stat-tile label="Machines online" value="27" hint="of 30" icon="machine" tone="ok" />
    tone: brand | ok | warn | bad | info | muted — colours the icon chip and the delta.
--}}
@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'brand', 'delta' => null])
@php
    $tones = [
        'brand' => 'bg-brand/10 text-brand',
        'ok' => 'bg-ok/10 text-ok',
        'warn' => 'bg-warn/10 text-warn',
        'bad' => 'bg-bad/10 text-bad',
        'info' => 'bg-info/10 text-info',
        'muted' => 'bg-idle/10 text-muted',
    ];
@endphp
<div {{ $attributes->class('flex items-start justify-between gap-3 rounded-2xl border border-line bg-surface p-5 shadow-card') }}>
    <div class="min-w-0">
        <p class="vnd-eyebrow">{{ $label }}</p>
        <p class="vnd-heading vnd-num mt-2 text-4xl leading-none">{{ $value }}</p>
        @if ($hint || $delta)
            <p class="mt-2 text-xs text-muted">
                @if ($delta)<span class="font-bold {{ str_starts_with((string) $delta, '-') ? 'text-bad' : 'text-ok' }}">{{ $delta }}</span>@endif
                {{ $hint }}
            </p>
        @endif
    </div>
    @if ($icon)
        <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}">
            <x-ui.icon :name="$icon" :size="5" />
        </span>
    @endif
</div>
