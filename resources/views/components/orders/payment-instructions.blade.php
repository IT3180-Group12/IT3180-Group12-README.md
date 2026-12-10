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
@endphp

@if ($paymentSummary['show_bank_qr'] && $bankTransfer !== null)
    <section
        aria-label="Hướng dẫn chuyển khoản ngân hàng"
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
        {{ $attributes->class(['rounded-[10px] border border-line bg-surface p-5 sm:p-6']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <div>
                <h2 class="text-base font-semibold text-ink sm:text-lg">
                    Hướng dẫn chuyển khoản ngân hàng (Mã QR tĩnh)
                </h2>
                <p class="mt-0.5 text-xs text-ink-muted">
                    Vui lòng chuyển khoản đúng số tiền và ghi chính xác mã đơn hàng để cửa hàng xác nhận nhanh chóng.
                </p>
            </div>
            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentSummary['status_label'] }}
            </span>
        </div>

        <div class="mt-5 grid gap-6 md:grid-cols-[240px_1fr]">
            <div class="flex flex-col items-center justify-center rounded-[10px] border border-line bg-paper p-4 text-center">
                <div class="rounded-md bg-white p-3">
                    <img
                        src="{{ $bankTransfer['qr_image_url'] }}"
                        alt="Mã QR chuyển khoản ngân hàng của {{ config('app.name') }}"
                        class="mx-auto w-52 max-w-full object-contain"
                    >
                </div>
                <p class="mt-3 text-xs font-medium text-ink">
                    Quét mã QR bằng ứng dụng ngân hàng
                </p>
                <a
                    href="{{ $bankTransfer['qr_image_url'] }}"
                    download="QR_{{ $order->code }}.png"
                    class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-navy hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Tải ảnh QR</span>
                </a>
            </div>

            <div class="space-y-3 text-sm">
                <div class="rounded-md border border-line bg-paper px-4 py-3">
                    <p class="text-xs text-ink-muted">Ngân hàng thụ hưởng</p>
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
                    <p class="text-xs text-ink-muted">Chủ tài khoản</p>
                    <p class="mt-0.5 font-semibold text-ink">
                        {{ $bankTransfer['account_name'] }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-line bg-paper px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-xs text-ink-muted">Số tài khoản</p>
                        <p class="mt-0.5 break-all font-mono text-base font-semibold text-ink">
                            {{ $bankTransfer['account_number'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="account_number"
                        x-on:click="copyText('account_number', @js($bankTransfer['account_number']))"
                        aria-label="Sao chép số tài khoản"
                        class="cursor-pointer rounded-md border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition hover:border-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        <span x-show="copiedKey !== 'account_number'">Sao chép</span>
                        <span x-cloak x-show="copiedKey === 'account_number'" class="text-success">Đã sao chép</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-line bg-paper px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-xs text-ink-muted">Số tiền cần chuyển</p>
                        <p class="mt-0.5 text-base font-bold tabular-nums text-navy">
                            {{ $bankTransfer['amount_formatted'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="amount"
                        x-on:click="copyText('amount', @js((string) $bankTransfer['amount']))"
                        aria-label="Sao chép số tiền cần chuyển"
                        class="cursor-pointer rounded-md border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition hover:border-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        <span x-show="copiedKey !== 'amount'">Sao chép</span>
                        <span x-cloak x-show="copiedKey === 'amount'" class="text-success">Đã sao chép</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-navy bg-navy-soft/40 px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-ink-muted">
                            Nội dung chuyển khoản (bắt buộc đúng mã đơn)
                        </p>
                        <p class="mt-0.5 break-all font-mono text-base font-semibold tracking-wide text-ink">
                            {{ $bankTransfer['transfer_content'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="transfer_content"
                        x-on:click="copyText('transfer_content', @js($bankTransfer['transfer_content']))"
                        aria-label="Sao chép nội dung chuyển khoản"
                        class="cursor-pointer rounded-md border border-navy bg-paper px-3 py-1.5 text-xs font-medium text-navy transition hover:bg-navy hover:text-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        <span x-show="copiedKey !== 'transfer_content'">Sao chép</span>
                        <span x-cloak x-show="copiedKey === 'transfer_content'" class="text-success">Đã sao chép</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-5 rounded-md border border-line bg-paper p-4">
            <h3 class="text-sm font-semibold text-ink">Các bước thực hiện</h3>
            <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm text-ink-muted">
                @foreach ($bankTransfer['steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
            <p class="mt-3 border-t border-line pt-3 text-xs text-ink-muted">
                Lưu ý: Bạn có thể xem lại mã QR và thông tin chuyển khoản này trong Chi tiết đơn hàng khi đơn còn ở trạng thái Chờ xác nhận.
            </p>
        </div>
    </section>
@elseif ($paymentSummary['is_cod'])
    <section
        aria-label="Hướng dẫn thanh toán khi nhận hàng"
        {{ $attributes->class(['rounded-[10px] border border-line bg-surface p-5 sm:p-6']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <h2 class="text-base font-semibold text-ink sm:text-lg">
                Hướng dẫn thanh toán khi nhận hàng (COD)
            </h2>
            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentSummary['status_label'] }}
            </span>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">Trạng thái đơn hàng</dt>
                <dd class="mt-0.5 font-semibold text-ink">
                    {{ $paymentSummary['order_status_label'] }}
                </dd>
            </div>
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">Số tiền cần chuẩn bị khi nhận hàng</dt>
                <dd class="mt-0.5 text-base font-bold tabular-nums text-navy">
                    {{ $paymentSummary['total_formatted'] }}
                </dd>
            </div>
        </dl>

        <p class="mt-4 text-sm leading-relaxed text-ink-muted">
            Bạn sẽ thanh toán trực tiếp bằng tiền mặt cho nhân viên giao hàng sau khi kiểm tra đúng tên sách và số lượng. Vui lòng chú ý điện thoại khi đơn vị vận chuyển liên hệ giao hàng.
        </p>
    </section>
@else
    @php
        $statusNote = match (true) {
            $paymentSummary['status'] === \App\Models\Order::PAYMENT_STATUS_PAID => 'Cửa hàng đã xác nhận nhận được chuyển khoản cho đơn hàng này.',
            $paymentSummary['status'] === \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'Đơn hàng đã được đánh dấu hoàn tiền.',
            $paymentSummary['order_status'] === \App\Models\Order::STATUS_CANCELLED => 'Đơn hàng đã bị hủy, bạn không cần thực hiện chuyển khoản.',
            $paymentSummary['is_bank_qr'] && ! app(\App\Services\PaymentService::class)->isBankQrAvailable() => 'Mã QR thanh toán tạm thời chưa khả dụng. Vui lòng liên hệ cửa hàng để được hỗ trợ.',
            default => 'Đơn hàng đã chuyển sang giai đoạn xử lý tiếp theo.',
        };
    @endphp

    <section
        aria-label="Thông tin thanh toán đơn hàng"
        {{ $attributes->class(['rounded-[10px] border border-line bg-surface p-5 sm:p-6']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
            <h2 class="text-base font-semibold text-ink sm:text-lg">
                {{ $paymentSummary['method_label'] }}
            </h2>
            <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentSummary['status_label'] }}
            </span>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">Trạng thái đơn hàng</dt>
                <dd class="mt-0.5 font-semibold text-ink">
                    {{ $paymentSummary['order_status_label'] }}
                </dd>
            </div>
            <div class="rounded-md border border-line bg-paper px-4 py-3">
                <dt class="text-xs text-ink-muted">Tổng thanh toán</dt>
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
