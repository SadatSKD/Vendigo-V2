<x-guest-layout title="Forgot password" heading="Reset your password" subtitle="Enter your email and we'll send you a link to choose a new one.">
    @if (session('status'))
        <x-ui.alert type="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-ui.field label="Email" name="email" required>
            <x-ui.input name="email" type="email" icon="inbox" :value="old('email')" required autofocus />
        </x-ui.field>
        <x-ui.button type="submit" size="lg" class="w-full">Email reset link</x-ui.button>
    </form>

    <p class="mt-8 border-t border-line pt-6 text-sm text-muted"><a href="{{ route('login') }}" class="font-bold text-brand hover:underline">Back to log in</a></p>
</x-guest-layout>
