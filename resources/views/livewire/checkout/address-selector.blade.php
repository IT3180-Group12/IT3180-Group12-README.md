<div class="space-y-4">
    <input type="hidden" name="address_id" value="{{ $selectedAddressId ?? '' }}">

    @if ($statusMessage)
        <div
            role="status"
            class="flex items-center gap-2 rounded-md border border-success/40 bg-paper px-3 py-2.5 text-xs font-medium text-success"
        >
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
            <span>{{ $statusMessage }}</span>
        </div>
    @endif

    @if ($addresses->isNotEmpty())
        <div class="space-y-3" role="radiogroup" aria-label="{{ __('Select shipping address') }}">
            @foreach ($visibleAddresses as $address)
                @php
                    $isSelected = $selectedAddressId === $address->id;
                    $fullAddress = collect([
                        $address->street,
                        $address->ward,
                        $address->district,
                        $address->province,
                    ])->filter(fn (?string $part): bool => filled($part))->implode(', ');
                @endphp

                <label
                    wire:key="checkout-address-{{ $address->id }}"
                    wire:click="selectAddress({{ $address->id }})"
                    class="flex cursor-pointer items-start gap-3.5 rounded-[0.625rem] border p-4 transition focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-navy {{ $isSelected ? 'border-navy bg-navy-soft/40' : 'border-line bg-paper hover:border-navy/60' }}"
                >
                    <span class="mt-0.5 flex h-5 items-center">
                        <input
                            type="radio"
                            name="_selected_address_radio"
                            value="{{ $address->id }}"
                            @checked($isSelected)
                            class="size-4 border-line text-navy focus:ring-navy"
                        >
                    </span>

                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-ink">{{ $address->recipient_name }}</span>
                            <span class="font-mono text-xs text-ink-muted">{{ $address->phone }}</span>
                            @if ($address->is_default)
                                <span class="inline-flex items-center rounded-md bg-brand-soft px-2 py-0.5 text-[0.6875rem] font-medium text-ink">
                                    {{ __('Default') }}
                                </span>
                            @endif
                        </span>

                        <span class="mt-1 block text-xs leading-relaxed text-ink-muted">
                            {{ $fullAddress }}
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <button
                type="button"
                wire:click="toggleCreateForm"
                class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-navy hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                @if ($showCreateForm)
                    <span>{{ __('Close new address form') }}</span>
                @else
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ __('Add new address') }}</span>
                @endif
            </button>

            @if ($addresses->count() > 3)
                <button
                    type="button"
                    wire:click="toggleShowAll"
                    class="cursor-pointer text-xs font-medium text-ink-muted hover:text-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    @if ($hiddenCount > 0)
                        {{ trans_choice('View all (:count address)|View all (:count addresses)', $addresses->count(), ['count' => $addresses->count()]) }}
                    @else
                        {{ __('Show fewer addresses') }}
                    @endif
                </button>
            @endif
        </div>
    @else
        <p class="text-xs text-ink-muted">
            {{ __('You do not have a shipping address yet. Add one below to continue.') }}
        </p>
    @endif

    @if ($showCreateForm || $addresses->isEmpty())
        <div class="rounded-[0.625rem] border border-line bg-paper p-4 sm:p-5">
            <h3 class="mb-4 text-sm font-semibold text-ink">
                {{ __('Add new shipping address') }}
            </h3>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="checkout-recipient-name" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        {{ __('Recipient full name') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="checkout-recipient-name"
                        type="text"
                        wire:model="recipientName"
                        placeholder="{{ __('e.g. Nguyen Van An') }}"
                        class="w-full rounded-md border border-ink-muted/60 bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-navy focus:outline-none"
                    >
                    @error('recipientName')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="checkout-phone" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        {{ __('Phone number') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="checkout-phone"
                        type="tel"
                        wire:model="phone"
                        placeholder="{{ __('e.g. 0912345678') }}"
                        class="w-full rounded-md border border-ink-muted/60 bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:font-sans placeholder:text-ink-muted/70 focus:border-navy focus:outline-none"
                    >
                    @error('phone')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="checkout-province" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        {{ __('Province / City') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="checkout-province"
                        type="text"
                        wire:model="province"
                        placeholder="{{ __('e.g. Hanoi') }}"
                        class="w-full rounded-md border border-ink-muted/60 bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-navy focus:outline-none"
                    >
                    @error('province')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="checkout-district" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        {{ __('District (optional)') }}
                    </label>
                    <input
                        id="checkout-district"
                        type="text"
                        wire:model="district"
                        placeholder="{{ __('e.g. Hai Ba Trung') }}"
                        class="w-full rounded-md border border-ink-muted/60 bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-navy focus:outline-none"
                    >
                    @error('district')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="checkout-ward" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        {{ __('Ward') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="checkout-ward"
                        type="text"
                        wire:model="ward"
                        placeholder="{{ __('e.g. Bach Khoa Ward') }}"
                        class="w-full rounded-md border border-ink-muted/60 bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-navy focus:outline-none"
                    >
                    @error('ward')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="checkout-street" class="mb-1.5 block text-xs font-medium text-ink-muted">
                        {{ __('Street address') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        id="checkout-street"
                        type="text"
                        wire:model="street"
                        placeholder="{{ __('e.g. 1 Dai Co Viet') }}"
                        class="w-full rounded-md border border-ink-muted/60 bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-navy focus:outline-none"
                    >
                    @error('street')
                        <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-end gap-2.5">
                @if ($addresses->isNotEmpty())
                    <button
                        type="button"
                        wire:click="toggleCreateForm"
                        class="cursor-pointer rounded-[0.625rem] border border-line bg-surface px-4 py-2 text-xs font-medium text-ink transition hover:border-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        {{ __('Cancel') }}
                    </button>
                @endif

                <button
                    type="button"
                    wire:click="saveNewAddress"
                    wire:loading.attr="disabled"
                    wire:target="saveNewAddress"
                    class="cursor-pointer rounded-[0.625rem] border border-navy bg-navy-soft px-4 py-2 text-xs font-semibold text-navy transition hover:bg-navy hover:text-paper disabled:cursor-not-allowed disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    <span wire:loading.remove wire:target="saveNewAddress">{{ __('Save this address') }}</span>
                    <span wire:loading wire:target="saveNewAddress">{{ __('Saving...') }}</span>
                </button>
            </div>
        </div>
    @endif
</div>
