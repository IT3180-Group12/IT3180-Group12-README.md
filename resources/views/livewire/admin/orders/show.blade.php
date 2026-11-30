@php
    $badgeColor = match ($order->status) {
        'pending' => 'amber',
        'confirmed' => 'indigo',
        'shipping' => 'sky',
        'completed' => 'emerald',
        'cancelled' => 'rose',
        default => 'zinc',
    };

    $paymentStatusText = match ($order->payment_status) {
        'paid' => 'Đã thanh toán',
        'refunded' => 'Đã hoàn tiền',
        default => 'Chưa thanh toán',
    };

    $statusLabels = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao hàng',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.orders.index')" wire:navigate>
                Quay lại
            </flux:button>
            <div>
                <div class="flex items-center gap-2.5">
                    <flux:heading size="xl">Đơn hàng #{{ $order->id }}</flux:heading>
                    <flux:badge :color="$badgeColor" size="sm">{{ $order->statusLabel() }}</flux:badge>
                </div>
                <flux:subheading>
                    Đặt lúc {{ $order->created_at?->format('d/m/Y H:i') }} · Phương thức: {{ $order->payment_method === 'bank_qr' ? 'Bank QR' : 'COD' }} ({{ $paymentStatusText }})
                </flux:subheading>
            </div>
        </div>
    </div>

    {{-- Thông báo --}}
    @if (session('status'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('status') }}
        </flux:callout>
    @endif

    @if (session('error'))
        <flux:callout variant="danger" icon="exclamation-circle">
            {{ session('error') }}
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Cột trái (2/3): Danh sách sản phẩm & tổng tiền --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <div class="font-medium text-zinc-900 dark:text-white">Sản phẩm trong đơn ({{ $order->items->count() }})</div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500 dark:border-zinc-800 dark:bg-zinc-950/60 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-3 font-medium">Sản phẩm</th>
                                <th class="px-4 py-3 text-right font-medium">Đơn giá</th>
                                <th class="px-4 py-3 text-center font-medium">SL</th>
                                <th class="px-5 py-3 text-right font-medium">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800/80">
                            @forelse ($order->items as $item)
                                @php
                                    $itemName = $item->book_title ?? $item->title ?? $item->name ?? ('Sách #' . $item->book_id);
                                    $unitPrice = (int) ($item->price ?? $item->unit_price ?? 0);
                                    $qty = (int) ($item->quantity ?? 1);
                                    $lineTotal = (int) ($item->subtotal ?? ($unitPrice * $qty));
                                    $bookSlug = $item->book?->slug;
                                    $bookUrl = filled($bookSlug)
                                        ? route('books.show', $bookSlug)
                                        : (! empty($item->book_id) ? route('admin.books.show', $item->book_id) : null);
                                @endphp
                                <tr>
                                    <td class="px-5 py-3.5">
                                        @if ($bookUrl)
                                            <a
                                                href="{{ $bookUrl }}"
                                                wire:navigate
                                                class="font-medium text-zinc-900 underline-offset-4 hover:underline dark:text-white"
                                            >
                                                {{ $itemName }}
                                            </a>
                                            @if (! empty($item->book_id))
                                                <div class="text-xs text-zinc-500 dark:text-zinc-400">Mã sách: #{{ $item->book_id }}</div>
                                            @endif
                                        @else
                                            <div class="font-medium text-zinc-900 dark:text-white">{{ $itemName }}</div>
                                            @if (! empty($item->book_id))
                                                <div class="text-xs text-zinc-500 dark:text-zinc-400">Mã sách: #{{ $item->book_id }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right text-zinc-700 dark:text-zinc-300">
                                        {{ number_format($unitPrice, 0, ',', '.') }} đ
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-zinc-700 dark:text-zinc-300">
                                        {{ $qty }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-medium text-zinc-900 dark:text-white">
                                        {{ number_format($lineTotal, 0, ',', '.') }} đ
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-zinc-500 dark:text-zinc-400">
                                        Đơn hàng không có sản phẩm nào.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Tổng kết tiền --}}
                <div class="space-y-2 border-t border-zinc-200 bg-zinc-50/70 px-5 py-4 text-sm dark:border-zinc-800 dark:bg-zinc-950/40">
                    <div class="flex justify-between text-zinc-600 dark:text-zinc-400">
                        <span>Tạm tính</span>
                        <span>{{ number_format((int) $order->subtotal, 0, ',', '.') }} đ</span>
                    </div>
                    <div class="flex justify-between text-zinc-600 dark:text-zinc-400">
                        <span>Phí vận chuyển</span>
                        <span>{{ number_format((int) $order->shipping_fee, 0, ',', '.') }} đ</span>
                    </div>
                    <div class="flex justify-between border-t border-zinc-200 pt-2.5 text-base font-semibold text-zinc-900 dark:border-zinc-800 dark:text-white">
                        <span>Tổng thanh toán</span>
                        <span>{{ number_format((int) $order->total, 0, ',', '.') }} đ</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Cột phải (1/3): Thông tin nhận hàng & cập nhật trạng thái --}}
        <div class="space-y-6">
            {{-- Thông tin người nhận --}}
            <div class="space-y-3 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="font-medium text-zinc-900 dark:text-white">Thông tin nhận hàng</div>

                <div class="space-y-2.5 text-sm">
                    <div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">Người nhận</div>
                        <div class="font-medium text-zinc-900 dark:text-white">{{ $order->recipient_name }}</div>
                    </div>

                    <div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">Số điện thoại</div>
                        <div class="text-zinc-800 dark:text-zinc-200">{{ $order->phone }}</div>
                    </div>

                    <div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">Địa chỉ giao hàng</div>
                        <div class="text-zinc-800 dark:text-zinc-200">{{ $order->shipping_address }}</div>
                    </div>

                    @if (! empty($order->note))
                        <div>
                            <div class="text-xs text-zinc-500 dark:text-zinc-400">Ghi chú của khách</div>
                            <div class="rounded-lg bg-zinc-50 p-2.5 text-zinc-700 dark:bg-zinc-950/60 dark:text-zinc-300">
                                {{ $order->note }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Cập nhật trạng thái --}}
            <form wire:submit="updateOrderStatus" class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="font-medium text-zinc-900 dark:text-white">Điều phối trạng thái</div>

                <div>
                    <flux:select wire:model="nextStatus" label="Trạng thái đơn hàng">
                        @foreach ($statusLabels as $statusKey => $label)
                            <flux:select.option
                                :value="$statusKey"
                                :disabled="! $order->canTransitionTo($statusKey)"
                            >
                                {{ $label }}{{ ! $order->canTransitionTo($statusKey) && $order->status !== $statusKey ? ' (không thể chuyển)' : '' }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <flux:button type="submit" variant="primary" class="w-full">
                    Lưu cập nhật trạng thái
                </flux:button>
            </form>
        </div>
    </div>
</div>