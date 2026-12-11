@props([
    'order',
    'payment' => null,
])

@php
    $paymentSummary = $payment ?? app(\App\Services\PaymentService::class)->getOrderPaymentSummary($order);
    $bankTransfer = $paymentSummary['bank_transfer'];

    $paymentStatusBadgeClass = match ($paymentSummary['status']) {
        \App\Models\Order::PAYMENT_STATUS_PAID => 'border-success/40 bg-paper text-success',
        \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'border-line bg-paper text-ink-muted',
        default => 'border-warning/40 bg-paper text-warning',
    };

    $paymentStatusLabel = match ($paymentSummary['status']) {
        \App\Models\Order::PAYMENT_STATUS_PAID => __('Paid'),
        \App\Models\Order::PAYMENT_STATUS_REFUNDED => __('Refunded'),
        default => __('Unpaid'),
    };

    $orderStatusLabel = match ($paymentSummary['order_status']) {
        \App\Models\Order::STATUS_PENDING => __('Pending'),
        \App\Models\Order::STATUS_CONFIRMED => __('Confirmed'),
        \App\Models\Order::STATUS_SHIPPING => __('Shipping'),
        \App\Models\Order::STATUS_COMPLETED => __('Completed'),
        \App\Models\Order::STATUS_CANCELLED => __('Cancelled'),
        default => __($paymentSummary['order_status_label']),
    };

    $methodLabel = match ($paymentSummary['method']) {
        \App\Models\Order::PAYMENT_COD => __('Cash on delivery (COD)'),
        \App\Models\Order::PAYMENT_BANK_QR => __('Bank transfer (QR)'),
        default => __($paymentSummary['method_label']),
    };
@endphp

