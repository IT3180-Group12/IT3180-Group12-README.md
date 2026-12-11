@extends('layouts.shop')

@section('content')
    <div
        class="mx-auto max-w-5xl pb-24 lg:pb-0"
        x-data="{
            submitting: false,
            hasAddress: @js($selectedAddressId !== null),
            noteLength: @js(mb_strlen((string) old('note', ''))),
            maxNote: 500
        }"
        x-on:checkout-address-selected.window="hasAddress = Boolean($event.detail.addressId)"
    >
        <x-checkout.stepper :activeStep="2" />

        <div class="mb-6">
            <nav aria-label="{{ __('Breadcrumb') }}" class="mb-2 text-xs text-ink-muted">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li>
                        <a href="{{ route('home') }}" class="hover:text-ink hover:underline">{{ __('Home') }}</a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a href="{{ route('cart.index') }}" class="hover:text-ink hover:underline">{{ __('Cart') }}</a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li class="font-medium text-ink" aria-current="page">{{ __('Checkout') }}</li>
                </ol>
            </nav>

            <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-[2rem] sm:leading-tight">
                {{ __('Checkout') }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ __('Verify your shipping address, choose a payment method, and confirm your order.') }}
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-[0.625rem] border border-danger/40 bg-surface p-4" role="alert">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 size-5 shrink-0 text-danger" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <div class="space-y-1.5">
                        <h2 class="text-sm font-semibold text-danger">
                            {{ __('Unable to complete order') }}
                        </h2>
                        <ul class="list-inside list-disc space-y-0.5 text-xs text-ink">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        @if ($errors->has('order'))
                            <p class="pt-1 text-xs">
                                <a href="{{ route('cart.index') }}" class="font-medium text-navy underline hover:no-underline">
                                    {{ __('Back to cart to edit') }}
                                </a>
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <form
            id="checkout-form"
            action="{{ route('orders.store') }}"
            method="POST"
            x-on:submit="if (submitting || !hasAddress) { $event.preventDefault(); return; } submitting = true"
        >
            @csrf
            <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
            @foreach ($selectedCoverIds ?? [] as $selectedCoverId)
                <input type="hidden" name="selected_cover_ids[]" value="{{ $selectedCoverId }}">
            @endforeach

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
                {{-- Cột trái: Địa chỉ, Phương thức thanh toán, Ghi chú --}}
                <div class="space-y-6 lg:col-span-7">
                    {{-- Khối 1: Địa chỉ nhận hàng --}}
                    <section
                        aria-labelledby="checkout-address-heading"
                        class="rounded-[0.625rem] border border-line bg-surface p-5 sm:p-6"
                    >
                        <div class="mb-4 flex items-center gap-2.5 border-b border-line pb-3">
                            <span class="flex size-6 items-center justify-center rounded-full bg-navy-soft text-xs font-semibold text-navy">
                                1
                            </span>
                            <h2 id="checkout-address-heading" class="text-base font-semibold text-ink">
                                {{ __('Shipping address') }}
                            </h2>
                        </div>

                        <livewire:checkout.address-selector :initial-address-id="$selectedAddressId" />

                        @error('address_id')
                            <p class="mt-2.5 flex items-center gap-1 text-xs text-danger">
                                <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                </svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </section>

                    {{-- Khối 2: Phương thức thanh toán --}}
                    <section
                        aria-labelledby="checkout-payment-heading"
                        class="rounded-[0.625rem] border border-line bg-surface p-5 sm:p-6"
                    >
                        <div class="mb-4 flex items-center gap-2.5 border-b border-line pb-3">
                            <span class="flex size-6 items-center justify-center rounded-full bg-navy-soft text-xs font-semibold text-navy">
                                2
                            </span>
                            <h2 id="checkout-payment-heading" class="text-base font-semibold text-ink">
                                {{ __('Payment method') }}
                            </h2>
                        </div>

                        <x-checkout.payment-methods :selected="old('payment_method', \App\Models\Order::PAYMENT_COD)" />
                    </section>

                    {{-- Khối 3: Ghi chú đơn hàng --}}
                    <section
                        aria-labelledby="checkout-note-heading"
                        class="rounded-[0.625rem] border border-line bg-surface p-5 sm:p-6"
                    >
                        <div class="mb-4 flex items-center gap-2.5 border-b border-line pb-3">
                            <span class="flex size-6 items-center justify-center rounded-full bg-navy-soft text-xs font-semibold text-navy">
                                3
                            </span>
                            <h2 id="checkout-note-heading" class="text-base font-semibold text-ink">
                                {{ __('Order note') }}
                            </h2>
                        </div>

                        <div>
                            <label for="checkout-note" class="mb-1.5 block text-xs font-medium text-ink-muted">
                                {{ __('Note for seller or courier (optional)') }}
                            </label>
                            <textarea
                                id="checkout-note"
                                name="note"
                                rows="3"
                                maxlength="500"
                                x-on:input="noteLength = $event.target.value.length"
                                placeholder="{{ __('e.g. Deliver during office hours, call before arriving...') }}"
                                class="w-full rounded-md border border-ink-muted/60 bg-paper p-3 text-sm text-ink placeholder:text-ink-muted/70 focus:border-navy focus:outline-none"
                            >{{ old('note') }}</textarea>

                            <div class="mt-1.5 flex items-center justify-between gap-2 text-xs">
                                <span class="text-ink-muted">{{ __('Maximum 500 characters.') }}</span>
                                <span
                                    :class="noteLength > maxNote ? 'font-semibold text-danger' : 'text-ink-muted'"
                                    class="font-mono tabular-nums"
                                >
                                    <span x-text="noteLength">0</span>/500
                                </span>
                            </div>

                            @error('note')
                                <p class="mt-1.5 flex items-center gap-1 text-xs text-danger">
                                    <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                    </svg>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </section>
                </div>

                {{-- Cột phải: Tóm tắt đơn hàng & nút Đặt hàng (Desktop) --}}
                <div class="space-y-4 lg:sticky lg:top-6 lg:col-span-5">
                    <x-checkout.order-summary
                        :items="$cart['items']"
                        :subtotal="$cart['subtotal']"
                        :shipping-fee="$shippingFee"
                        :total="$total"
                    />

                    <div class="hidden space-y-2.5 lg:block">
                        <button
                            type="submit"
                            :disabled="submitting || !hasAddress"
                            class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-[0.625rem] bg-brand px-5 py-3 text-sm font-semibold text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                        >
                            <template x-if="!submitting">
                                <span>{{ __('Place order') }}</span>
                            </template>
                            <template x-if="submitting">
                                <span class="inline-flex items-center gap-2">
                                    <svg class="size-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    {{ __('Processing...') }}
                                </span>
                            </template>
                        </button>

                        <p x-cloak x-show="!hasAddress" class="text-center text-xs text-warning">
                            {{ __('Please save or select a shipping address before placing your order.') }}
                        </p>

                        <div class="text-center">
                            <a
                                href="{{ route('cart.index') }}"
                                class="text-xs font-medium text-ink-muted hover:text-ink hover:underline"
                            >
                                {{ __('Back to cart') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Thanh đặt hàng cố định phía dưới màn hình Mobile / Tablet (< 1024px) --}}
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-paper/95 px-4 py-3 backdrop-blur-md lg:hidden">
                <div class="mx-auto flex max-w-xl items-center justify-between gap-4">
                    <div>
                        <span class="block text-[0.6875rem] font-medium text-ink-muted">{{ __('Total payment') }}</span>
                        <span class="text-lg font-bold tabular-nums text-navy">
                            {{ number_format((int) $total, 0, ',', '.') }} đ
                        </span>
                    </div>

                    <button
                        type="submit"
                        :disabled="submitting || !hasAddress"
                        class="cursor-pointer rounded-[0.625rem] bg-brand px-6 py-2.5 text-sm font-semibold text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        <span x-show="!submitting">{{ __('Place order') }}</span>
                        <span x-cloak x-show="submitting">{{ __('Processing...') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
