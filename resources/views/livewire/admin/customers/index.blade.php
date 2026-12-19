<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">
            {{ __('Customer management') }}
        </h1>
        <p class="mt-1 text-sm text-ink-muted">
            {{ __('View customer accounts, order counts, and purchase history (read-only).') }}
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-line bg-surface p-5">
            <p class="text-sm text-ink-muted">{{ __('Total customers') }}</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ number_format($stats['total'], 0, ',', '.') }}</p>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-5">
            <p class="text-sm text-ink-muted">{{ __('Customers with orders') }}</p>
            <p class="mt-2 text-2xl font-bold text-navy">{{ number_format($stats['with_orders'], 0, ',', '.') }}</p>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-5">
            <p class="text-sm text-ink-muted">{{ __('New this month') }}</p>
            <p class="mt-2 text-2xl font-bold text-success">{{ number_format($stats['new_this_month'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-line bg-surface">
        <div class="flex flex-col gap-4 border-b border-line px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="text-base font-semibold text-ink">
                {{ __('Customer list') }}
            </h2>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="{{ __('Search by name, email, or phone') }}"
                    class="sm:w-64"
                />

                <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                    @foreach ([
                        'all' => __('All') . ' (' . $stats['total'] . ')',
                        'ordered' => __('Has orders') . ' (' . $stats['with_orders'] . ')',
                        'none' => __('No orders') . ' (' . max(0, $stats['total'] - $stats['with_orders']) . ')',
                    ] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('filter', '{{ $key }}')"
                            @class([
                                'cursor-pointer rounded-full border px-3 py-1.5 transition',
                                'border-brand bg-brand text-on-brand' => $filter === $key,
                                'border-line bg-paper text-ink-muted hover:text-ink' => $filter !== $key,
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-paper text-xs font-semibold uppercase tracking-wide text-ink-muted">
                    <tr>
                        <th class="px-5 py-3">{{ __('Customer') }}</th>
                        <th class="px-5 py-3">{{ __('Phone') }}</th>
                        <th class="px-5 py-3">{{ __('Registered at') }}</th>
                        <th class="px-5 py-3 text-center">{{ __('Orders') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('Total spent') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($customers as $customer)
                        <tr class="transition hover:bg-paper">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-ink">{{ $customer->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $customer->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-ink-muted">
                                {{ $customer->phone ?: '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-ink-muted">
                                {{ $customer->created_at?->format('d/m/Y') }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-navy font-medium">{{ $customer->orders_count }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-medium text-ink">
                                {{ number_format((int) ($customer->total_spent ?? 0), 0, ',', '.') }} đ
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <flux:button
                                    size="sm"
                                    variant="outline"
                                    wire:click="openCustomer({{ $customer->id }})"
                                >
                                    {{ __('View details') }}
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-ink-muted">
                                {{ __('No customers found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="border-t border-line px-5 py-3">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    {{-- Khung chi tiết chỉ đọc + lịch sử đơn --}}
    @if ($selectedCustomer)
        <div
            role="dialog"
            aria-modal="true"
            wire:keydown.escape.window="closeCustomer"
            class="fixed inset-0 z-50 flex items-center justify-center bg-night/60 p-4"
            wire:click.self="closeCustomer"
        >
            <div class="max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-line bg-surface p-6 text-ink">
                <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                    <div>
                        <h2 class="text-lg font-bold text-ink">{{ $selectedCustomer->name }}</h2>
                        <p class="text-sm text-ink-muted">{{ $selectedCustomer->email }}</p>
                    </div>
                    <flux:button size="sm" variant="ghost" wire:click="closeCustomer">
                        {{ __('Close') }}
                    </flux:button>
                </div>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-xl border border-line bg-paper p-3">
                        <dt class="text-xs text-ink-muted">{{ __('Phone') }}</dt>
                        <dd class="mt-1 font-medium text-ink">{{ $selectedCustomer->phone ?: '—' }}</dd>
                    </div>
                    <div class="rounded-xl border border-line bg-paper p-3">
                        <dt class="text-xs text-ink-muted">{{ __('Orders') }}</dt>
                        <dd class="mt-1 font-medium text-navy">{{ $selectedCustomer->orders_count }}</dd>
                    </div>
                    <div class="rounded-xl border border-line bg-paper p-3">
                        <dt class="text-xs text-ink-muted">{{ __('Total spent') }}</dt>
                        <dd class="mt-1 font-medium text-ink">
                            {{ number_format((int) ($selectedCustomer->total_spent ?? 0), 0, ',', '.') }} đ
                        </dd>
                    </div>
                </dl>

                <div class="mt-6">
                    <h3 class="text-sm font-semibold text-ink">{{ __('Order history') }}</h3>
                    <div class="mt-3 overflow-x-auto rounded-xl border border-line">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line bg-paper text-xs uppercase text-ink-muted">
                                <tr>
                                    <th class="px-4 py-2.5">{{ __('Order code') }}</th>
                                    <th class="px-4 py-2.5">{{ __('Date') }}</th>
                                    <th class="px-4 py-2.5">{{ __('Status') }}</th>
                                    <th class="px-4 py-2.5 text-right">{{ __('Total') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono text-xs font-medium text-navy">
                                            @if (Route::has('admin.orders.show'))
                                                <a href="{{ route('admin.orders.show', $order->code) }}" class="hover:underline">
                                                    {{ $order->code }}
                                                </a>
                                            @else
                                                {{ $order->code }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 text-ink-muted">{{ $order->created_at?->format('d/m/Y') }}</td>
                                        <td class="px-4 py-2.5 text-ink">{{ $order->statusLabel() }}</td>
                                        <td class="px-4 py-2.5 text-right font-medium text-ink">
                                            {{ number_format((int) $order->total, 0, ',', '.') }} đ
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-ink-muted">
                                            {{ __('No orders yet.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>