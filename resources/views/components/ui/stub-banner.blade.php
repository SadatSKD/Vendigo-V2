{{--
    Shown by every not-yet-built feature page. The feature owner REMOVES it when the page is real.
    <x-ui.stub-banner feature="M2-2 Machine status" owner="Member 2" role="Admin, Distributor" url="/admin/status" />
--}}
@props(['feature', 'owner', 'role' => null, 'url' => null, 'note' => null])
<div {{ $attributes->class('relative overflow-hidden rounded-2xl border border-dashed border-brand/50 bg-brand/[0.04] p-6') }}>
    <div class="absolute inset-y-0 right-0 hidden w-48 opacity-30 sm:block" style="background: repeating-linear-gradient(135deg, transparent 0 10px, rgb(184 244 0 / .18) 10px 12px)"></div>
    <div class="relative flex flex-wrap items-start gap-4">
        <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-brand text-brand-ink"><x-ui.icon name="wrench" :size="6" /></span>
        <div class="min-w-0">
            <p class="vnd-eyebrow text-brand">Not built yet</p>
            <h2 class="vnd-heading mt-1 text-2xl">{{ $feature }}</h2>
            <dl class="mt-3 flex flex-wrap gap-x-8 gap-y-2 text-sm">
                <div><dt class="vnd-eyebrow">Owner</dt><dd class="font-bold">{{ $owner }}</dd></div>
                @if ($role)<div><dt class="vnd-eyebrow">Who sees it</dt><dd class="font-bold">{{ $role }}</dd></div>@endif
                @if ($url)<div><dt class="vnd-eyebrow">Planned URL</dt><dd class="font-mono text-xs font-bold">{{ $url }}</dd></div>@endif
            </dl>
            @if ($note)<p class="mt-3 max-w-2xl text-sm text-muted">{{ $note }}</p>@endif
        </div>
    </div>
</div>
