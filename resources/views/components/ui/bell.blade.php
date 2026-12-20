{{--
    Notification bell with unread count. Skeleton default = static count from the database.
    Member 2 (M2-3) makes it live (Echo) and links the inbox. Keep the component name and markup contract.
--}}
@php
    $count = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
    $href = \Illuminate\Support\Facades\Route::has('notifications.index') ? route('notifications.index') : null;
@endphp
<a @if ($href) href="{{ $href }}" @endif data-notification-bell {{ $attributes->class('relative grid size-10 place-items-center rounded-xl border border-line bg-surface text-muted transition hover:border-brand/50 hover:text-brand') }} aria-label="Notifications">
    <x-ui.icon name="bell" />
    <span data-notification-count @class(['absolute -right-1.5 -top-1.5 grid min-w-5 place-items-center rounded-full bg-bad px-1 text-[10px] font-extrabold text-white ring-2 ring-canvas', 'hidden' => $count === 0])>{{ $count > 99 ? '99+' : $count }}</span>
</a>
