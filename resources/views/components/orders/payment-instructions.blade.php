@props([
    'order',
    'payment' => null,
])

@php
    $paymentSummary = $payment ?? app(\App\Services\PaymentService::class)->getOrderPaymentSummary($order);
    $bankTransfer = $paymentSummary['bank_transfer'];

    $paymentStatusBadgeClass = match ($paymentSummary['status']) {
        \App\Models\Order::PAYMENT_STATUS_PAID => 'border-green-200 bg-green-50 text-green-700 dark:border-green-900/60 dark:bg-green-950/60 dark:text-green-300',
        \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'border-zinc-300 bg-zinc-100 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
        default => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300',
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
                if (navigator.clipboard && navigator.clipboard.writeText) {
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
        {{ $attributes->class(['rounded-xl border border-zinc-200 bg-white p-5 sm:p-6 dark:border-zinc-800 dark:bg-zinc-900']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 pb-4 dark:border-zinc-800">
            <div>
                <h2 class="text-base font-semibold text-zinc-900 sm:text-lg dark:text-zinc-100">
                    Hướng dẫn chuyển khoản ngân hàng (Mã QR tĩnh)
                </h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                    Vui lòng chuyển khoản đúng số tiền và ghi chính xác mã đơn hàng để shop xác nhận nhanh chóng.
                </p>
            </div>
            <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentSummary['status_label'] }}
            </span>
        </div>

        <div class="mt-5 grid gap-6 md:grid-cols-[240px_1fr]">
            <div class="flex flex-col items-center justify-center rounded-xl border border-zinc-200 bg-white p-4 text-center shadow-xs">
                <img
                    src="{{ $bankTransfer['qr_image_url'] }}"
                    alt="Mã QR chuyển khoản ngân hàng của {{ config('app.name') }}"
                    class="mx-auto aspect-square w-52 max-w-full object-contain"
                >
                <p class="mt-2.5 text-xs font-medium text-zinc-700">
                    Quét mã QR bằng ứng dụng ngân hàng
                </p>
            </div>

            <div class="space-y-3 text-sm">
                <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Ngân hàng thụ hưởng</p>
                    <p class="mt-0.5 font-semibold text-zinc-900 dark:text-zinc-100">
                        {{ $bankTransfer['bank_name'] }}
                    </p>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $bankTransfer['branch'] }}
                    </p>
                </div>

                <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Chủ tài khoản</p>
                    <p class="mt-0.5 font-semibold text-zinc-900 dark:text-zinc-100">
                        {{ $bankTransfer['account_name'] }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                    <div class="min-w-0">
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Số tài khoản</p>
                        <p class="mt-0.5 break-all font-mono text-base font-semibold text-zinc-900 dark:text-zinc-100">
                            {{ $bankTransfer['account_number'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="account_number"
                        @click="copyText('account_number', @js($bankTransfer['account_number']))"
                        aria-label="Sao chép số tài khoản"
                        class="cursor-pointer rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-xs font-medium text-zinc-800 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                    >
                        <span x-show="copiedKey !== 'account_number'">Sao chép</span>
                        <span x-show="copiedKey === 'account_number'" x-cloak class="text-green-600 dark:text-green-400">Đã sao chép</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                    <div class="min-w-0">
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Số tiền cần chuyển</p>
                        <p class="mt-0.5 text-base font-bold text-zinc-900 dark:text-zinc-100">
                            {{ $bankTransfer['amount_formatted'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="amount"
                        @click="copyText('amount', @js((string) $bankTransfer['amount']))"
                        aria-label="Sao chép số tiền cần chuyển"
                        class="cursor-pointer rounded-md border border-zinc-300 bg-white px-3 py-1.5 text-xs font-medium text-zinc-800 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                    >
                        <span x-show="copiedKey !== 'amount'">Sao chép</span>
                        <span x-show="copiedKey === 'amount'" x-cloak class="text-green-600 dark:text-green-400">Đã sao chép</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50/70 px-4 py-3 dark:border-amber-800/70 dark:bg-amber-950/30">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-amber-800 dark:text-amber-300">
                            Nội dung chuyển khoản (bắt buộc đúng mã đơn)
                        </p>
                        <p class="mt-0.5 break-all font-mono text-base font-bold tracking-wide text-zinc-900 dark:text-zinc-100">
                            {{ $bankTransfer['transfer_content'] }}
                        </p>
                    </div>
                    <button
                        type="button"
                        data-copy-field="transfer_content"
                        @click="copyText('transfer_content', @js($bankTransfer['transfer_content']))"
                        aria-label="Sao chép nội dung chuyển khoản"
                        class="cursor-pointer rounded-md border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-zinc-900 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800"
                    >
                        <span x-show="copiedKey !== 'transfer_content'">Sao chép</span>
                        <span x-show="copiedKey === 'transfer_content'" x-cloak class="text-green-600 dark:text-green-400">Đã sao chép</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-5 rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-950/50">
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Các bước thực hiện</h3>
            <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm text-zinc-700 dark:text-zinc-300">
                @foreach ($bankTransfer['steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
            <p class="mt-3 border-t border-zinc-200 pt-3 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                Lưu ý: Bạn có thể xem lại mã QR và thông tin chuyển khoản này trong Chi tiết đơn hàng khi đơn còn ở trạng thái Chờ xác nhận.
            </p>
        </div>
    </section>
@elseif ($paymentSummary['is_cod'])
    <section
        aria-label="Hướng dẫn thanh toán khi nhận hàng"
        {{ $attributes->class(['rounded-xl border border-zinc-200 bg-white p-5 sm:p-6 dark:border-zinc-800 dark:bg-zinc-900']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 pb-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 sm:text-lg dark:text-zinc-100">
                Hướng dẫn thanh toán khi nhận hàng (COD)
            </h2>
            <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentSummary['status_label'] }}
            </span>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                <dt class="text-xs text-zinc-500 dark:text-zinc-400">Trạng thái đơn hàng</dt>
                <dd class="mt-0.5 font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ $paymentSummary['order_status_label'] }}
                </dd>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                <dt class="text-xs text-zinc-500 dark:text-zinc-400">Số tiền cần chuẩn bị khi nhận hàng</dt>
                <dd class="mt-0.5 text-base font-bold text-zinc-900 dark:text-zinc-100">
                    {{ $paymentSummary['total_formatted'] }}
                </dd>
            </div>
        </dl>

        <p class="mt-4 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
            Bạn sẽ thanh toán trực tiếp bằng tiền mặt cho nhân viên giao hàng sau khi kiểm tra đúng tên sách và số lượng. Vui lòng chú ý điện thoại khi đơn vị vận chuyển liên hệ giao hàng.
        </p>
    </section>
@else
    @php
        $statusNote = match (true) {
            $paymentSummary['status'] === \App\Models\Order::PAYMENT_STATUS_PAID => 'Shop đã xác nhận nhận được chuyển khoản cho đơn hàng này.',
            $paymentSummary['status'] === \App\Models\Order::PAYMENT_STATUS_REFUNDED => 'Đơn hàng đã được đánh dấu hoàn tiền.',
            $paymentSummary['order_status'] === \App\Models\Order::STATUS_CANCELLED => 'Đơn hàng đã bị hủy, bạn không cần thực hiện chuyển khoản.',
            default => 'Đơn hàng đã chuyển sang giai đoạn xử lý tiếp theo.',
        };
    @endphp

    <section
        aria-label="Thông tin thanh toán đơn hàng"
        {{ $attributes->class(['rounded-xl border border-zinc-200 bg-white p-5 sm:p-6 dark:border-zinc-800 dark:bg-zinc-900']) }}
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 pb-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold text-zinc-900 sm:text-lg dark:text-zinc-100">
                {{ $paymentSummary['method_label'] }}
            </h2>
            <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium {{ $paymentStatusBadgeClass }}">
                {{ $paymentSummary['status_label'] }}
            </span>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                <dt class="text-xs text-zinc-500 dark:text-zinc-400">Trạng thái đơn hàng</dt>
                <dd class="mt-0.5 font-semibold text-zinc-900 dark:text-zinc-100">
                    {{ $paymentSummary['order_status_label'] }}
                </dd>
            </div>
            <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-800 dark:bg-zinc-950/60">
                <dt class="text-xs text-zinc-500 dark:text-zinc-400">Tổng thanh toán</dt>
                <dd class="mt-0.5 text-base font-bold text-zinc-900 dark:text-zinc-100">
                    {{ $paymentSummary['total_formatted'] }}
                </dd>
            </div>
        </dl>

        <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">
            {{ $statusNote }}
        </p>
    </section>
@endif
