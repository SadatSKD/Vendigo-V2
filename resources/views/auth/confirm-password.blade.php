<x-guest-layout title="Confirm password" heading="Confirm it's you" subtitle="This is a secure area. Please confirm your password to continue.">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <x-ui.field label="Password" name="password" required>
            <x-ui.input name="password" type="password" icon="lock" required autofocus autocomplete="current-password" />
        </x-ui.field>
        <x-ui.button type="submit" size="lg" class="w-full">Confirm</x-ui.button>
    </form>
</x-guest-layout>
