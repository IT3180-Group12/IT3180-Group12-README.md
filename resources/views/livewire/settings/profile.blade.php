<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    @php
        $user = auth()->user();
        $avatarUrl = $avatar?->isPreviewable()
            ? $avatar->temporaryUrl()
            : ($user->avatar ? asset('storage/'.$user->avatar) : null);
    @endphp

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name, phone number and profile photo')">
        {{-- Profile photo --}}
        <div class="my-6 w-full space-y-4">
            <flux:heading size="lg">{{ __('Profile photo') }}</flux:heading>

            <div class="flex items-center gap-4">
                <flux:avatar size="xl" circle :src="$avatarUrl" :initials="$user->initials()" />

                <div class="w-full space-y-2">
                    <flux:input wire:model="avatar" type="file" accept="image/jpeg,image/png,image/webp" />
                    <flux:text size="sm">{{ __('JPG, PNG or WebP, up to 2 MB.') }}</flux:text>

                    <div class="flex items-center gap-2">
                        <flux:button wire:click="saveAvatar" variant="primary" size="sm" :disabled="! $avatar">
                            {{ __('Upload photo') }}
                        </flux:button>

                        @if ($user->avatar)
                            <flux:button wire:click="removeAvatar" variant="ghost" size="sm">
                                {{ __('Remove photo') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <flux:separator />

        {{-- Personal information --}}
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input :label="__('Email')" type="email" :value="$user->email" disabled />
                <flux:text size="sm" class="mt-1">{{ __('Your email address cannot be changed.') }}</flux:text>
            </div>

            <flux:input wire:model="phone" :label="__('Phone number')" type="tel" inputmode="numeric"
                placeholder="0912345678" autocomplete="tel" />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>