{{--
    Stock level bar. <x-ui.progress :value="$slot->current_qty" :max="$slot->capacity" :low="$threshold" />
    Colour: empty/at-or-below `low` = red, up to 2x low = amber, otherwise green.
--}}
@props(['value', 'max', 'low' => null])
@php
    $pct = $max > 0 ? min(100, round($value / $max * 100)) : 0;
    $tone = $value <= 0 || ($low !== null && $value <= $low) ? 'bg-bad' : (($low !== null && $value <= $low * 2) ? 'bg-warn' : 'bg-ok');
@endphp
<div {{ $attributes->class('h-1.5 w-full overflow-hidden rounded-full bg-surface-3') }} role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}">
    <div class="h-full rounded-full {{ $tone }} transition-all" style="width: {{ $pct }}%"></div>
</div>
