@props([
    'methods' => null,
    'selected' => null,
    'name' => 'payment_method',
    'wireModel' => null,
    'errorKey' => 'payment_method',
    'showLegend' => false,
])

@php
    $availableMethods = is_array($methods)
        ? $methods
        : app(\App\Services\PaymentService::class)->availableMethods();

    $fallbackSelected = is_string($selected) && $selected !== ''
        ? $selected
        : \App\Models\Order::PAYMENT_COD;

    $rawSelected = old($name, $fallbackSelected);
    $allowedCodes = array_column($availableMethods, 'code');
    $currentSelected = is_string($rawSelected) && in_array($rawSelected, $allowedCodes, true)
        ? $rawSelected
        : ($allowedCodes[0] ?? \App\Models\Order::PAYMENT_COD);
@endphp

<fieldset
    {{ $attributes->class(['space-y-3']) }}
    x-data="{ selected: @js($currentSelected) }"
>
    <legend class="{{ $showLegend ? 'text-base font-semibold text-ink' : 'sr-only' }}">
        {{ __('Payment method') }}
    </legend>

    <div class="space-y-3">
        @foreach ($availableMethods as $method)
            @php
                $code = $method['code'];
                $inputId = $name.'-'.$code;
                $isChecked = $currentSelected === $code;
            @endphp

            <label
                for="{{ $inputId }}"
                :class="selected === '{{ $code }}' ? 'border-navy bg-navy-soft/40' : 'border-line bg-paper hover:border-navy/60'"
                class="flex cursor-pointer items-start gap-3.5 rounded-[0.625rem] border p-4 transition focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-navy"
            >
                <span class="mt-0.5 flex h-5 items-center">
                    <input
                        id="{{ $inputId }}"
                        type="radio"
                        name="{{ $name }}"
                        value="{{ $code }}"
                        @if (is_string($wireModel) && $wireModel !== '')
                            wire:model.live="{{ $wireModel }}"
                        @endif
                        x-model="selected"
                        @checked($isChecked)
                        class="size-4 border-line text-navy focus:ring-navy"
                    >
                </span>

                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-ink">
                            {{ $method['label'] }}
                        </span>

                        @if ($method['badge'] !== '')
                            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[0.6875rem] font-medium {{ $method['is_default'] ? 'bg-navy-soft text-navy' : 'bg-brand-soft text-ink' }}">
                                {{ $method['badge'] }}
                            </span>
                        @endif
                    </span>

                    <span class="mt-1 block text-xs leading-relaxed text-ink-muted">
                        {{ $method['description'] }}
                    </span>

                    @if (is_string($method['note']) && $method['note'] !== '')
                        <span
                            x-cloak
                            x-show="selected === '{{ $code }}'"
                            class="mt-2.5 block rounded-md border border-line bg-surface px-3 py-2 text-xs text-ink"
                        >
                            {{ $method['note'] }}
                        </span>
                    @endif
                </span>
            </label>
        @endforeach
    </div>

    @if (isset($errors) && $errors->has($errorKey))
        <p class="flex items-center gap-1 text-xs text-danger" role="alert">
            <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>{{ $errors->first($errorKey) }}</span>
        </p>
    @endif
</fieldset>
