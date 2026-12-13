@php
    $tabs = [
        'all' => __('All'),
        'pending' => __('Pending'),
        'confirmed' => __('Confirmed'),
        'shipping' => __('Shipping'),
        'completed' => __('Completed'),
        'cancelled' => __('Cancelled'),
    ];
@endphp

<div
    class="w-full max-w-4xl space-y-4"
    x-data="{
        tab: 'all',
        q: '',
        matches(status, searchText) {
            const tabOk = this.tab === 'all' || status === this.tab;
            const term = this.q.trim().toLowerCase();
            const qOk = !term || searchText.includes(term);
            return tabOk && qOk;
        },
        get visibleCount() {
            const term = this.q.trim().toLowerCase();
            return this.items.filter(o =>
                (this.tab === 'all' || o.status === this.tab) &&
                (!term || o.search.includes(term))
            ).length;
        },
        items: @js(collect($orders)->map(fn ($o) => [
            'status' => $o['status_key'],
            'search' => mb_strtolower(
                $o['code'] . ' ' . collect($o['items'])->map(fn ($i) => $i['title'] . ' ' . $i['publisher'])->implode(' ')
            ),
        ])->values()),
    }"
>
    {{-- Thanh lọc trạng thái --}}
    <div class="grid grid-cols-3 bg-white text-[0.8125rem] sm:grid-cols-6">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                @click="tab = '{{ $key }}'"
                class="cursor-pointer border-b-2 px-2 py-3.5 text-center transition-colors"
                :class="tab === '{{ $key }}' ? 'border-brand font-semibold text-brand' : 'border-transparent text-ink hover:text-brand'"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Ô tìm kiếm đơn hàng --}}
    <div class="relative bg-[#ece8e1]">
        <svg class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
        </svg>
        <input
            type="search"
            x-model="q"
            placeholder="{{ __('Search by book title, publisher, or order code') }}"
            class="w-full bg-transparent py-2.5 pl-11 pr-4 text-[0.8125rem] text-ink placeholder:text-ink-muted focus:outline-none"
        >
    </div>

    {{-- Tiêu đề bảng --}}
    <div class="hidden items-center bg-white px-5 py-3 text-[0.8125rem] font-medium text-ink md:grid md:grid-cols-[7.5rem_minmax(0,1fr)_5rem_7.1875rem_8.4375rem] md:gap-4">
        <div>{{ __('ID') }}</div>
        <div>{{ __('Product') }}</div>
        <div class="text-center">{{ __('Quantity') }}</div>
        <div class="text-center">{{ __('Total') }}</div>
        <div class="text-center">{{ __('Order status') }}</div>
    </div>

    {{-- Danh sách đơn hàng --}}
    <div class="space-y-3">
        @foreach ($orders as $order)
            @php
                $searchText = mb_strtolower(
                    $order['code'] . ' ' . collect($order['items'])->map(fn ($i) => $i['title'] . ' ' . $i['publisher'])->implode(' ')
                );
            @endphp
            <div
                x-show="matches(@js($order['status_key']), @js($searchText))"
                class="grid grid-cols-1 items-center gap-4 bg-[#ece8e1] px-5 py-4 text-[0.8125rem] md:grid-cols-[7.5rem_minmax(0,1fr)_5rem_7.1875rem_8.4375rem]"
            >
                {{-- Mã đơn hàng --}}
                <div>
                    <a href="{{ $order['detail_url'] }}" class="font-medium text-ink hover:text-brand">
                        {{ $order['code'] }}
                    </a>
                </div>

                {{-- Danh sách sản phẩm + Số lượng từng cuốn --}}
                <div class="space-y-3 md:col-span-2">
                    @foreach ($order['items'] as $item)
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 md:grid-cols-[minmax(0,1fr)_5rem] md:gap-4">
                            <a href="{{ $item['url'] }}" class="flex min-w-0 items-center gap-3.5">
                                <img src="{{ $item['cover_url'] }}" alt="{{ $item['title'] }}" class="h-16 w-11 shrink-0 bg-white object-cover">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-ink hover:text-brand">{{ $item['title'] }}</p>
                                    <p class="mt-0.5 text-[0.6875rem] text-ink-muted">
                                        {{ $item['publisher'] ? $item['publisher'] . ' · ' : '' }}{{ __($item['cover_type']) }}
                                    </p>
                                    <p class="mt-1 text-brand">{{ number_format($item['price'], 0, ',', '.') }} ₫</p>
                                </div>
                            </a>
                            <div class="text-right text-ink md:text-center">
                                <span class="md:hidden">×</span>{{ $item['qty'] }}
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tổng tiền --}}
                <div class="flex items-center justify-between border-t border-line/60 pt-2.5 md:block md:border-t-0 md:pt-0 md:text-center">
                    <span class="text-ink-muted md:hidden">{{ __('Total') }}:</span>
                    <a href="{{ $order['detail_url'] }}" class="font-medium text-brand hover:underline">
                        {{ number_format($order['total'], 0, ',', '.') }} ₫
                    </a>
                </div>

                {{-- Trạng thái đơn hàng --}}
                <div class="flex items-center justify-between md:block md:text-center">
                    <span class="text-ink-muted md:hidden">{{ __('Order status') }}:</span>
                    <a href="{{ $order['detail_url'] }}" class="block hover:opacity-80">
                        <span class="block font-medium text-brand">{{ __($order['status_label']) }}</span>
                        @if ($order['payment_status_label'])
                            <span class="mt-0.5 block text-[0.6875rem] text-ink-muted">{{ __($order['payment_status_label']) }}</span>
                        @endif
                    </a>
                </div>
            </div>
        @endforeach

        <div x-cloak x-show="visibleCount === 0" class="bg-white px-6 py-10 text-center text-sm text-ink-muted">
            {{ __('No orders found matching your current filter.') }}
        </div>
    </div>
</div>