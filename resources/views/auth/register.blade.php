<x-guest-layout title="Create account" heading="Join Vendigo" subtitle="Find machines near you, report problems, or apply to run one.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <x-ui.field label="Full name" name="name" required>
            <x-ui.input name="name" icon="user" :value="old('name')" required autofocus autocomplete="name" />
        </x-ui.field>

        <x-ui.field label="Email" name="email" required>
            <x-ui.input name="email" type="email" icon="inbox" :value="old('email')" required autocomplete="username" />
        </x-ui.field>

        <x-ui.field label="Phone" name="phone" hint="Optional. Used for machine applications and fault follow-ups.">
            <x-ui.input name="phone" type="tel" icon="phone" :value="old('phone')" autocomplete="tel" />
        </x-ui.field>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-ui.field label="Password" name="password" required>
                <x-ui.input name="password" type="password" icon="lock" required autocomplete="new-password" />
            </x-ui.field>
            <x-ui.field label="Confirm password" name="password_confirmation" required>
                <x-ui.input name="password_confirmation" type="password" icon="lock" required autocomplete="new-password" />
            </x-ui.field>
        </div>

        <x-ui.button type="submit" size="lg" class="w-full" iconRight="chevron-right">Create account</x-ui.button>
    </form>

    <p class="mt-8 border-t border-line pt-6 text-sm text-muted">Already registered? <a href="{{ route('login') }}" class="font-bold text-brand hover:underline">Log in</a></p>
</x-guest-layout>
