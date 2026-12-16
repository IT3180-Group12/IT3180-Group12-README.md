<div>
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Overview') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">
            {{ __('Overview of store orders and net revenue (excluding shipping fees).') }}
        </p>
    </div>

    {{-- 4 ô số liệu; 2 ô đơn hàng là link sang danh sách đơn đã lọc sẵn --}}
    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('admin.orders.index') }}" class="rounded-xl border border-line bg-surface p-5 transition hover:border-brand">
            <p class="text-sm font-medium text-ink-muted">{{ __('Total Orders') }}</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ number_format($totalOrdersCount, 0, ',', '.') }}</p>
        </a>

        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Completed Revenue (excl. shipping)') }}</p>
            <p class="mt-2 text-2xl font-bold text-success">{{ number_format($totalRevenue, 0, ',', '.') }} đ</p>
        </div>

        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="rounded-xl border border-line bg-surface p-5 transition hover:border-brand">
            <p class="text-sm font-medium text-ink-muted">{{ __('Pending Confirmation') }}</p>
            <p class="mt-2 text-2xl font-bold text-warning">{{ number_format($pendingCount, 0, ',', '.') }}</p>
        </a>

        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('In Progress / Shipping') }}</p>
            <p class="mt-2 text-2xl font-bold text-navy">{{ number_format($inProgressCount, 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- 5 đơn mới nhất --}}
        <section class="overflow-hidden rounded-xl border border-line bg-surface lg:col-span-2">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="font-semibold text-ink">{{ __('Recent orders') }}</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-navy hover:underline">{{ __('View all') }}</a>
            </div>

            @if ($recentOrders->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-ink-muted">{{ __('No orders found.') }}</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($recentOrders as $order)
                        <li>
                            <a href="{{ route('admin.orders.show', $order) }}"
                               class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-paper">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $order->code }}</p>
                                    <p class="truncate text-xs text-ink-muted">
                                        {{ $order->recipient_name }} · {{ $order->created_at?->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-medium text-ink">{{ number_format($order->total, 0, ',', '.') }} đ</span>
                                    <x-admin.order-status-badge :order="$order" />
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Loại bìa sắp hết / đã hết hàng --}}
        <section class="overflow-hidden rounded-xl border border-line bg-surface">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="font-semibold text-ink">{{ __('Low stock') }}</h2>
                <div class="flex items-center gap-4">
                    {{-- Trang Tồn kho xem đủ danh sách (khối này chỉ hiện 5 dòng) và nhập kho nhanh --}}
                    <a href="{{ route('admin.inventory.index') }}" class="text-sm font-medium text-navy hover:underline">{{ __('View all') }}</a>
                    <a href="{{ route('admin.books.index') }}" class="text-sm font-medium text-navy hover:underline">{{ __('Manage Books') }}</a>
                </div>
            </div>

            @if ($lowStockCovers->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-ink-muted">{{ __('All books are well stocked.') }}</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($lowStockCovers as $cover)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-ink">{{ $cover->book?->title }}</p>
                                <p class="text-xs text-ink-muted">{{ $cover->coverLabel() }}</p>
                            </div>
                            <span @class([
                                'shrink-0 text-xs font-semibold',
                                'text-danger' => $cover->isOutOfStock(),
                                'text-warning' => ! $cover->isOutOfStock(),
                            ])>
                                {{ $cover->stockStatusLabel() }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>