@if ($paymentSummary['show_bank_qr'] && $bankTransfer !== null)
    <section
        aria-label="{{ __('Bank transfer instructions') }}"
        x-data="{
            copiedKey: null,
            copyTimer: null,
            copyText(key, value) {
                const done = () => {
                    this.copiedKey = key;
                    if (this.copyTimer) clearTimeout(this.copyTimer);
                    this.copyTimer = setTimeout(() => { this.copiedKey = null; }, 2000);
                };
                if (navigator.clipboard && window.isSecureContext && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(value).then(done).catch(() => this.fallbackCopy(value, done));
                } else {
                    this.fallbackCopy(value, done);
                }
            },
            fallbackCopy(value, done) {
                const el = document.createElement('textarea');
                el.value = value;
                el.setAttribute('readonly', '');
                el.style.position = 'fixed';
                el.style.opacity = '0';
                document.body.appendChild(el);
                el.select();
                try {
                    document.execCommand('copy');
                    done();
                } catch (e) {}
                document.body.removeChild(el);
            }
        }"
        {{ $attributes->class(['rounded-[0.625rem] border border-line bg-surface p-5 sm:p-6']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <div>
                <h2 class="text-base font-semibold text-ink sm:text-lg">
                    {{ __('Bank transfer instructions (static QR code)') }}
                </h2>
                <p class="mt-0.5 text-xs text-ink-muted">
                    {{ __('Please transfer the exact amount and use the correct order code so the shop can confirm quickly.') }}
                </p>
            </div>
            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentStatusLabel }}
            </span>
        </div>

        <div class="mt-5 grid gap-6 md:grid-cols-[15rem_1fr]">
            <div class="flex flex-col items-center justify-center rounded-[0.625rem] border border-line bg-paper p-4 text-center">
                <div class="rounded-md bg-white p-3">
                    <img
                        src="{{ $bankTransfer['qr_image_url'] }}"
                        alt="{{ __('Bank transfer QR code of :name', ['name' => config('app.name')]) }}"
                        class="mx-auto w-52 max-w-full object-contain"
                    >
                </div>
                <p class="mt-3 text-xs font-medium text-ink">
                    {{ __('Scan the QR code with your banking app') }}
                </p>
                <a
                    href="{{ $bankTransfer['qr_image_url'] }}"
                    download="QR_{{ $order->code }}.png"
                    class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-navy hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>{{ __('Download QR image') }}</span>
                </a>
            </div>

            <div class="space-y-3 text-sm">
                <div class="rounded-md border border-line bg-paper px-4 py-3">
                    <p class="text-xs text-ink-muted">{{ __('Beneficiary bank') }}</p>
                    <p class="mt-0.5 font-semibold text-ink">
                        {{ $bankTransfer['bank_name'] }}
                    </p>
                    @if (is_string($bankTransfer['branch']) && $bankTransfer['branch'] !== '')
                        <p class="text-xs text-ink-muted">
                            {{ $bankTransfer['branch'] }}
                        </p>
                    @endif
                </div>

                <div class="rounded-md border border-line bg-paper px-4 py-3">
                    <p class="text-xs text-ink-muted">{{ __('Account holder') }}</p>
                    <p class="mt-0.5 font-semibold text-ink">
                        {{ $bankTransfer['account_name'] }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-line bg-paper px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-xs text-ink-muted">{{ __('Account number') }}</p>
                        <p class="mt-0.5 break-all font-mono text-base font-semibold text-ink">
                            {{ $bankTransfer['account_number'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="account_number"
                        x-on:click="copyText('account_number', @js($bankTransfer['account_number']))"
                        aria-label="{{ __('Copy account number') }}"
                        class="cursor-pointer rounded-md border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition hover:border-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        <span x-show="copiedKey !== 'account_number'">{{ __('Copy') }}</span>
                        <span x-cloak x-show="copiedKey === 'account_number'" class="text-success">{{ __('Copied to clipboard') }}</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-line bg-paper px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-xs text-ink-muted">{{ __('Amount to transfer') }}</p>
                        <p class="mt-0.5 text-base font-bold tabular-nums text-navy">
                            {{ $bankTransfer['amount_formatted'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="amount"
                        x-on:click="copyText('amount', @js((string) $bankTransfer['amount']))"
                        aria-label="{{ __('Copy amount') }}"
                        class="cursor-pointer rounded-md border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition hover:border-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        <span x-show="copiedKey !== 'amount'">{{ __('Copy') }}</span>
                        <span x-cloak x-show="copiedKey === 'amount'" class="text-success">{{ __('Copied to clipboard') }}</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-navy bg-navy-soft/40 px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-ink-muted">
                            {{ __('Transfer content (order code required)') }}
                        </p>
                        <p class="mt-0.5 break-all font-mono text-base font-semibold tracking-wide text-ink">
                            {{ $bankTransfer['transfer_content'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="transfer_content"
                        x-on:click="copyText('transfer_content', @js($bankTransfer['transfer_content']))"
                        aria-label="{{ __('Copy transfer content') }}"
                        class="cursor-pointer rounded-md border border-navy bg-paper px-3 py-1.5 text-xs font-medium text-navy transition hover:bg-navy hover:text-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        <span x-show="copiedKey !== 'transfer_content'">{{ __('Copy') }}</span>
                        <span x-cloak x-show="copiedKey === 'transfer_content'" class="text-success">{{ __('Copied to clipboard') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-5 rounded-md border border-line bg-paper p-4">
            <h3 class="text-sm font-semibold text-ink">{{ __('Steps to follow') }}</h3>
            <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm text-ink-muted">
                @foreach ($bankTransfer['steps'] as $step)
                    <li>{{ __($step) }}</li>
                @endforeach
            </ol>
            <p class="mt-3 border-t border-line pt-3 text-xs text-ink-muted">
                {{ __('Note: You can review this QR code and transfer details in the order details while the order is still pending confirmation.') }}
            </p>
        </div>
    </section>
@elseif ($paymentSummary['is_cod'])
    <section
        aria-label="{{ __('Cash on delivery instructions') }}"
        {{ $attributes->class(['rounded-[0.625rem] border border-line bg-surface p-5 sm:p-6']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <h2 class="text-base font-semibold text-ink sm:text-lg">
                {{ __('Cash on delivery instructions (COD)') }}
            </h2>
            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentStatusLabel }}
            </span>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">{{ __('Order status') }}</dt>
                <dd class="mt-0.5 font-semibold text-ink">
                    {{ $orderStatusLabel }}
                </dd>
            </div>
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">{{ __('Amount to prepare upon delivery') }}</dt>
                <dd class="mt-0.5 text-base font-bold tabular-nums text-navy">
                    {{ $paymentSummary['total_formatted'] }}
                </dd>
            </div>
        </dl>

        <p class="mt-4 text-sm leading-relaxed text-ink-muted">
            {{ __('You will pay the delivery staff in cash after checking the book titles and quantities. Please keep an eye on your phone when the carrier contacts you.') }}
        </p>
    </section>
@else
    @php
        $statusNote = match (true) {
            $paymentSummary['status'] === \App\Models\Order::PAYMENT_STATUS_PAID => __('The shop has confirmed receiving the transfer for this order.'),
            $paymentSummary['status'] === \App\Models\Order::PAYMENT_STATUS_REFUNDED => __('This order has been marked as refunded.'),
            $paymentSummary['order_status'] === \App\Models\Order::STATUS_CANCELLED => __('This order has been cancelled, you do not need to make the transfer.'),
            $paymentSummary['is_bank_qr'] && ! app(\App\Services\PaymentService::class)->isBankQrAvailable() => __('The payment QR code is temporarily unavailable. Please contact the shop for help.'),
            default => __('The order has moved to the next processing stage.'),
        };
    @endphp

    <section
        aria-label="{{ __('Order payment information') }}"
        {{ $attributes->class(['rounded-[0.625rem] border border-line bg-surface p-5 sm:p-6']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <h2 class="text-base font-semibold text-ink sm:text-lg">
                {{ $methodLabel }}
            </h2>
            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentStatusLabel }}
            </span>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">{{ __('Order status') }}</dt>
                <dd class="mt-0.5 font-semibold text-ink">
                    {{ $orderStatusLabel }}
                </dd>
            </div>
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">{{ __('Total payment') }}</dt>
                <dd class="mt-0.5 text-base font-bold tabular-nums text-navy">
                    {{ $paymentSummary['total_formatted'] }}
                </dd>
            </div>
        </dl>

        <p class="mt-4 text-sm text-ink-muted">
            {{ $statusNote }}
        </p>
    </section>
@endif
