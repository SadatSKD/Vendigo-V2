<form method="POST" action="{{ route('password.update') }}" class="space-y-5">
    @csrf
    @method('PUT')

    <x-ui.field label="Current password" name="current_password" bag="updatePassword">
        <x-ui.input name="current_password" type="password" icon="lock" bag="updatePassword" autocomplete="current-password" />
    </x-ui.field>
    <div class="grid gap-5 sm:grid-cols-2">
        <x-ui.field label="New password" name="password" bag="updatePassword">
            <x-ui.input name="password" type="password" icon="lock" bag="updatePassword" autocomplete="new-password" />
        </x-ui.field>
        <x-ui.field label="Confirm password" name="password_confirmation" bag="updatePassword">
            <x-ui.input name="password_confirmation" type="password" icon="lock" bag="updatePassword" autocomplete="new-password" />
        </x-ui.field>
    </div>

    <div class="flex items-center gap-4">
        <x-ui.button type="submit" icon="check">Update password</x-ui.button>
        @if (session('status') === 'password-updated')
            <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm font-semibold text-ok">Saved.</p>
        @endif
    </div>
</form>
