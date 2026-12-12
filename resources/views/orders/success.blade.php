@extends('layouts.shop')

@section('content')
    <div class="mx-auto max-w-4xl">
        <x-checkout.stepper :activeStep="3" />

        {{-- Khối xác nhận đặt hàng thành công --}}
        <section class="mb-6 rounded-[0.625rem] border border-line bg-surface p-6 text-center sm:p-8">
            <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full border border-success/40 bg-paper text-success">
                <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-[2rem] sm:leading-tight">
                {{ __('Order placed successfully') }}
            </h1>
            <p class="mx-auto mt-2 max-w-lg text-sm text-ink-muted">
                {{ __('Thank you for ordering at README.md. Your order has been recorded and is awaiting confirmation.') }}
            </p>

            <div
                class="mt-5 inline-flex flex-wrap items-center justify-center gap-2.5 rounded-[0.625rem] border border-line bg-paper px-4 py-2.5 text-sm"
                x-data="{
                    copied: false,
                    copyCode(text) {
                        if (navigator.clipboard && window.isSecureContext && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(text).then(() => {
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            });
                            return;
                        }
                        const el = document.createElement('textarea');
                        el.value = text;
                        el.setAttribute('readonly', '');
                        el.style.position = 'fixed';
                        el.style.opacity = '0';
                        document.body.appendChild(el);
                        el.select();
                        try {
                            document.execCommand('copy');
                            this.copied = true;
                            setTimeout(() => this.copied = false, 2000);
                        } catch (e) {}
                        document.body.removeChild(el);
                    }
                }"
            >
                <span class="text-xs font-medium text-ink-muted">{{ __('Order code:') }}</span>
                <span class="font-mono text-base font-semibold text-ink">{{ $order->code }}</span>
                <button
                    type="button"
                    x-on:click="copyCode(@js($order->code))"
                    class="cursor-pointer rounded-md border border-line bg-surface px-2.5 py-1 text-xs font-medium text-ink transition hover:border-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    <span x-show="!copied">{{ __('Copy') }}</span>
                    <span x-cloak x-show="copied" class="text-success">{{ __('Copied') }}</span>
                </button>
                <span class="inline-flex items-center rounded-md bg-navy-soft px-2 py-0.5 text-xs font-medium text-navy">
                    {{ match ($order->status) {
                        \App\Models\Order::STATUS_PENDING => __('Pending'),
                        \App\Models\Order::STATUS_CONFIRMED => __('Confirmed'),
                        \App\Models\Order::STATUS_SHIPPING => __('Shipping'),
                        \App\Models\Order::STATUS_COMPLETED => __('Completed'),
                        \App\Models\Order::STATUS_CANCELLED => __('Cancelled'),
                        default => __($order->statusLabel()),
                    } }}
                </span>
            </div>

            @if ($order->created_at)
                <p class="mt-3 text-xs text-ink-muted">
                    {{ __('Ordered at: :time', ['time' => $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y')]) }}
                </p>
            @endif
        </section>

        {{-- Hướng dẫn thanh toán COD hoặc mã QR chuyển khoản tĩnh (từ 2.2.2) --}}
        <div class="mb-6">
            <x-orders.payment-instructions :order="$order" :payment="$payment" />
        </div>

        {{-- Thông tin người nhận (snapshot) và Tóm tắt đơn hàng --}}
        <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-2">
            <section
                aria-labelledby="order-recipient-heading"
                class="rounded-[0.625rem] border border-line bg-surface p-5"
            >
                <h2 id="order-recipient-heading" class="border-b border-line pb-3.5 text-base font-semibold text-ink">
                    {{ __('Recipient information') }}
                </h2>

                <dl class="mt-3.5 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-ink-muted">{{ __('Recipient') }}</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $order->recipient_name }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">{{ __('Phone number') }}</dt>
                        <dd class="mt-0.5 font-mono text-ink">{{ $order->phone }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">{{ __('Shipping address') }}</dt>
                        <dd class="mt-0.5 leading-relaxed text-ink">{{ $order->shipping_address }}</dd>
                    </div>

                    @if (filled($order->note))
                        <div class="border-t border-line pt-3">
                            <dt class="text-xs text-ink-muted">{{ __('Order note') }}</dt>
                            <dd class="mt-0.5 text-ink-muted">{{ $order->note }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <div>
                <x-checkout.order-summary
                    :items="$order->items"
                    :subtotal="$order->subtotal"
                    :shipping-fee="$order->shipping_fee"
                    :total="$order->total"
                    :readonly="true"
                />
            </div>
        </div>

        {{-- Nút điều hướng sau đặt hàng --}}
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <a
                href="{{ route('books.index') }}"
                class="rounded-[0.625rem] bg-brand px-6 py-2.5 text-sm font-semibold text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                {{ __('Continue shopping') }}
            </a>

            <a
                href="{{ route('home') }}"
                class="rounded-[0.625rem] border border-line bg-surface px-5 py-2.5 text-sm font-medium text-ink transition hover:border-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                {{ __('Back to home') }}
            </a>
        </div>
    </div>
@endsection
