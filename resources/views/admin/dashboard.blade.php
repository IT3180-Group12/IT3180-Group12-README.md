@extends('layouts.shop')

@section('content')
    @php
        $ordersList = $orders ?? \App\Models\Order::query()->with(['items.book'])->latest()->get();

        // BR-12: Doanh thu chỉ tính các đơn hoàn thành (completed) và không bao gồm phí vận chuyển
        $completedOrders = $ordersList->where('status', \App\Models\Order::STATUS_COMPLETED);
        $totalRevenue = $completedOrders->sum(function ($order) {
            $subtotal = $order->subtotal ?? ($order->total - ($order->shipping_fee ?? 0));
            return max(0, (int) $subtotal);
        });

        $totalOrdersCount = $ordersList->count();
        $pendingCount = $ordersList->where('status', \App\Models\Order::STATUS_PENDING)->count();
        $shippingCount = $ordersList->whereIn('status', [
            \App\Models\Order::STATUS_CONFIRMED,
            \App\Models\Order::STATUS_SHIPPING,
        ])->count();

        $serializedOrders = $ordersList->map(function ($order) {
            $subtotal = $order->subtotal ?? ($order->total - ($order->shipping_fee ?? 0));
            return [
                'id' => $order->id,
                'code' => $order->code,
                'customer_name' => $order->customer_name ?? optional($order->user)->name ?? __('Guest'),
                'customer_phone' => $order->customer_phone ?? optional($order->user)->phone ?? '',
                'status' => $order->status,
                'payment_method' => $order->payment_method ?? 'cod',
                'payment_status' => $order->payment_status ?? 'unpaid',
                'subtotal' => (int) max(0, $subtotal),
                'shipping_fee' => (int) ($order->shipping_fee ?? 0),
                'total' => (int) ($order->total ?? 0),
                'created_at' => optional($order->created_at)->format('d/m/Y H:i') ?? '',
                'items_count' => $order->items->sum('quantity'),
            ];
        })->values();
    @endphp

    <div
        class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8"
        x-data="{
            orders: @js($serializedOrders),
            statusFilter: 'all',
            searchQuery: '',
            get filteredOrders() {
                return this.orders.filter(order => {
                    const matchStatus = this.statusFilter === 'all' || order.status === this.statusFilter;
                    const q = this.searchQuery.trim().toLowerCase();
                    const matchQuery = !q
                        || (order.code && order.code.toLowerCase().includes(q))
                        || (order.customer_name && order.customer_name.toLowerCase().includes(q))
                        || (order.customer_phone && order.customer_phone.toLowerCase().includes(q));
                    return matchStatus && matchQuery;
                });
            },
            formatVnd(amount) {
                return new Intl.NumberFormat('vi-VN').format(amount) + ' ₫';
            },
            statusLabel(status) {
                const map = {
                    pending: '{{ __('Pending Confirmation') }}',
                    confirmed: '{{ __('Confirmed') }}',
                    shipping: '{{ __('Shipping') }}',
                    completed: '{{ __('Completed') }}',
                    cancelled: '{{ __('Cancelled') }}'
                };
                return map[status] || status;
            },
            statusBadgeClass(status) {
                const map = {
                    pending: 'bg-amber-50 text-amber-700 ring-amber-600/20',
                    confirmed: 'bg-blue-50 text-blue-700 ring-blue-600/20',
                    shipping: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                    completed: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                    cancelled: 'bg-rose-50 text-rose-700 ring-rose-600/20'
                };
                return map[status] || 'bg-gray-50 text-gray-700 ring-gray-600/20';
            }
        }"
    >
        {{-- Header --}}
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900">
                    {{ __('Admin Dashboard') }}
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    {{ __('Overview of store orders and net revenue (excluding shipping fees).') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('admin.categories.index') }}"
                    class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-50"
                >
                    {{ __('Manage Categories') }}
                </a>
                <a
                    href="{{ route('admin.books.index') }}"
                    class="inline-flex items-center rounded-lg bg-gray-900 px-3.5 py-2 text-sm font-medium text-white shadow-xs hover:bg-gray-800"
                >
                    {{ __('Manage Books') }}
                </a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
                <p class="text-sm font-medium text-gray-500">{{ __('Total Orders') }}</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($totalOrdersCount) }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
                <p class="text-sm font-medium text-gray-500">{{ __('Completed Revenue (excl. shipping)') }}</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($totalRevenue) }} ₫</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
                <p class="text-sm font-medium text-gray-500">{{ __('Pending Confirmation') }}</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($pendingCount) }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
                <p class="text-sm font-medium text-gray-500">{{ __('In Progress / Shipping') }}</p>
                <p class="mt-2 text-2xl font-bold text-indigo-600">{{ number_format($shippingCount) }}</p>
            </div>
        </div>

        {{-- Filter & Search Bar --}}
        <div class="mb-6 flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    @click="statusFilter = 'all'"
                    :class="statusFilter === 'all' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('All') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'pending'"
                    :class="statusFilter === 'pending' ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Pending Confirmation') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'confirmed'"
                    :class="statusFilter === 'confirmed' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Confirmed') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'shipping'"
                    :class="statusFilter === 'shipping' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Shipping') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'completed'"
                    :class="statusFilter === 'completed' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Completed') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'cancelled'"
                    :class="statusFilter === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Cancelled') }}
                </button>
            </div>

            <div class="w-full sm:w-72">
                <input
                    type="text"
                    x-model="searchQuery"
                    placeholder="{{ __('Search order code, customer...') }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none"
                >
            </div>
        </div>

        {{-- Orders Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3.5">{{ __('Order Code') }}</th>
                            <th class="px-4 py-3.5">{{ __('Customer') }}</th>
                            <th class="px-4 py-3.5">{{ __('Items') }}</th>
                            <th class="px-4 py-3.5">{{ __('Merchandise Subtotal') }}</th>
                            <th class="px-4 py-3.5">{{ __('Total (incl. shipping)') }}</th>
                            <th class="px-4 py-3.5">{{ __('Status') }}</th>
                            <th class="px-4 py-3.5">{{ __('Created At') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        <template x-for="order in filteredOrders" :key="order.id">
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-gray-900" x-text="order.code"></td>
                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-gray-900" x-text="order.customer_name"></div>
                                    <div class="text-xs text-gray-500" x-text="order.customer_phone"></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-gray-600" x-text="order.items_count"></td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium text-gray-900" x-text="formatVnd(order.subtotal)"></td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-gray-600" x-text="formatVnd(order.total)"></td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                                        :class="statusBadgeClass(order.status)"
                                        x-text="statusLabel(order.status)"
                                    ></span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-gray-500" x-text="order.created_at"></td>
                            </tr>
                        </template>
                        <tr x-show="filteredOrders.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">
                                {{ __('No matching orders found.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection