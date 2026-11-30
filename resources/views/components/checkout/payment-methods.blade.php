@props([
    'methods' => null,
    'selected' => null,
    'name' => 'payment_method',
    'wireModel' => null,
    'errorKey' => 'payment_method',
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
        : \App\Models\Order::PAYMENT_COD;
@endphp

<fieldset
    {{ $attributes->class(['space-y-3']) }}
    x-data="{ selected: @js($currentSelected) }"
>
    <legend class="text-base font-semibold text-zinc-900 dark:text-zinc-100">
        Phương thức thanh toán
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
                :class="selected === @js($code)
                    ? 'border-zinc-900 bg-zinc-50 ring-1 ring-zinc-900 dark:border-zinc-100 dark:bg-zinc-800/80 dark:ring-zinc-100'
                    : 'border-zinc-200 bg-white hover:border-zinc-300 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700'"
                class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
            >
                <input
                    id="{{ $inputId }}"
                    type="radio"
                    name="{{ $name }}"
                    value="{{ $code }}"
                    @checked($isChecked)
                    x-model="selected"
                    @if (filled($wireModel))
                        wire:model.live="{{ $wireModel }}"
                    @endif
                    class="mt-1 size-4 shrink-0 cursor-pointer accent-zinc-900 dark:accent-white"
                >

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                            {{ $method['label'] }}
                        </span>
                        <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                            {{ $method['badge'] }}
                        </span>
                    </div>

                    <p class="mt-1 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">
                        {{ $method['description'] }}
                    </p>

                    @if ($method['note'] !== null)
                        <div
                            x-show="selected === @js($code)"
                            x-cloak
                            class="mt-2.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/50 dark:text-amber-200"
                        >
                            {{ $method['note'] }}
                        </div>
                    @endif
                </div>
            </label>
        @endforeach
    </div>

    @if (isset($errors) && $errors->has($errorKey))
        <p role="alert" class="text-sm text-red-600 dark:text-red-400">
            {{ $errors->first($errorKey) }}
        </p>
    @endif
</fieldset>
