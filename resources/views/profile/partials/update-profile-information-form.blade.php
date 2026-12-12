<form id="send-verification" method="POST" action="{{ route('verification.send') }}">@csrf</form>

<form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
    @csrf
    @method('PATCH')

    <x-ui.field label="Name" name="name" required>
        <x-ui.input name="name" icon="user" :value="old('name', $user->name)" required autofocus autocomplete="name" />
    </x-ui.field>

    <x-ui.field label="Email" name="email" required>
        <x-ui.input name="email" type="email" icon="inbox" :value="old('email', $user->email)" required autocomplete="username" />
    </x-ui.field>

    <x-ui.field label="Phone" name="phone">
        <x-ui.input name="phone" type="tel" icon="phone" :value="old('phone', $user->phone)" autocomplete="tel" />
    </x-ui.field>

    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
        <x-ui.alert type="warning">
            Your email address is unverified.
            <button form="send-verification" class="font-bold text-brand underline-offset-4 hover:underline">Resend verification email</button>
            @if (session('status') === 'verification-link-sent')
                <p class="mt-1 font-semibold text-ok">A new verification link has been sent.</p>
            @endif
        </x-ui.alert>
    @endif

    <div class="flex items-center gap-4">
        <x-ui.button type="submit" icon="check">Save changes</x-ui.button>
        @if (session('status') === 'profile-updated')
            <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm font-semibold text-ok">Saved.</p>
        @endif
    </div>
</form>
