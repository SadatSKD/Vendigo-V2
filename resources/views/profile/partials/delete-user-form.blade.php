<p class="mb-4 text-sm text-muted">Once your account is deleted, all of its resources and data are permanently removed. This cannot be undone.</p>

<x-ui.button variant="danger" icon="trash" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">Delete account</x-ui.button>

<x-ui.modal name="confirm-user-deletion" title="Delete your account?" :show="$errors->userDeletion->isNotEmpty()">
    <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-5">
        @csrf
        @method('DELETE')

        <p class="text-sm text-muted">Enter your password to confirm you want to permanently delete your account.</p>

        <x-ui.field label="Password" name="password" bag="userDeletion">
            <x-ui.input name="password" type="password" icon="lock" bag="userDeletion" placeholder="Password" />
        </x-ui.field>

        <div class="flex gap-3">
            <x-ui.button variant="secondary" class="flex-1" x-on:click.prevent="$dispatch('close-modal', 'confirm-user-deletion')">Cancel</x-ui.button>
            <x-ui.button type="submit" variant="danger" class="flex-1">Delete account</x-ui.button>
        </div>
    </form>
</x-ui.modal>
