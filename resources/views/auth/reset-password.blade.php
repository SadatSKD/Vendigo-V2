<x-guest-layout title="Choose new password" heading="Choose a new password" subtitle="Pick something you don't use anywhere else.">
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-ui.field label="Email" name="email" required>
            <x-ui.input name="email" type="email" icon="inbox" :value="old('email', $request->email)" required autofocus autocomplete="username" />
        </x-ui.field>
        <x-ui.field label="New password" name="password" required>
            <x-ui.input name="password" type="password" icon="lock" required autocomplete="new-password" />
        </x-ui.field>
        <x-ui.field label="Confirm password" name="password_confirmation" required>
            <x-ui.input name="password_confirmation" type="password" icon="lock" required autocomplete="new-password" />
        </x-ui.field>

        <x-ui.button type="submit" size="lg" class="w-full">Reset password</x-ui.button>
    </form>
</x-guest-layout>
