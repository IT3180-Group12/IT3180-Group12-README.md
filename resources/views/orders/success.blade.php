@extends('layouts.shop')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <nav aria-label="Điều hướng phân cấp" class="text-sm text-zinc-500 dark:text-zinc-400">
            <a href="{{ route('home') }}" class="hover:underline">Trang chủ</a>
            <span class="mx-1">/</span>
            <span class="text-zinc-900 dark:text-zinc-100">Đặt hàng thành công</span>
        </nav>

        <section
            aria-label="Thông báo đặt hàng thành công"
            class="rounded-xl border border-green-200 bg-green-50/70 p-5 sm:p-6 dark:border-green-900/60 dark:bg-green-950/30"
        >
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-green-600 text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl font-semibold text-zinc-900 sm:text-2xl dark:text-zinc-100">
                            Đặt hàng thành công
                        </h1>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                            Cảm ơn bạn đã đặt sách tại {{ config('app.name') }}.
                            @if ($order->created_at !== null)
                                Thời gian đặt: {{ $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                    <span class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-sm font-medium text-zinc-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                        Mã đơn: <strong class="font-mono">{{ $order->code }}</strong>
                    </span>
                    <span class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-medium text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300">
                        {{ $order->statusLabel() }}
                    </span>
                </div>
            </div>
        </section>

        <x-orders.payment-instructions :order="$order" :payment="$payment" />

        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <section
                aria-label="Danh sách sản phẩm trong đơn"
                class="rounded-xl border border-zinc-200 bg-white p-5 sm:p-6 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">
                    Sản phẩm đã đặt ({{ $order->items->sum('quantity') }} cuốn)
                </h2>

                <ul class="mt-4 divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($order->items as $item)
                        @php
                            $coverLabel = match ($item->cover_type) {
                                \App\Models\BookCover::COVER_HARDCOVER => 'Bìa cứng',
                                default => 'Bìa mềm',
                            };
                            $lineTotal = $item->unit_price * $item->quantity;
                        @endphp
                        <li class="flex flex-wrap items-start justify-between gap-3 py-3 text-sm first:pt-0 last:pb-0">
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $item->book_title }}
                                </p>
                                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $coverLabel }} · {{ number_format($item->unit_price, 0, ',', '.') }} đ × {{ $item->quantity }}
                                </p>
                            </div>
                            <span class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ number_format($lineTotal, 0, ',', '.') }} đ
                            </span>
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-4 space-y-2 border-t border-zinc-200 pt-4 text-sm dark:border-zinc-800">
                    <div class="flex items-center justify-between">
                        <dt class="text-zinc-600 dark:text-zinc-400">Tạm tính</dt>
                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">
                            {{ number_format($order->subtotal, 0, ',', '.') }} đ
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-zinc-600 dark:text-zinc-400">Phí vận chuyển</dt>
                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">
                            {{ number_format($order->shipping_fee, 0, ',', '.') }} đ
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-t border-zinc-200 pt-2 text-base font-semibold dark:border-zinc-800">
                        <dt class="text-zinc-900 dark:text-zinc-100">Tổng thanh toán</dt>
                        <dd class="text-zinc-900 dark:text-zinc-100">
                            {{ number_format($order->total, 0, ',', '.') }} đ
                        </dd>
                    </div>
                </dl>
            </section>

            <aside
                aria-label="Thông tin nhận hàng"
                class="h-fit space-y-5 rounded-xl border border-zinc-200 bg-zinc-50 p-5 sm:p-6 dark:border-zinc-800 dark:bg-zinc-900"
            >
                <div>
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Thông tin nhận hàng</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div>
                            <dt class="text-xs text-zinc-500 dark:text-zinc-400">Người nhận</dt>
                            <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $order->recipient_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-500 dark:text-zinc-400">Số điện thoại</dt>
                            <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $order->phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-500 dark:text-zinc-400">Địa chỉ giao hàng</dt>
                            <dd class="text-zinc-700 dark:text-zinc-300">{{ $order->shipping_address }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-zinc-500 dark:text-zinc-400">Phương thức thanh toán</dt>
                            <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $order->paymentMethodLabel() }}</dd>
                        </div>
                        @if (filled($order->note))
                            <div>
                                <dt class="text-xs text-zinc-500 dark:text-zinc-400">Ghi chú</dt>
                                <dd class="break-words text-zinc-700 dark:text-zinc-300">{{ $order->note }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="space-y-2.5 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <a
                        href="{{ route('books.index') }}"
                        class="block w-full rounded-md bg-zinc-900 px-4 py-2.5 text-center text-sm font-medium text-white transition hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200"
                    >
                        Tiếp tục mua sắm
                    </a>
                    <a
                        href="{{ route('home') }}"
                        class="block w-full rounded-md border border-zinc-300 bg-white px-4 py-2.5 text-center text-sm font-medium text-zinc-800 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                    >
                        Về trang chủ
                    </a>
                </div>
            </aside>
        </div>
    </div>
@endsection
