<x-guest-layout title="Create account" heading="Join Vendigo" subtitle="Find machines near you and apply to run one, or register your company as a supplier.">
    {{-- Two public sign-up types. Operators cannot sign up: their company invites them (see OperatorInvitation). --}}
    <div x-data="{ type: '{{ old('account_type', request('type') === 'replenisher' ? 'replenisher' : 'user') }}' }">
        <div class="mb-6 grid grid-cols-2 gap-1 rounded-2xl border border-line bg-surface p-1" role="tablist" aria-label="Account type">
            @foreach (['user' => 'User', 'replenisher' => 'VendPartner'] as $key => $label)
                <button type="button" role="tab" x-on:click="type = '{{ $key }}'" :aria-selected="type === '{{ $key }}'"
                        :class="type === '{{ $key }}' ? 'bg-brand text-brand-ink shadow-glow' : 'text-muted hover:text-fg'"
                        class="rounded-xl px-2 py-2.5 font-display text-xs font-extrabold uppercase italic tracking-wide transition">{{ $label }}</button>
            @endforeach
        </div>

        <p x-show="type === 'user'" class="mb-6 text-sm text-muted">For anyone who wants to browse the map, report a problem, or apply to host a machine.</p>
        <p x-show="type === 'replenisher'" x-cloak class="mb-6 text-sm text-muted">For suppliers such as PRAN or Akij that stock and run machines. Vendigo reviews every company before it can sign in to its dashboard.</p>

        <form method="POST" action="{{ route('register') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="account_type" :value="type">

            <div x-show="type === 'replenisher'" x-cloak class="space-y-5 rounded-2xl border border-line bg-surface/60 p-4">
                <p class="font-display text-xs font-extrabold uppercase italic tracking-wider text-brand">Company details</p>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field label="Company name" name="company_name" required>
                        <x-ui.input name="company_name" icon="building" :value="old('company_name')" x-bind:required="type === 'replenisher'" autocomplete="organization" />
                    </x-ui.field>
                    <x-ui.field label="Brand" name="brand" hint="Shown to customers. Defaults to the company name.">
                        <x-ui.input name="brand" :value="old('brand')" />
                    </x-ui.field>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field label="Trade licence no." name="trade_license_no" required>
                        <x-ui.input name="trade_license_no" :value="old('trade_license_no')" x-bind:required="type === 'replenisher'" />
                    </x-ui.field>
                    <x-ui.field label="TIN" name="tin" required>
                        <x-ui.input name="tin" :value="old('tin')" x-bind:required="type === 'replenisher'" inputmode="numeric" />
                    </x-ui.field>
                </div>

                <x-ui.field label="Company address" name="company_address" required>
                    <x-ui.input name="company_address" icon="pin" :value="old('company_address')" x-bind:required="type === 'replenisher'" autocomplete="street-address" />
                </x-ui.field>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field label="Company phone" name="company_phone" required>
                        <x-ui.input name="company_phone" type="tel" icon="phone" :value="old('company_phone')" x-bind:required="type === 'replenisher'" />
                    </x-ui.field>
                    <x-ui.field label="Company email" name="company_email" hint="Defaults to your email below.">
                        <x-ui.input name="company_email" type="email" icon="inbox" :value="old('company_email')" />
                    </x-ui.field>
                </div>

                <p class="font-display text-xs font-extrabold uppercase italic tracking-wider text-brand">Account owner</p>
            </div>

            <x-ui.field label="Full name" name="name" required>
                <x-ui.input name="name" icon="user" :value="old('name')" required autocomplete="name" />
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

            <x-ui.button type="submit" size="lg" class="w-full" iconRight="chevron-right">
                <span x-text="type === 'replenisher' ? 'Submit company for approval' : 'Create account'">Create account</span>
            </x-ui.button>
        </form>
    </div>

    <p class="mt-8 border-t border-line pt-6 text-sm text-muted">Already registered? <a href="{{ route('login') }}" class="font-bold text-brand hover:underline">Log in</a>. Relay Agents can't sign up: your company sends you an ID by email.</p>
</x-guest-layout>
