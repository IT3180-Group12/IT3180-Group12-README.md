<x-layouts::app :title="__('Admin Dashboard')">
    @php
        $totalOrders = \App\Models\Order::query()->count();
        $totalRevenue = (int) \App\Models\Order::query()
            ->where('status', '!=', \App\Models\Order::STATUS_CANCELLED)
            ->where('payment_status', '!=', \App\Models\Order::PAYMENT_STATUS_REFUNDED)
            ->sum('total');
        $pendingConfirmCount = \App\Models\Order::query()
            ->where('status', \App\Models\Order::STATUS_PENDING)
            ->count();
        $shippingCount = \App\Models\Order::query()
            ->whereIn('status', [
                \App\Models\Order::STATUS_CONFIRMED,
                \App\Models\Order::STATUS_SHIPPING,
            ])
            ->count();
        $recentOrders = \App\Models\Order::query()
            ->with(['user', 'items'])
            ->latest()
            ->take(10)
            ->get();
    @endphp

    <div class="space-y-6">
        {{-- Phần đầu trang quản trị --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">{{ __('Admin Dashboard') }}</h1>
                <p class="text-sm text-ink-muted">
                    {{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.books.index') }}"
                    class="inline-flex items-center rounded-[10px] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-navy-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    {{ __('Manage Books') }}
                </a>
                <a
                    href="{{ route('admin.categories.index') }}"
                    class="inline-flex items-center rounded-[10px] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                >
                    {{ __('Manage Categories') }}
                </a>
            </div>
        </div>

        {{-- 4 thẻ KPI theo mockup Admin --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-[10px] border border-line bg-surface p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">
                    {{ __('Total Orders') }}
                </p>
                <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-ink">
                    {{ number_format($totalOrders) }}
                </p>
            </div>

            <div class="rounded-[10px] border border-line bg-surface p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">
                    {{ __('Revenue') }}
                </p>
                <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-navy">
                    {{ number_format($totalRevenue, 0, ',', '.') }} ₫
                </p>
            </div>

            <div class="rounded-[10px] border border-line bg-surface p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">
                    {{ __('Pending Confirmation') }}
                </p>
                <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-warning">
                    {{ number_format($pendingConfirmCount) }}
                </p>
            </div>

            <div class="rounded-[10px] border border-line bg-surface p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">
                    {{ __('Processing & Shipping') }}
                </p>
                <p class="mt-2 font-mono text-2xl font-semibold tabular-nums text-navy">
                    {{ number_format($shippingCount) }}
                </p>
            </div>
        </div>

        {{-- Bảng đơn hàng gần đây --}}
        <div class="rounded-[10px] border border-line bg-surface">
            <div class="border-b border-line px-5 py-4">
                <h2 class="text-lg font-semibold text-ink">{{ __('Recent Orders') }}</h2>
                <p class="text-sm text-ink-muted">{{ __('Latest orders across the store') }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-ink-muted">
                        <tr>
                            <th class="px-5 py-3">{{ __('Order Code') }}</th>
                            <th class="px-5 py-3">{{ __('Customer') }}</th>
                            <th class="px-5 py-3">{{ __('Payment') }}</th>
                            <th class="px-5 py-3">{{ __('Total Amount') }}</th>
                            <th class="px-5 py-3">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($recentOrders as $order)
                            @php
                                $statusClasses = match ($order->status) {
                                    \App\Models\Order::STATUS_COMPLETED => 'border-line bg-navy-soft text-success',
                                    \App\Models\Order::STATUS_CANCELLED => 'border-line bg-brand-soft text-danger',
                                    \App\Models\Order::STATUS_SHIPPING, \App\Models\Order::STATUS_CONFIRMED => 'border-line bg-navy-soft text-navy',
                                    default => 'border-line bg-paper text-warning',
                                };
                            @endphp
                            <tr class="hover:bg-navy-soft/40">
                                <td class="px-5 py-3.5 font-mono font-medium text-ink">
                                    #{{ $order->code }}
                                </td>
                                <td class="px-5 py-3.5 text-ink">
                                    {{ $order->recipient_name ?: ($order->user->name ?? __('Customer')) }}
                                </td>
                                <td class="px-5 py-3.5 text-ink-muted">
                                    <span>{{ __($order->paymentMethodLabel()) }}</span>
                                    <span class="mx-1">·</span>
                                    <span class="text-ink">{{ __($order->paymentStatusLabel()) }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-mono tabular-nums text-navy">
                                    {{ number_format($order->total, 0, ',', '.') }} ₫
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-xs font-medium {{ $statusClasses }}">
                                        {{ __($order->statusLabel()) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-ink-muted">
                                    {{ __('No orders found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>