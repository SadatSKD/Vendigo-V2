{{-- Flash messages. Controllers: ->with('success', '...') | 'error' | 'warning' | 'status'. Included once by the layouts. --}}
@php
    $toasts = collect([
        ['type' => 'success', 'message' => session('success') ?? session('status')],
        ['type' => 'error', 'message' => session('error')],
        ['type' => 'warning', 'message' => session('warning')],
    ])->filter(fn ($t) => filled($t['message']) && ! in_array($t['message'], ['verification-link-sent', 'profile-updated', 'password-updated'], true));
    $styles = [
        'success' => ['border-ok/40 text-ok', 'check-circle'],
        'error' => ['border-bad/40 text-bad', 'x-circle'],
        'warning' => ['border-warn/40 text-warn', 'alert'],
    ];
@endphp
@if ($toasts->isNotEmpty())
    <div class="pointer-events-none fixed inset-x-4 top-4 z-[60] flex flex-col items-end gap-2 sm:left-auto sm:right-6 sm:top-6">
        @foreach ($toasts as $toast)
            <div x-data="{ open: true }" x-init="setTimeout(() => open = false, 6000)" x-show="open" x-transition.opacity
                 class="pointer-events-auto flex w-full max-w-sm animate-toast-in items-start gap-3 rounded-2xl border bg-surface-2 p-4 shadow-card {{ $styles[$toast['type']][0] }}" role="status">
                <x-ui.icon :name="$styles[$toast['type']][1]" :size="5" />
                <p class="flex-1 text-sm font-semibold text-fg">{{ $toast['message'] }}</p>
                <button type="button" x-on:click="open = false" class="text-muted hover:text-fg" aria-label="Dismiss"><x-ui.icon name="x" :size="4" /></button>
            </div>
        @endforeach
    </div>
@endif
