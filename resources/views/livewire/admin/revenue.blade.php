<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Revenue') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ __('Completed orders revenue (excluding shipping fees).') }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach ([
                'daily' => __('By day'),
                'month' => __('By month (1..end)'),
                'monthly' => __('Monthly summary'),
                'range' => __('Date range'),
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="setMode('{{ $key }}')"
                    @class([
                        'cursor-pointer rounded-lg border px-3 py-1.5 text-sm font-medium transition',
                        'border-brand bg-brand/10 text-brand' => $mode === $key,
                        'border-line bg-surface text-ink-muted hover:text-ink' => $mode !== $key,
                    ])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="mb-6 flex flex-wrap items-end gap-4 rounded-xl border border-line bg-surface p-4">
        @if ($mode === 'daily')
            <div>
                <label class="block text-xs font-medium text-ink-muted">{{ __('Select a specific day') }}</label>
                <input type="date" wire:model.live="selectedDate"
                       class="mt-1 rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink">
            </div>
            @if ($selectedDate !== '')
                <button type="button" wire:click="$set('selectedDate', '')"
                        class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink hover:border-brand">
                    {{ __('Clear day filter (latest first)') }}
                </button>
            @endif
        @elseif ($mode === 'month')
            <div>
                <label class="block text-xs font-medium text-ink-muted">{{ __('Select month') }}</label>
                <input type="month" wire:model.live="selectedMonth"
                       class="mt-1 rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink">
            </div>
            <button type="button" wire:click="$set('sortDir', '{{ $sortDir === 'asc' ? 'desc' : 'asc' }}')"
                    class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink hover:border-brand">
                {{ $sortDir === 'asc' ? __('Order: Day 1 → End') : __('Order: End → Day 1') }}
            </button>
        @elseif ($mode === 'monthly')
            <button type="button" wire:click="$set('sortDir', '{{ $sortDir === 'asc' ? 'desc' : 'asc' }}')"
                    class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink hover:border-brand">
                {{ $sortDir === 'desc' ? __('Sort: Newest month first') : __('Sort: Oldest month first') }}
            </button>
        @elseif ($mode === 'range')
            <div>
                <label class="block text-xs font-medium text-ink-muted">{{ __('From date') }}</label>
                <input type="date" wire:model.live="fromDate"
                       class="mt-1 rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink">
            </div>
            <div>
                <label class="block text-xs font-medium text-ink-muted">{{ __('To date') }}</label>
                <input type="date" wire:model.live="toDate"
                       class="mt-1 rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink">
            </div>
            <button type="button" wire:click="$set('sortDir', '{{ $sortDir === 'asc' ? 'desc' : 'asc' }}')"
                    class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-sm text-ink hover:border-brand">
                {{ $sortDir === 'desc' ? __('Newest first') : __('Oldest first') }}
            </button>
        @endif
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Period revenue') }}</p>
            <p class="mt-2 text-2xl font-bold text-success">{{ number_format($periodRevenue, 0, ',', '.') }} đ</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Completed orders') }}</p>
            <p class="mt-2 text-2xl font-bold text-ink">{{ number_format($periodOrders, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Average order value') }}</p>
            <p class="mt-2 text-2xl font-bold text-navy">{{ number_format($avgOrderValue, 0, ',', '.') }} đ</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Peak period') }}</p>
            <p class="mt-2 text-lg font-bold text-ink">{{ $peakLabel }}</p>
            <p class="text-xs text-ink-muted">{{ number_format($peakRevenue, 0, ',', '.') }} đ</p>
        </div>
    </div>

    <section class="overflow-hidden rounded-xl border border-line bg-surface">
        @if ($mode === 'monthly')
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-paper text-left text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="px-5 py-3">{{ __('Month') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Completed orders') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Revenue') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($monthlyRows as $row)
                            <tr class="hover:bg-paper/60">
                                <td class="px-5 py-3 font-medium text-ink">{{ $row['label'] }}</td>
                                <td class="px-5 py-3 text-right text-ink-muted">{{ number_format($row['orders'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-success">{{ number_format($row['revenue'], 0, ',', '.') }} đ</td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button"
                                            wire:click="viewMonth('{{ $row['month'] }}')"
                                            class="cursor-pointer text-xs font-medium text-navy hover:underline">
                                        {{ __('View daily breakdown') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-ink-muted">{{ __('No revenue data.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-paper text-left text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="px-5 py-3">{{ __('Day') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Completed orders') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Revenue') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($dailyRows as $row)
                            <tr class="hover:bg-paper/60">
                                <td class="px-5 py-3 font-medium text-ink">{{ $row['label'] }}</td>
                                <td class="px-5 py-3 text-right text-ink-muted">{{ number_format($row['orders'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-success">{{ number_format($row['revenue'], 0, ',', '.') }} đ</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-8 text-center text-ink-muted">{{ __('No revenue data.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="mt-8 overflow-hidden rounded-xl border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <h2 class="text-base font-semibold text-ink">{{ __('Top 10 best-selling books') }}</h2>
            <p class="mt-0.5 text-xs text-ink-muted">
                {{ __('Ranked by quantity sold in non-cancelled orders for the selected period.') }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-paper text-left text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="w-16 px-5 py-3">#</th>
                        <th class="px-5 py-3">{{ __('Book') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('Quantity sold') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('Revenue') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($topBooks as $book)
                        <tr class="hover:bg-paper/60">
                            <td class="px-5 py-3 font-mono text-xs text-ink-muted">{{ $book['rank'] }}</td>
                            <td class="px-5 py-3 font-medium text-ink">{{ $book['title'] }}</td>
                            <td class="px-5 py-3 text-right text-ink-muted">{{ number_format($book['qty'], 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right font-semibold text-success">{{ number_format($book['revenue'], 0, ',', '.') }} đ</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-ink-muted">{{ __('No sales data.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
