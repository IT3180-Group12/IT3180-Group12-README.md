<div class="space-y-6">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-2xl font-semibold">Đơn hàng của tôi</h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400">Tra cứu và theo dõi đơn hàng của bạn</p>
    </div>

    {{-- Ô tìm kiếm --}}
    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
        <label for="order-search" class="mb-1 block text-xs font-medium text-zinc-600 dark:text-zinc-400">
            Tìm theo mã đơn hoặc tên sách
        </label>
        <input
            id="order-search"
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Ví dụ: BS2511300001"
            class="w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
        />
    </div>

    {{-- Tabs trạng thái --}}
    <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-2 dark:border-zinc-800">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                wire:click="$set('status', '{{ $key }}')"
                class="rounded-full px-3 py-1.5 text-sm font-medium transition
                    {{ $status === $key
                        ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900'
                        : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700' }}"
            >
                {{ $label }}
                <span class="ml-1 text-xs opacity-70">({{ $counts[$key] ?? 0 }})</span>
            </button>
        @endforeach
    </div>

    @if ($orders->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-14 text-center dark:border-zinc-700">
            <p class="text-zinc-600 dark:text-zinc-400">Bạn chưa có đơn hàng nào phù hợp.</p>
            <a
                href="{{ route('books.index') }}"
                class="mt-6 inline-flex rounded-md bg-zinc-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200"
            >
                Tiếp tục mua sắm
            </a>
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-800">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-4 py-3 font-medium">Mã đơn</th>
                        <th class="px-4 py-3 font-medium">Ngày đặt</th>
                        <th class="px-4 py-3 text-right font-medium">Tổng tiền</th>
                        <th class="px-4 py-3 font-medium">Thanh toán</th>
                        <th class="px-4 py-3 font-medium">Trạng thái</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($orders as $order)
                        <tr wire:key="order-{{ $order->id }}">
                            <td class="px-4 py-3 font-medium">{{ $order->code }}</td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                {{ $order->created_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-right">{{ number_format($order->total, 0, ',', '.') }} đ</td>
                            <td class="px-4 py-3">{{ $order->isBankQr() ? 'Bank QR' : 'COD' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $order->statusBadgeClasses() }}">
                                    {{ $order->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a
                                    href="{{ route('orders.show', $order) }}"
                                    class="font-medium text-zinc-900 hover:underline dark:text-zinc-100"
                                >
                                    Chi tiết
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    @endif
</div>
