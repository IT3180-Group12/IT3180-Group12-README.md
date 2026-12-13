@extends('layouts.shop')

@section('content')
    @php
        use App\Models\BookCover;
        use App\Models\Order;

        $isCancelled = $order->status === Order::STATUS_CANCELLED;

        $statusLabel = match ($order->status) {
            Order::STATUS_PENDING => __('Pending'),
            Order::STATUS_CONFIRMED => __('Confirmed'),
            Order::STATUS_SHIPPING => __('Shipping'),
            Order::STATUS_COMPLETED => __('Completed'),
            Order::STATUS_CANCELLED => __('Cancelled'),
            default => __($order->statusLabel()),
        };

        $paymentMethodLabel = match ($order->payment_method) {
            'cod' => __('Cash on delivery (COD)'),
            'bank_qr', 'qr' => __('Bank transfer (QR)'),
            default => __($order->paymentMethodLabel()),
        };

        $paymentStatusLabel = match ($order->payment_status) {
            'paid' => __('Paid'),
            'unpaid', 'pending' => __('Unpaid'),
            default => __($order->paymentStatusLabel()),
        };

        $currentStep = match ($order->status) {
            Order::STATUS_PENDING => 1,
            Order::STATUS_CONFIRMED => 2,
            Order::STATUS_SHIPPING => 3,
            Order::STATUS_COMPLETED => 4,
            default => 0,
        };

        $steps = [
            ['label' => __('Order placed'), 'sub' => $order->created_at?->format('d/m/Y H:i')],
            ['label' => __('Pending'), 'sub' => $currentStep > 1 ? __('Confirmed') : __('Pending')],
            ['label' => __('Shipping'), 'sub' => $currentStep === 3 ? __('Shipping in progress') : ($currentStep > 3 ? __('Delivered') : '')],
            ['label' => __('Completed'), 'sub' => $currentStep === 4 ? ($order->updated_at?->format('d/m/Y H:i') ?? __('Delivered successfully')) : ''],
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-6">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-ink-muted">
            <a href="{{ route('dashboard') }}#don-mua" class="hover:text-brand">{{ __('My orders') }}</a>
            <span>›</span>
            <span class="text-ink">{{ __('Order details') }}</span>
        </nav>

        {{-- Tiêu đề + Badge trạng thái --}}
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-ink">{{ __('Order details #:code', ['code' => $order->code]) }}</h1>
            <span class="rounded-full px-3 py-1 text-xs font-medium {{ $isCancelled ? 'bg-surface text-ink-muted' : 'bg-brand/10 text-brand' }}">
                {{ $statusLabel }}
            </span>
        </div>

        @if (session('status'))
            <div class="border border-brand/30 bg-surface px-4 py-3 text-[0.8125rem] text-brand">
                {{ __(session('status')) }}
            </div>
        @endif

        @error('order')
            <div class="border border-danger/30 bg-surface px-4 py-3 text-[0.8125rem] text-danger">
                {{ $message }}
            </div>
        @enderror

        {{-- Thanh tiến trình trạng thái --}}
        @if ($isCancelled)
            <div class="border border-line bg-surface px-6 py-5 text-sm text-ink">
                <p class="font-semibold text-brand">{{ __('This order has been cancelled') }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ __('Updated at :time', ['time' => $order->updated_at?->format('d/m/Y H:i')]) }}</p>
            </div>
        @else
            <div class="bg-surface px-6 py-7">
                <div class="grid grid-cols-2 gap-y-6 sm:grid-cols-4">
                    @foreach ($steps as $index => $step)
                        @php
                            $done = $index < $currentStep || ($currentStep === 4 && $index === 4);
                            $active = $index === $currentStep && $currentStep < 4;
                        @endphp
                        <div class="relative flex flex-col items-center text-center">
                            {{-- Đường nối ngang --}}
                            @if ($index > 0)
                                <span
                                    aria-hidden="true"
                                    class="absolute right-1/2 top-4 hidden h-0.5 w-full sm:block {{ $index <= $currentStep ? 'bg-brand' : 'bg-line' }}"
                                ></span>
                            @endif

                            {{-- Nút tròn trạng thái --}}
                            <span class="relative z-10 flex size-8 items-center justify-center rounded-full {{ $done ? 'bg-brand text-on-brand' : ($active ? 'border-2 border-brand bg-paper' : 'bg-line') }}">
                                @if ($done)
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                @endif
                            </span>

                            <p class="mt-3 text-[0.8125rem] font-semibold {{ ($done || $active) ? 'text-brand' : 'text-ink-muted' }}">
                                {{ $step['label'] }}
                            </p>
                            @if ($step['sub'])
                                <p class="mt-0.5 text-[0.6875rem] text-ink-muted">{{ $step['sub'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Hướng dẫn thanh toán / Mã QR chuyển khoản (tự hiện QR khi bank_qr + chưa thanh toán + chưa hủy) --}}
        <x-orders.payment-instructions :order="$order" class="rounded-none border border-line" />

        {{-- Nội dung chính 2 cột --}}
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            {{-- Cột trái: Địa chỉ + Sản phẩm đã đặt --}}
            <div class="space-y-6 lg:col-span-8">
                {{-- Địa chỉ nhận hàng --}}
                <section class="bg-surface p-6">
                    <h2 class="text-base font-bold text-ink">{{ __('Shipping address') }}</h2>
                    <div class="mt-3 space-y-1 text-[0.8125rem] text-ink">
                        <p class="font-medium">{{ $order->recipient_name }} · {{ $order->phone }}</p>
                        <p class="text-ink-muted">{{ $order->shipping_address }}</p>
                        @if ($order->note)
                            <p class="pt-1 text-xs text-ink-muted">{{ __('Note: :note', ['note' => $order->note]) }}</p>
                        @endif
                    </div>
                </section>

                {{-- Sản phẩm đã đặt --}}
                <section class="bg-surface p-6">
                    <h2 class="text-base font-bold text-ink">{{ __('Ordered items') }}</h2>

                    <div class="mt-4 hidden grid-cols-[minmax(0,1fr)_5.625rem_7.5rem] border-b border-line pb-2.5 text-xs text-ink-muted sm:grid">
                        <div>{{ __('Product') }}</div>
                        <div class="text-center">{{ __('Quantity') }}</div>
                        <div class="text-right">{{ __('Total') }}</div>
                    </div>

                    <div class="divide-y divide-line">
                        @foreach ($order->items as $item)
                            @php
                                $book = $item->book;
                                $bookUrl = $book ? route('books.show', $book->slug) : route('books.index');
                                $coverUrl = $book ? $book->coverUrl() : asset('images/book-placeholder.svg');
                                $coverLabel = match ($item->cover_type) {
                                    'paperback', 'soft' => __('Paperback'),
                                    'hardcover', 'hard' => __('Hardcover'),
                                    default => __(BookCover::labelForType($item->cover_type)),
                                };
                            @endphp
                            <div class="grid grid-cols-1 items-center gap-3 py-4 text-[0.8125rem] sm:grid-cols-[minmax(0,1fr)_5.625rem_7.5rem]">
                                <a href="{{ $bookUrl }}" class="flex min-w-0 items-center gap-4">
                                    <img src="{{ $coverUrl }}" alt="{{ $item->book_title }}" class="h-16 w-11 shrink-0 bg-paper object-cover">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink hover:text-brand">{{ $item->book_title }}</p>
                                        <p class="mt-0.5 text-[0.6875rem] text-ink-muted">
                                            {{ $book?->author ? $book->author . ' · ' : '' }}{{ $coverLabel }}
                                        </p>
                                        <p class="mt-1.5 text-brand">{{ number_format($item->unit_price, 0, ',', '.') }} đ</p>
                                    </div>
                                </a>

                                <div class="text-ink sm:text-center">
                                    <span class="sm:hidden text-ink-muted">{{ __('Quantity:') }} </span>{{ $item->quantity }}
                                </div>

                                <div class="font-semibold text-brand sm:text-right">
                                    {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} đ
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Cột phải: Tổng kết đơn hàng + Nút hủy --}}
            <div class="space-y-4 lg:col-span-4">
                <section class="bg-surface p-6">
                    <h2 class="text-base font-bold text-ink">{{ __('Order summary') }}</h2>

                    <dl class="mt-4 space-y-2.5 text-[0.8125rem]">
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('Subtotal') }}</dt>
                            <dd class="text-ink">{{ number_format($order->subtotal, 0, ',', '.') }} đ</dd>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('Shipping fee') }}</dt>
                            <dd class="text-ink">{{ number_format($order->shipping_fee, 0, ',', '.') }} đ</dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-line pt-4">
                        <div class="flex items-baseline justify-between">
                            <span class="text-sm font-bold text-ink">{{ __('Total payment') }}</span>
                            <span class="text-xl font-bold text-brand">{{ number_format($order->total, 0, ',', '.') }} đ</span>
                        </div>
                        <p class="mt-2 text-xs text-ink-muted">
                            {{ $paymentMethodLabel }} · {{ $paymentStatusLabel }}
                        </p>
                    </div>
                </section>

                @if ($order->canBeCancelledByCustomer())
                    <div x-data="{ confirmCancel: false }" class="space-y-2.5">
                        <button
                            type="button"
                            @click="confirmCancel = !confirmCancel"
                            class="w-full cursor-pointer border border-brand bg-paper py-2.5 text-[0.8125rem] font-medium text-brand transition hover:bg-brand hover:text-on-brand"
                        >
                            {{ __('Cancel order') }}
                        </button>

                        <div
                            x-cloak
                            x-show="confirmCancel"
                            class="space-y-3 border border-line bg-surface p-4 text-[0.8125rem]"
                        >
                            <p class="font-medium text-ink">
                                {{ __('Are you sure you want to cancel this order?') }}
                            </p>

                            <div class="flex items-center gap-2">
                                <form action="{{ route('orders.cancel', $order->code) }}" method="POST" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="w-full cursor-pointer bg-brand px-3 py-2 text-xs font-medium text-on-brand hover:bg-brand-hover"
                                    >
                                        {{ __('Confirm cancellation') }}
                                    </button>
                                </form>

                                <button
                                    type="button"
                                    @click="confirmCancel = false"
                                    class="cursor-pointer border border-line bg-paper px-3 py-2 text-xs font-medium text-ink hover:bg-surface"
                                >
                                    {{ __('Keep order') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection