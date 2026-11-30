@extends('layouts.shop')

@section('content')
    @php
        $steps = [
            ['label' => 'Đặt hàng'],
            ['label' => 'Đã xác nhận'],
            ['label' => 'Đang giao hàng'],
            ['label' => 'Hoàn thành'],
        ];

        $currentIndex = match ($order->status) {
            \App\Models\Order::STATUS_CONFIRMED => 1,
            \App\Models\Order::STATUS_SHIPPING => 2,
            \App\Models\Order::STATUS_COMPLETED => 3,
            default => 0,
        };

        $isCancelled = $order->status === \App\Models\Order::STATUS_CANCELLED;
    @endphp

    {{-- Breadcrumb --}}
    <nav aria-label="Điều hướng phân cấp" class="mb-4 text-sm text-zinc-500 dark:text-zinc-400">
        <a href="{{ route('dashboard') }}" class="hover:underline">Tài khoản</a>
        <span class="mx-1">/</span>
        <a href="{{ route('orders.index') }}" class="hover:underline">Đơn hàng của tôi</a>
        <span class="mx-1">/</span>
        <span class="text-zinc-900 dark:text-zinc-100">Chi tiết đơn hàng</span>
    </nav>

    {{-- Thông báo sau khi hủy đơn --}}
    @if (session('status'))
        <div role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-900/60 dark:bg-green-950/60 dark:text-green-300">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/60 dark:text-red-300">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">Chi tiết đơn hàng</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                Mã đơn: <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $order->code }}</span>
                · Đặt lúc {{ $order->created_at?->format('d/m/Y H:i') }}
            </p>
        </div>

        @if ($isCancelled)
            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-sm font-medium text-red-800 dark:bg-red-900/40 dark:text-red-300">
                Đã hủy
            </span>
        @else
            <span class="inline-flex rounded-full px-3 py-1 text-sm font-medium {{ $order->statusBadgeClasses() }}">
                {{ $order->statusLabel() }}
            </span>
        @endif
    </div>

    {{-- Tiến trình đơn hàng --}}
    <div class="mb-8 rounded-xl border border-zinc-200 p-5 dark:border-zinc-800">
        @if ($isCancelled)
            <div class="flex items-center gap-3 text-red-700 dark:text-red-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p class="font-medium">Đơn hàng đã bị hủy.</p>
            </div>
        @else
            <ol class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                @foreach ($steps as $index => $step)
                    @php
                        $isDone = $index <= $currentIndex;
                        $isCurrent = $index === $currentIndex;
                    @endphp
                    <li class="flex items-center gap-3 sm:flex-1 sm:flex-col sm:gap-2 sm:text-center">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold
                            {{ $isDone
                                ? 'bg-green-600 text-white'
                                : 'bg-zinc-200 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-400' }}">
                            {{ $index + 1 }}
                        </span>
                        <span class="text-sm
                            {{ $isCurrent
                                ? 'font-semibold text-zinc-900 dark:text-zinc-100'
                                : ($isDone ? 'text-zinc-700 dark:text-zinc-300' : 'text-zinc-400 dark:text-zinc-500') }}">
                            {{ $step['label'] }}
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Thông tin nhận hàng (snapshot tại thời điểm đặt) --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-800 lg:col-span-1">
            <h2 class="mb-3 text-lg font-semibold">Thông tin nhận hàng</h2>
            <div class="space-y-1 text-sm">
                <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $order->recipient_name }}</p>
                <p class="text-zinc-600 dark:text-zinc-400">SĐT: {{ $order->phone }}</p>
                <p class="text-zinc-600 dark:text-zinc-400">Địa chỉ: {{ $order->shipping_address }}</p>
            </div>

            <h2 class="mt-5 mb-2 text-lg font-semibold">Thanh toán</h2>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                {{ $order->isBankQr() ? 'Chuyển khoản ngân hàng (Bank QR)' : 'Thanh toán khi nhận hàng (COD)' }}
            </p>

            @if ($order->canBeCancelledByCustomer())
                <form
                    method="POST"
                    action="{{ route('orders.cancel', $order) }}"
                    class="mt-5"
                    onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');"
                >
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="w-full rounded-md bg-red-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-red-700"
                    >
                        Hủy đơn hàng
                    </button>
                </form>
            @endif
        </div>

        {{-- Sản phẩm + tổng kết --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-800 lg:col-span-2">
            <h2 class="mb-3 text-lg font-semibold">Sản phẩm</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="text-left text-xs uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                        <tr>
                            <th class="py-2 pr-4 font-medium">Sách</th>
                            <th class="py-2 pr-4 font-medium">Loại bìa</th>
                            <th class="py-2 pr-4 text-right font-medium">Đơn giá</th>
                            <th class="py-2 pr-4 text-right font-medium">SL</th>
                            <th class="py-2 text-right font-medium">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="py-2 pr-4">{{ $item->book_title }}</td>
                                <td class="py-2 pr-4 text-zinc-600 dark:text-zinc-400">{{ $item->cover_type }}</td>
                                <td class="py-2 pr-4 text-right">{{ number_format($item->unit_price, 0, ',', '.') }} đ</td>
                                <td class="py-2 pr-4 text-right">{{ $item->quantity }}</td>
                                <td class="py-2 text-right">{{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <dl class="mt-4 space-y-2 border-t border-zinc-200 pt-4 text-sm dark:border-zinc-800">
                <div class="flex justify-between">
                    <dt class="text-zinc-600 dark:text-zinc-400">Tạm tính</dt>
                    <dd>{{ number_format($order->subtotal, 0, ',', '.') }} đ</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-zinc-600 dark:text-zinc-400">Phí vận chuyển</dt>
                    <dd>{{ number_format($order->shipping_fee, 0, ',', '.') }} đ</dd>
                </div>
                <div class="flex justify-between border-t border-zinc-200 pt-2 text-base font-semibold dark:border-zinc-800">
                    <dt>Tổng cộng</dt>
                    <dd>{{ number_format($order->total, 0, ',', '.') }} đ</dd>
                </div>
            </dl>
        </div>
    </div>
@endsection
