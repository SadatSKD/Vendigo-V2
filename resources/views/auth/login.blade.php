<x-guest-layout title="Log in" heading="Welcome back" subtitle="Log in to see your machines, stock and sales.">
    @if (session('status'))
        <x-ui.alert type="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif

    {{-- Account type tab is posted as `account`; the field is `login` (email or operator ID). --}}
    <div x-data="{ tab: '{{ old('account', 'user') }}' }">
        <div class="mb-6 grid grid-cols-3 gap-1 rounded-2xl border border-line bg-surface p-1" role="tablist" aria-label="Account type">
            @foreach (['user' => 'User', 'replenisher' => 'Vend Partner', 'operator' => 'Relay Agent'] as $key => $label)
                <button type="button" role="tab" x-on:click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-brand text-brand-ink shadow-glow' : 'text-muted hover:text-fg'"
                        class="rounded-xl px-2 py-2.5 font-display text-xs font-extrabold uppercase italic tracking-wide transition">{{ $label }}</button>
            @endforeach
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="account" :value="tab">

            <x-ui.field name="login">
                <x-slot:label><span x-text="tab === 'operator' ? 'Relay Agent ID or email' : 'Email'">Email</span></x-slot:label>
                <x-ui.input name="login" type="text" icon="user" :value="old('login')" required autofocus autocomplete="username" />
            </x-ui.field>

            <x-ui.field label="Password" name="password">
                <x-ui.input name="password" type="password" icon="lock" required autocomplete="current-password" />
            </x-ui.field>

            <div class="flex items-center justify-between gap-4">
                <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-muted">
                    <input id="remember_me" type="checkbox" name="remember" class="rounded">
                    Remember me
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-muted underline-offset-4 hover:text-brand hover:underline">Forgot password?</a>
                @endif
            </div>

            <x-ui.button type="submit" size="lg" class="w-full" iconRight="chevron-right">Log in</x-ui.button>
        </form>

        <div class="mt-8 border-t border-line pt-6 text-sm text-muted">
            <p x-show="tab === 'user'">New here? <a href="{{ route('register') }}" class="font-bold text-brand hover:underline">Create an account</a> to find machines and apply for one.</p>
            <p x-show="tab === 'replenisher'" x-cloak>New company? <a href="{{ route('register', ['type' => 'replenisher']) }}" class="font-bold text-brand hover:underline">Register as a Vend Partner</a>. Vendigo approves each company before it can sign in.</p>
            <p x-show="tab === 'operator'" x-cloak>Relay Agents can't sign up. Your company sends your ID by email, then you set your own password.</p>
        </div>
    </div>
</x-guest-layout>
