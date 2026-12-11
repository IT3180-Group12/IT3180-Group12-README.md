@extends('layouts.shop')

@section('content')
    @php
        $allOrders = collect($orders ?? []);

        // BR-12: Doanh thu = tổng tiền hàng (subtotal), không gồm phí ship, chỉ tính đơn "Hoàn thành"
        $completedOrders = $allOrders->filter(function ($order) {
            return ($order->status ?? '') === 'completed';
        });

        $revenue = $completedOrders->sum(function ($order) {
            if (!is_null($order->subtotal ?? null)) {
                return (int) $order->subtotal;
            }

            if (isset($order->items) && count($order->items)) {
                return collect($order->items)->sum(function ($item) {
                    $qty = (int) ($item->quantity ?? 1);
                    $price = (int) ($item->unit_price ?? $item->price ?? 0);
                    return $qty * $price;
                });
            }

            $total = (int) ($order->total_amount ?? $order->total ?? 0);
            $shipping = (int) ($order->shipping_fee ?? 0);
            return max(0, $total - $shipping);
        });

        $totalOrdersCount = $stats['total_orders'] ?? $allOrders->count();
        $pendingConfirmationCount = $stats['pending_confirmation']
            ?? $allOrders->where('status', 'pending')->count();
        $awaitingShipmentCount = $stats['awaiting_shipment']
            ?? $allOrders->where('status', 'confirmed')->count();

        $statusTabs = [
            'all' => __('All'),
            'unpaid' => __('Awaiting payment'),
            'pending' => __('Awaiting confirmation'),
            'confirmed' => __('Awaiting shipment'),
            'shipping' => __('In transit'),
            'completed' => __('Completed'),
            'cancelled' => __('Cancelled'),
        ];

        $statusLabels = [
            'unpaid' => __('Awaiting payment'),
            'pending' => __('Awaiting confirmation'),
            'confirmed' => __('Awaiting shipment'),
            'shipping' => __('In transit'),
            'completed' => __('Completed'),
            'cancelled' => __('Cancelled'),
        ];
    @endphp

    <div
        class="mx-auto max-w-6xl"
        x-data="{
            status: @js(session('status')),
            activeStatus: @js(request('status', 'all')),
            search: @js(request('q', '')),
            init() {
                if (this.status) {
                    setTimeout(() => this.status = null, 4000);
                }
            }
        }"
    >
        <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-12">

            {{-- Cột trái Sidebar Quản trị --}}
            <aside class="border-r border-line/80 pr-4 md:col-span-3">
                <div class="space-y-6">
                    <div>
                        <h2 class="mb-3 text-base font-bold text-ink">{{ __('Administration') }}</h2>
                        <nav class="space-y-2 text-sm">
                            <a
                                href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin') }}"
                                class="block py-1.5 {{ request()->is('admin') || request()->routeIs('admin.dashboard') ? 'font-bold text-[#9b1c31]' : 'text-ink-muted hover:text-ink' }}"
                            >
                                {{ __('Dashboard') }}
                            </a>
                            <a
                                href="{{ Route::has('admin.books.index') ? route('admin.books.index') : url('/admin/books') }}"
                                class="block py-1.5 {{ request()->is('admin/books*') || request()->routeIs('admin.books.*') ? 'font-bold text-[#9b1c31]' : 'text-ink-muted hover:text-ink' }}"
                            >
                                {{ __('Book catalog') }}
                            </a>
                        </nav>
                    </div>

                    <div class="border-t border-line pt-4">
                        <a
                            href="{{ Route::has('admin.orders.index') ? route('admin.orders.index') : url('/admin/orders') }}"
                            class="block py-1.5 text-sm {{ request()->is('admin/orders*') || request()->routeIs('admin.orders.*') ? 'font-bold text-[#9b1c31]' : 'text-ink-muted hover:text-ink' }}"
                        >
                            {{ __('Orders') }}
                        </a>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="pt-8">
                        @csrf
                        <button
                            type="submit"
                            class="flex w-full cursor-pointer items-center justify-center gap-2 border border-line py-2 text-sm text-ink-muted hover:border-brand hover:text-brand"
                        >
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4H5v16h4m7-4 4-4-4-4m4 4H9" />
                            </svg>
                            {{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Cột phải Content --}}
            <main class="space-y-6 md:col-span-9">
                {{-- Flash message --}}
                <div
                    x-cloak
                    x-show="status"
                    class="flex items-center justify-between border border-brand/30 bg-white px-4 py-3 text-[13px] text-brand"
                >
                    <span x-text="status"></span>
                    <button
                        type="button"
                        @click="status = null"
                        aria-label="{{ __('Close notification') }}"
                        class="cursor-pointer pl-4 text-base leading-none hover:opacity-75"
                    >&times;</button>
                </div>

                {{-- 4 thẻ KPI tổng quan --}}
                <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="border border-line/60 bg-[#f3efea] px-5 py-4">
                        <p class="text-sm font-medium text-ink">{{ __('Total orders') }}</p>
                        <p class="mt-3 text-center text-lg font-medium text-ink">
                            {{ number_format($totalOrdersCount, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="border border-line/60 bg-[#f3efea] px-5 py-4">
                        <p class="text-sm font-medium text-ink">{{ __('Revenue') }}</p>
                        <p class="mt-3 text-center text-lg font-medium text-ink">
                            {{ number_format($revenue, 0, ',', '.') }} ₫
                        </p>
                    </div>

                    <div class="border border-line/60 bg-[#f3efea] px-5 py-4">
                        <p class="text-sm font-medium text-ink">{{ __('Awaiting confirmation') }}</p>
                        <p class="mt-3 text-center text-lg font-medium text-ink">
                            {{ number_format($pendingConfirmationCount, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="border border-line/60 bg-[#f3efea] px-5 py-4">
                        <p class="text-sm font-medium text-ink">{{ __('Awaiting shipment') }}</p>
                        <p class="mt-3 text-center text-lg font-medium text-ink">
                            {{ number_format($awaitingShipmentCount, 0, ',', '.') }}
                        </p>
                    </div>
                </section>

                {{-- Thanh lọc trạng thái đơn hàng --}}
                <div class="border-y border-line/80 bg-[#f3efea] px-4 py-2.5">
                    <nav class="flex flex-wrap items-center justify-between gap-3 text-sm">
                        @foreach ($statusTabs as $tabKey => $tabLabel)
                            <button
                                type="button"
                                @click="activeStatus = '{{ $tabKey }}'"
                                class="cursor-pointer py-0.5 transition"
                                :class="activeStatus === '{{ $tabKey }}' ? 'font-bold text-[#9b1c31]' : 'text-ink hover:text-[#9b1c31]'"
                            >
                                {{ $tabLabel }}
                            </button>
                        @endforeach
                    </nav>
                </div>

                {{-- Ô tìm kiếm đơn hàng --}}
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
                        </svg>
                    </span>
                    <input
                        type="text"
                        x-model.debounce.200ms="search"
                        placeholder="{{ __('Search by book title, publisher, order ID') }}"
                        class="w-full border border-line/60 bg-[#f3efea] py-2.5 pr-4 pl-10 text-sm text-ink placeholder:text-ink-muted focus:border-brand focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- Bảng danh sách đơn hàng --}}
                <div class="space-y-3">
                    <div class="hidden grid-cols-12 border-b border-line/80 px-4 pb-2 text-xs font-medium text-ink md:grid">
                        <div class="col-span-1">{{ __('ID') }}</div>
                        <div class="col-span-5">{{ __('Product') }}</div>
                        <div class="col-span-2 text-center">{{ __('Quantity') }}</div>
                        <div class="col-span-2 text-center">{{ __('Total') }}</div>
                        <div class="col-span-2 text-center">{{ __('Order status') }}</div>
                    </div>

                    @forelse ($allOrders as $order)
                        @php
                            $orderStatus = $order->status ?? 'pending';
                            $searchHaystack = strtolower(
                                ($order->id ?? '') . ' ' .
                                ($order->code ?? '') . ' ' .
                                collect($order->items ?? [])->map(fn ($item) => ($item->book->title ?? $item->title ?? '') . ' ' . ($item->book->publisher->name ?? ''))->implode(' ')
                            );
                            $orderDetailUrl = Route::has('admin.orders.show')
                                ? route('admin.orders.show', $order)
                                : url('/admin/orders/' . $order->id);
                        @endphp

                        <a
                            href="{{ $orderDetailUrl }}"
                            x-show="(activeStatus === 'all' || activeStatus === @js($orderStatus)) && (!search.trim() || @js($searchHaystack).includes(search.trim().toLowerCase()))"
                            class="block border border-line/60 bg-[#f3efea] px-4 py-4 transition hover:border-brand/50"
                        >
                            <div class="grid grid-cols-1 items-center gap-4 md:grid-cols-12">
                                <div class="text-sm font-medium text-ink md:col-span-1">
                                    {{ $order->code ?? $order->id }}
                                </div>

                                <div class="space-y-3 md:col-span-7">
                                    @foreach ($order->items ?? [] as $item)
                                        @php
                                            $book = $item->book ?? null;
                                            $coverUrl = $book?->cover_url ?? $book?->image_url ?? null;
                                            $coverTypeLabel = match ($item->cover_type ?? $item->variant ?? '') {
                                                'hardcover' => __('Hardcover'),
                                                'paperback' => __('Paperback'),
                                                default => $item->cover_type ?? '',
                                            };
                                        @endphp
                                        <div class="grid grid-cols-12 items-center gap-3">
                                            <div class="col-span-9 flex items-start gap-3">
                                                @if ($coverUrl)
                                                    <img
                                                        src="{{ $coverUrl }}"
                                                        alt="{{ $book->title ?? $item->title ?? '' }}"
                                                        class="h-16 w-12 shrink-0 border border-line/60 object-cover"
                                                    >
                                                @else
                                                    <div class="flex h-16 w-12 shrink-0 items-center justify-center border border-line/60 bg-white text-[10px] text-ink-muted">
                                                        Book
                                                    </div>
                                                @endif

                                                <div class="min-w-0 text-xs">
                                                    <p class="truncate font-medium text-ink">
                                                        {{ $book->title ?? $item->title ?? '—' }}
                                                    </p>
                                                    @if ($coverTypeLabel)
                                                        <p class="mt-0.5 text-[11px] text-ink-muted">{{ $coverTypeLabel }}</p>
                                                    @endif
                                                    <p class="mt-1.5 font-medium text-[#9b1c31]">
                                                        {{ number_format($item->unit_price ?? $item->price ?? 0, 0, ',', '.') }} ₫
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="col-span-3 text-center text-xs text-ink">
                                                {{ $item->quantity ?? 1 }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="text-sm font-medium text-[#9b1c31] md:col-span-2 md:text-center">
                                    {{ number_format($order->total_amount ?? $order->total ?? 0, 0, ',', '.') }} ₫
                                </div>

                                <div class="text-xs font-medium text-[#9b1c31] md:col-span-2 md:text-center">
                                    {{ $statusLabels[$orderStatus] ?? $orderStatus }}
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="border border-line/60 bg-[#f3efea] px-4 py-8 text-center text-sm text-ink-muted">
                            {{ __('No orders found matching your current filter.') }}
                        </div>
                    @endforelse
                </div>
            </main>

        </div>
    </div>
@endsection