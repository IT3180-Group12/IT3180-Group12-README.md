<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout
        heading="Address"
        subheading="Manage your delivery addresses"
    >
    <form wire:submit="saveAddress" class="mb-6 space-y-4">
        <flux:input wire:model="recipientName" label="Recipient name" required />
        <flux:input wire:model="phone" label="Phone number" type="tel" required />
        <flux:input wire:model="province" label="City" required />
        <flux:input wire:model="district" label="District(Optional)" />
        <flux:input wire:model="ward" label="Ward/Commune" required />
        <flux:input wire:model="street" label="Street Address" required />

        <div class="flex flex-wrap gap-2">
            <flux:button type="submit" variant="primary">
                {{ $editingAddressId === null ? 'Add address' : 'Save changes' }}
            </flux:button>

            @if ($editingAddressId !== null)
                <flux:button type="button" wire:click="cancelEdit">
                    Cancel
                </flux:button>
            @endif
        </div>
    </form>
        <ul class="space-y-3">
          @forelse ($addresses as $address)
            <li wire:key="address-{{ $address->id }}"
            class="rounded-lg border border-zinc-300 p-4 dark:border-zinc-700">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <p class="font-semibold">{{ $address->recipient_name }}</p>

                @if ($address->is_default)
                    <flux:badge size="sm">Default</flux:badge>
                @endif
                </div>

                <div class="mt-2 space-y-1 text-sm">
                    <p>
                        <span class="font-medium">Phone:</span>
                    {{ $address->phone }}
                    </p>
                    <p class="wrap-break-word">
                        <span class="font-medium">Address:</span>
                    {{ collect([$address->street, $address->ward, $address->district, $address->province])
                        ->filter(fn ($part) => filled($part))
                        ->implode(', ') }}
                    </p>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">

                    <flux:button
                        type="button"
                        size="sm"
                        wire:click="editAddress({{ $address->id }})"
                    >
                        Edit
                        
                    </flux:button>
                    @if(! $address->is_default)
                    <flux:button
                            type="button"
                            size="sm"
                            wire:click="setDefaultAddress({{ $address->id }})"
                        >
                            Set as default
                    </flux:button>
                    @endif

                    <flux:button
                        type="button"
                        size="sm"
                        variant="danger"
                        wire:click="deleteAddress({{ $address->id }})"
                        wire:confirm="Delete this delivery address?"
                        :disabled="$editingAddressId === $address->id"
                    >
                        Delete
                    </flux:button>
                </div>
            </li>
            @empty
            <li class="text-sm text-zinc-600 dark:text-zinc-400">
            You haven't added any delivery addresses yet.
            </li>
             @endforelse
        </ul>
    </x-settings.layout>
</section>