@use('App\Models\Order')
<div>
    <a href="{{ route('admin.orders.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-ink">
        <flux:icon.arrow-left class="size-4" /> {{ __('All orders') }}
    </a>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="flex flex-wrap items-center gap-3 text-2xl font-bold tracking-tight text-ink">
                {{ __('Order :code', ['code' => $order->code]) }}
                <x-admin.order-status-badge :order="$order" />
            </h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('Placed at :time', ['time' => $order->created_at?->format('d/m/Y H:i')]) }}</p>
        </div>
        <x-admin.order-status-actions :order="$order" :next="$nextStatuses" />
    </div>

    <x-admin.feedback :message="$feedback" :type="$feedbackType" />

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Cột trái: sách đã đặt + lịch sử kho --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="overflow-hidden rounded-xl border border-line bg-surface">
                <h2 class="border-b border-line px-5 py-4 font-semibold text-ink">{{ __('Ordered items') }}</h2>
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-paper text-left text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3">{{ __('Book') }}</th>
                            <th scope="col" class="px-5 py-3 text-right">{{ __('Unit price') }}</th>
                            <th scope="col" class="px-5 py-3 text-right">{{ __('Quantity') }}</th>
                            <th scope="col" class="px-5 py-3 text-right">{{ __('Line total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($order->items as $item)
                            <tr wire:key="item-{{ $item->id }}">
                                <td class="px-5 py-3">
                                    {{-- book_title, unit_price là bản lưu lúc đặt hàng: sửa sách sau này không làm đổi đơn cũ --}}
                                    <p class="font-medium text-ink">{{ $item->book_title }}</p>
                                    <p class="text-xs text-ink-muted">{{ \App\Models\BookCover::labelForType((string) $item->cover_type) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-ink-muted">{{ number_format($item->unit_price, 0, ',', '.') }} đ</td>
                                <td class="px-5 py-3 text-right text-ink">{{ $item->quantity }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-medium text-ink">
                                    {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} đ
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <dl class="space-y-2 border-t border-line px-5 py-4 text-sm">
                    <div class="flex justify-between text-ink-muted"><dt>{{ __('Subtotal') }}</dt><dd class="text-ink">{{ number_format($order->subtotal, 0, ',', '.') }} đ</dd></div>
                    <div class="flex justify-between text-ink-muted"><dt>{{ __('Shipping fee') }}</dt><dd class="text-ink">{{ number_format($order->shipping_fee, 0, ',', '.') }} đ</dd></div>
                    <div class="flex justify-between border-t border-line pt-2 font-bold text-ink"><dt>{{ __('Total payment') }}</dt><dd class="text-brand">{{ number_format($order->total, 0, ',', '.') }} đ</dd></div>
                </dl>
            </section>

            <section class="overflow-hidden rounded-xl border border-line bg-surface">
                <h2 class="border-b border-line px-5 py-4 font-semibold text-ink">{{ __('Stock history of this order') }}</h2>
                @if ($stockMovements->isEmpty())
                    <p class="px-5 py-6 text-sm text-ink-muted">{{ __('No stock movements yet.') }}</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($stockMovements as $movement)
                            <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                                <span class="text-ink">{{ $movement->note }}</span>
                                <span class="text-xs text-ink-muted">
                                    <span @class(['font-semibold', 'text-success' => $movement->quantity_change > 0, 'text-danger' => $movement->quantity_change < 0])>
                                        {{ $movement->quantity_change > 0 ? '+' : '' }}{{ $movement->quantity_change }}
                                    </span>
                                    · {{ $movement->user?->name ?? __('System') }} · {{ $movement->created_at?->format('d/m/Y H:i') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="overflow-hidden rounded-xl border border-line bg-surface">
                <h2 class="border-b border-line px-5 py-4 font-semibold text-ink">{{ __('Order status history') }}</h2>
                @if ($order->statusLogs->isEmpty())
                    <p class="px-5 py-6 text-sm text-ink-muted">{{ __('No status changes yet.') }}</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($order->statusLogs as $log)
                            <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3" wire:key="status-log-{{ $log->id }}">
                                <span class="text-ink">
                                    @if ($log->from_status === $log->to_status)
                                        {{ __($log->note ?? '') }}
                                    @else
                                        {{ Order::labelForStatus((string) $log->from_status) }} → {{ Order::labelForStatus((string) $log->to_status) }}
                                        @if (filled($log->note))
                                            · {{ __($log->note) }}
                                        @endif
                                    @endif
                                </span>
                                <span class="text-xs text-ink-muted">
                                    {{ $log->changedBy?->name ?? __('System') }} · {{ $log->created_at?->format('d/m/Y H:i') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Cột phải: khách hàng, giao hàng, thanh toán --}}
        <div class="space-y-6">
            <section class="rounded-xl border border-line bg-surface p-5 text-sm">
                <h2 class="mb-3 font-semibold text-ink">{{ __('Shipping information') }}</h2>
                <p class="font-medium text-ink">{{ $order->recipient_name }}</p>
                <p class="text-ink-muted">{{ $order->phone }}</p>
                <p class="mt-2 text-ink">{{ $order->shipping_address }}</p>
                @if (filled($order->note))
                    <p class="mt-3 rounded-lg border border-line bg-paper px-3 py-2 text-ink-muted">
                        <span class="font-medium text-ink">{{ __('Note') }}:</span> {{ $order->note }}
                    </p>
                @endif
            </section>

            <section class="rounded-xl border border-line bg-surface p-5 text-sm">
                <h2 class="mb-3 font-semibold text-ink">{{ __('Payment') }}</h2>
                <p class="text-ink">{{ $order->paymentMethodLabel() }}</p>
                <p @class(['mt-1 font-medium', 'text-success' => $order->isPaid(), 'text-ink-muted' => ! $order->isPaid()])>
                    {{ $order->paymentStatusLabel() }}
                </p>
                @if ($order->isBankQr() && ! $order->isPaid() && $order->status !== Order::STATUS_CANCELLED)
                    <button
                        type="button"
                        wire:click="confirmBankTransfer"
                        wire:confirm="{{ __('Confirm bank transfer received for order :code?', ['code' => $order->code]) }}"
                        wire:loading.attr="disabled"
                        class="mt-3 w-full cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-surface disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ __('Confirm bank transfer received') }}
                    </button>
                @endif
            </section>

            <section class="rounded-xl border border-line bg-surface p-5 text-sm">
                <h2 class="mb-3 font-semibold text-ink">{{ __('Customer account') }}</h2>
                @if ($order->user)
                    <p class="font-medium text-ink">{{ $order->user->name }}</p>
                    <p class="text-ink-muted">{{ $order->user->email }}</p>
                @else
                    <p class="text-ink-muted">{{ __('Account deleted') }}</p>
                @endif
            </section>
        </div>
    </div>
</div>