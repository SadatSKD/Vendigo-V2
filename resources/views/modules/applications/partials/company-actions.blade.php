{{-- Review buttons for one company. Shows only the moves allowed from its current status. --}}
@php($s = $company->status->value)
<div x-data="{ ask: null }" class="space-y-2">
    <div class="flex flex-wrap gap-2">
        @if (in_array($s, ['pending', 'rejected', 'suspended']))
            <form method="POST" action="{{ route('admin.companies.review', [$company, 'approve']) }}">@csrf
                <x-ui.button type="submit" size="sm">{{ $s === 'suspended' ? 'Reinstate' : 'Approve' }}</x-ui.button>
            </form>
        @endif
        @if ($s === 'pending')
            <x-ui.button type="button" size="sm" variant="danger" x-on:click="ask = ask === 'reject' ? null : 'reject'">Reject</x-ui.button>
        @endif
        @if ($s === 'approved')
            <x-ui.button type="button" size="sm" variant="outline" x-on:click="ask = ask === 'suspend' ? null : 'suspend'">Suspend</x-ui.button>
        @endif
    </div>
    @foreach (['reject' => 'Reason shown to the company', 'suspend' => 'Reason for suspending'] as $act => $placeholder)
        <form x-show="ask === '{{ $act }}'" x-cloak method="POST" action="{{ route('admin.companies.review', [$company, $act]) }}" class="flex gap-2">@csrf
            <input name="note" required maxlength="500" placeholder="{{ $placeholder }}" class="min-w-0 flex-1 rounded-lg border border-line bg-canvas px-3 py-1.5 text-sm text-fg outline-none focus:border-brand">
            <x-ui.button type="submit" size="sm" :variant="$act === 'reject' ? 'danger' : 'outline'">Confirm</x-ui.button>
        </form>
    @endforeach
    @error('note')<p class="text-xs text-bad">{{ $message }}</p>@enderror
</div>
