{{--
    Every destructive action asks first (REQUIREMENTS §9).
    <x-ui.confirm-dialog name="del-{{ $p->id }}" :action="route('company.products.destroy', $p)" method="DELETE"
        title="Delete product?" message="This cannot be undone." confirm="Delete" />
    <x-ui.button variant="danger" x-on:click.prevent="$dispatch('open-modal', 'del-{{ $p->id }}')">Delete</x-ui.button>
--}}
@props(['name', 'action', 'method' => 'POST', 'title' => 'Are you sure?', 'message' => null, 'confirm' => 'Confirm', 'variant' => 'danger'])
<x-ui.modal :name="$name" maxWidth="sm">
    <div class="flex flex-col items-center gap-3 pt-2 text-center">
        <span class="grid size-14 place-items-center rounded-2xl {{ $variant === 'danger' ? 'bg-bad/10 text-bad' : 'bg-brand/10 text-brand' }}">
            <x-ui.icon :name="$variant === 'danger' ? 'alert' : 'info'" :size="6" />
        </span>
        <h2 class="vnd-heading text-xl">{{ $title }}</h2>
        @if ($message)<p class="text-sm text-muted">{{ $message }}</p>@endif
        {{ $slot }}
    </div>
    <form method="POST" action="{{ $action }}" class="mt-6 flex gap-3">
        @csrf
        @if (strtoupper($method) !== 'POST')@method($method)@endif
        <x-ui.button variant="secondary" class="flex-1" x-on:click.prevent="$dispatch('close-modal', '{{ $name }}')">Cancel</x-ui.button>
        <x-ui.button type="submit" :variant="$variant" class="flex-1">{{ $confirm }}</x-ui.button>
    </form>
</x-ui.modal>
