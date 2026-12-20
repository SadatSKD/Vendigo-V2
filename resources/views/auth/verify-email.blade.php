<x-guest-layout title="Verify email" heading="Check your inbox" subtitle="We sent a verification link to your email. Click it to finish setting up your account.">
    @if (session('status') == 'verification-link-sent')
        <x-ui.alert type="success" class="mb-6">A new verification link has been sent to your email address.</x-ui.alert>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row">
        <form method="POST" action="{{ route('verification.send') }}" class="flex-1">
            @csrf
            <x-ui.button type="submit" size="lg" class="w-full">Resend email</x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="flex-1">
            @csrf
            <x-ui.button type="submit" variant="secondary" size="lg" class="w-full">Log out</x-ui.button>
        </form>
    </div>
</x-guest-layout>
