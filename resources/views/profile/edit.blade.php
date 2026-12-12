<x-app-layout title="My profile" :crumbs="['My profile']">
    <x-ui.page-header eyebrow="Account" title="My profile" subtitle="Your details, password and account." />

    <div class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-6">
            <x-ui.card title="Profile information" subtitle="Your name and email address.">
                @include('profile.partials.update-profile-information-form')
            </x-ui.card>

            <x-ui.card title="Update password" subtitle="Use a long, random password to stay secure.">
                @include('profile.partials.update-password-form')
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <div class="flex items-center gap-4">
                    <x-ui.avatar :name="auth()->user()->name" size="lg" />
                    <div class="min-w-0">
                        <p class="truncate font-display text-lg font-extrabold uppercase italic">{{ auth()->user()->name }}</p>
                        <x-ui.badge :status="auth()->user()->role" class="mt-1" />
                        @if (auth()->user()->user_code)
                            <p class="mt-2 font-mono text-xs text-muted">ID {{ auth()->user()->user_code }}</p>
                        @endif
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Delete account" subtitle="Permanently removes your account and data.">
                @include('profile.partials.delete-user-form')
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
