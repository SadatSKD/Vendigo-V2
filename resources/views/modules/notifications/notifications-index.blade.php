<x-app-layout title="Notifications" :crumbs="['Notifications']">
    <x-ui.page-header title="Notifications" :subtitle="$unreadCount.' unread notification(s)'">
        @if ($unreadCount)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <x-ui.button type="submit" variant="secondary">Mark all as read</x-ui.button>
            </form>
        @endif
    </x-ui.page-header>

    @if (session('status'))
        <p role="status" class="mb-4 rounded-xl border border-line p-3 text-brand">{{ session('status') }}</p>
    @endif

    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Notification status">
        @foreach (['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $value => $label)
            <a href="{{ route('notifications.index', ['status' => $value]) }}"
                @class(['rounded-xl border border-line px-4 py-2 text-sm font-bold', 'bg-brand text-brand-ink' => $status === $value])
                @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <x-ui.card :flush="true">
        @forelse ($notifications as $notification)
            <article class="flex flex-wrap items-start gap-3 border-b border-line px-5 py-4 {{ $notification->read_at ? '' : 'bg-brand/5' }}">
                <span class="mt-1 grid size-9 shrink-0 place-items-center rounded-xl border border-line text-brand"><x-ui.icon name="bell" :size="4" /></span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-bold break-words">{{ $notification->data['title'] ?? 'Notification' }}</h2>
                        <span class="text-xs font-bold {{ $notification->read_at ? 'text-muted' : 'text-brand' }}">{{ $notification->read_at ? 'Read' : 'Unread' }}</span>
                    </div>
                    <p class="mt-1 break-words text-sm text-muted">{{ $notification->data['body'] ?? '' }}</p>
                    <time datetime="{{ $notification->created_at->toIso8601String() }}" class="mt-2 block text-xs text-subtle">{{ $notification->created_at->format('d M Y, H:i') }}</time>
                    @php($target = $notification->data['url'] ?? null)
                    @if (is_string($target) && (str_starts_with($target, url('/').'/') || (str_starts_with($target, '/') && ! str_starts_with($target, '//') && ! str_contains($target, chr(92)))))
                        <a class="mt-2 inline-block text-sm font-bold text-brand hover:underline" href="{{ $target }}">Open details</a>
                    @endif
                </div>
                <form method="POST" action="{{ route($notification->read_at ? 'notifications.unread' : 'notifications.read', $notification->id) }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" size="sm">{{ $notification->read_at ? 'Mark unread' : 'Mark read' }}</x-ui.button>
                </form>
            </article>
        @empty
            <p class="p-8 text-center text-sm text-muted">No notifications for this filter.</p>
        @endforelse
    </x-ui.card>

    <div class="mt-4">{{ $notifications->links() }}</div>
</x-app-layout>
