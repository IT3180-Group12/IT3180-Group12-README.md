<div class="space-y-6">
    {{-- Tiêu đề trang --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">Quản lý đơn hàng</flux:heading>
            <flux:subheading>Theo dõi, xác nhận và điều phối trạng thái đơn hàng toàn hệ thống.</flux:subheading>
        </div>
    </div>

    {{-- Thông báo thao tác --}}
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

    {{-- 3 Thẻ thống kê --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">Tổng đơn hàng</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-3xl font-semibold text-zinc-900 dark:text-white">{{ $totalOrdersCount }}</span>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">Đơn hàng toàn hệ thống</span>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">Chờ xác nhận</div>
            <div class="mt-2 flex items-center justify-between">
                <span class="text-3xl font-semibold text-amber-500">{{ $pendingCount }}</span>
                <flux:badge color="amber" size="sm">Chờ xử lý</flux:badge>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">Đang giao hàng</div>
            <div class="mt-2 flex items-center justify-between">
                <span class="text-3xl font-semibold text-sky-500">{{ $shippingCount }}</span>
                <flux:badge color="sky" size="sm">Đang vận chuyển</flux:badge>
            </div>
        </div>
    </div>

    {{-- Thanh tìm kiếm --}}
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row">
                <div class="w-full sm:max-w-sm">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Tìm theo mã đơn (#ID), tên khách hàng, SĐT..."
                    />
                </div>

                <flux:select wire:model.live="paymentMethodFilter" class="sm:w-44">
                    <flux:select.option value="">Tất cả thanh toán</flux:select.option>
                    <flux:select.option value="cod">COD</flux:select.option>
                    <flux:select.option value="bank_qr">Bank QR</flux:select.option>
                </flux:select>
            </div>

            @php
                $tabs = [
                    'all' => ['label' => 'Tất cả', 'count' => $totalOrdersCount],
                    'pending' => ['label' => 'Chờ xác nhận', 'count' => (int) ($statusCounts['pending'] ?? 0)],
                    'confirmed' => ['label' => 'Đã xác nhận', 'count' => (int) ($statusCounts['confirmed'] ?? 0)],
                    'shipping' => ['label' => 'Đang giao', 'count' => (int) ($statusCounts['shipping'] ?? 0)],
                    'completed' => ['label' => 'Hoàn thành', 'count' => (int) ($statusCounts['completed'] ?? 0)],
                    'cancelled' => ['label' => 'Đã hủy', 'count' => (int) ($statusCounts['cancelled'] ?? 0)],
                ];
            @endphp

            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($tabs as $key => $tab)
                    <flux:button
                        size="sm"
                        :variant="$statusFilter === $key ? 'primary' : 'subtle'"
                        wire:click="$set('statusFilter', '{{ $key }}')"
                    >
                        {{ $tab['label'] }} ({{ $tab['count'] }})
                    </flux:button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- DS đơn hàng --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500 dark:border-zinc-800 dark:bg-zinc-950/60 dark:text-zinc-400">
                    <tr>
                        <th class="px-4 py-3.5 font-medium">ID</th>
                        <th class="px-4 py-3.5 font-medium">Khách hàng & SĐT</th>
                        <th class="px-4 py-3.5 font-medium">Tổng tiền</th>
                        <th class="px-4 py-3.5 font-medium">Thanh toán</th>
                        <th class="px-4 py-3.5 font-medium">Trạng thái</th>
                        <th class="px-4 py-3.5 font-medium">Ngày đặt</th>
                        <th class="px-4 py-3.5 text-right font-medium">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800/80">
                    @forelse ($orders as $order)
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
                        @endphp
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40">
                            <td class="px-4 py-3.5 font-mono text-zinc-600 dark:text-zinc-300">#{{ $order->id }}</td>
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $order->recipient_name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $order->phone }}</div>
                            </td>
                            <td class="px-4 py-3.5 font-medium text-zinc-900 dark:text-white">
                                {{ number_format($order->total, 0, ',', '.') }} đ
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="text-zinc-800 dark:text-zinc-200">
                                    {{ $order->payment_method === 'bank_qr' ? 'Bank QR' : 'COD' }}
                                </div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $paymentStatusText }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <flux:badge :color="$badgeColor" size="sm">
                                    {{ $order->statusLabel() }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3.5 text-zinc-600 dark:text-zinc-300">
                                {{ $order->created_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($order->status === 'pending')
                                        <flux:button
                                            size="sm"
                                            variant="primary"
                                            wire:click="quickUpdateStatus({{ $order->id }}, 'confirmed')"
                                        >
                                            Xác nhận
                                        </flux:button>
                                    @endif

                                    
                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        :href="route('admin.orders.show', $order)"
                                        wire:navigate
                                    >
                                        Chi tiết
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                Không tìm thấy đơn hàng nào phù hợp với bộ lọc hiện tại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>