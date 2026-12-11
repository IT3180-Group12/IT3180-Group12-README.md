@extends('layouts.shop')

@section('content')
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
            isTerminalStatus(status) {
                return status === 'completed' || status === 'cancelled';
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
                    pending: 'bg-surface text-warning ring-line',
                    confirmed: 'bg-navy-soft text-navy ring-line',
                    shipping: 'bg-navy-soft text-navy ring-line',
                    completed: 'bg-surface text-success ring-line',
                    cancelled: 'bg-surface text-danger ring-line'
                };
                return map[status] || 'bg-surface text-ink-muted ring-line';
            }
        }"
    >
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-medium text-success">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-medium text-danger">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Header --}}
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">
                    {{ __('Admin Dashboard') }}
                </h1>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ __('Overview of store orders and net revenue (excluding shipping fees).') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    href="{{ route('admin.categories.index') }}"
                    class="inline-flex items-center rounded-lg border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink hover:bg-paper"
                >
                    {{ __('Manage Categories') }}
                </a>
                <a
                    href="{{ route('admin.books.index') }}"
                    class="inline-flex items-center rounded-lg bg-brand px-3.5 py-2 text-sm font-medium text-on-brand hover:opacity-90"
                >
                    {{ __('Manage Books') }}
                </a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-line bg-surface p-5">
                <p class="text-sm font-medium text-ink-muted">{{ __('Total Orders') }}</p>
                <p class="mt-2 text-2xl font-bold text-ink">{{ number_format($totalOrdersCount) }}</p>
            </div>

            <div class="rounded-xl border border-line bg-surface p-5">
                <p class="text-sm font-medium text-ink-muted">{{ __('Completed Revenue (excl. shipping)') }}</p>
                <p class="mt-2 text-2xl font-bold text-success">{{ number_format($totalRevenue) }} ₫</p>
            </div>

            <div class="rounded-xl border border-line bg-surface p-5">
                <p class="text-sm font-medium text-ink-muted">{{ __('Pending Confirmation') }}</p>
                <p class="mt-2 text-2xl font-bold text-warning">{{ number_format($pendingCount) }}</p>
            </div>

            <div class="rounded-xl border border-line bg-surface p-5">
                <p class="text-sm font-medium text-ink-muted">{{ __('In Progress / Shipping') }}</p>
                <p class="mt-2 text-2xl font-bold text-navy">{{ number_format($shippingCount) }}</p>
            </div>
        </div>

        {{-- Filter & Search Bar --}}
        <div class="mb-6 flex flex-col gap-4 rounded-xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    @click="statusFilter = 'all'"
                    :class="statusFilter === 'all' ? 'bg-brand text-on-brand' : 'bg-paper text-ink-muted hover:text-ink border border-line'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('All') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'pending'"
                    :class="statusFilter === 'pending' ? 'bg-brand text-on-brand' : 'bg-paper text-warning hover:opacity-80 border border-line'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Pending Confirmation') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'confirmed'"
                    :class="statusFilter === 'confirmed' ? 'bg-brand text-on-brand' : 'bg-paper text-navy hover:opacity-80 border border-line'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Confirmed') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'shipping'"
                    :class="statusFilter === 'shipping' ? 'bg-brand text-on-brand' : 'bg-paper text-navy hover:opacity-80 border border-line'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Shipping') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'completed'"
                    :class="statusFilter === 'completed' ? 'bg-brand text-on-brand' : 'bg-paper text-success hover:opacity-80 border border-line'"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                >
                    {{ __('Completed') }}
                </button>
                <button
                    type="button"
                    @click="statusFilter = 'cancelled'"
                    :class="statusFilter === 'cancelled' ? 'bg-brand text-on-brand' : 'bg-paper text-danger hover:opacity-80 border border-line'"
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
                    class="w-full rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink placeholder-ink-muted focus:border-brand focus:outline-none"
                >
            </div>
        </div>

        {{-- Orders Table --}}
        <div class="overflow-hidden rounded-xl border border-line bg-surface">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-paper text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="px-4 py-3.5">{{ __('Order Code') }}</th>
                            <th class="px-4 py-3.5">{{ __('Customer') }}</th>
                            <th class="px-4 py-3.5">{{ __('Items') }}</th>
                            <th class="px-4 py-3.5">{{ __('Merchandise Subtotal') }}</th>
                            <th class="px-4 py-3.5">{{ __('Total (incl. shipping)') }}</th>
                            <th class="px-4 py-3.5">{{ __('Status') }}</th>
                            <th class="px-4 py-3.5">{{ __('Update Status') }}</th>
                            <th class="px-4 py-3.5">{{ __('Created At') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        <template x-for="order in filteredOrders" :key="order.id">
                            <tr class="hover:bg-paper">
                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-ink" x-text="order.code"></td>
                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-ink" x-text="order.customer_name"></div>
                                    <div class="text-xs text-ink-muted" x-text="order.customer_phone"></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-ink-muted" x-text="order.items_count"></td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-medium text-ink" x-text="formatVnd(order.subtotal)"></td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-ink-muted" x-text="formatVnd(order.total)"></td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                                        :class="statusBadgeClass(order.status)"
                                        x-text="statusLabel(order.status)"
                                    ></span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <form
                                        :action="order.update_url"
                                        method="POST"
                                        class="flex items-center gap-2"
                                        x-data="{ nextStatus: order.status }"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="status"
                                            x-model="nextStatus"
                                            :disabled="isTerminalStatus(order.status)"
                                            class="rounded-lg border border-line bg-paper px-2.5 py-1.5 text-xs text-ink focus:border-brand focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            <option value="pending">{{ __('Pending Confirmation') }}</option>
                                            <option value="confirmed">{{ __('Confirmed') }}</option>
                                            <option value="shipping">{{ __('Shipping') }}</option>
                                            <option value="completed">{{ __('Completed') }}</option>
                                            <option value="cancelled">{{ __('Cancelled') }}</option>
                                        </select>
                                        <button
                                            type="submit"
                                            :disabled="isTerminalStatus(order.status)"
                                            class="cursor-pointer rounded-lg bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                                        >
                                            {{ __('Save') }}
                                        </button>
                                    </form>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs text-ink-muted" x-text="order.created_at"></td>
                            </tr>
                        </template>
                        <tr x-show="filteredOrders.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-sm text-ink-muted">
                                {{ __('No matching orders found.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection