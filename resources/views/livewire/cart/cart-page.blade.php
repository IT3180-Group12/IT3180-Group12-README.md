@php
    $noticeClass = match ($noticeType) {
        'error' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/60 dark:text-red-300',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300',
        'success' => 'border-green-200 bg-green-50 text-green-700 dark:border-green-900/60 dark:bg-green-950/60 dark:text-green-300',
        default => 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
    };
@endphp

<div>
    <nav aria-label="Điều hướng phân cấp" class="mb-4 text-sm text-zinc-500 dark:text-zinc-400">
        <a href="{{ route('home') }}" class="hover:underline">Trang chủ</a>
        <span class="mx-1">/</span>
        <span class="text-zinc-900 dark:text-zinc-100">Giỏ hàng</span>
    </nav>

    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Giỏ hàng của bạn</h1>
        @if ($cart['items'] !== [])
            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ $cart['total_quantity'] }} cuốn ({{ $cart['item_count'] }} sản phẩm)
            </p>
        @endif
    </div>

    @if (filled($notice))
        <div
            role="{{ $noticeType === 'error' ? 'alert' : 'status' }}"
            class="mb-6 rounded-lg border px-4 py-3 text-sm {{ $noticeClass }}"
        >
            {{ $notice }}
        </div>
    @endif

    @if ($cart['items'] !== [] && $cart['has_issues'])
        <div
            role="alert"
            class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/60 dark:text-red-300"
        >
            Giỏ hàng hiện có sản phẩm không còn kinh doanh, đã hết hàng hoặc vượt quá số lượng tồn kho. Vui lòng xóa hoặc điều chỉnh trước khi thanh toán.
        </div>
    @endif

    @if ($cart['items'] === [])
        <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-14 text-center dark:border-zinc-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto size-12 text-zinc-400 dark:text-zinc-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
            </svg>
            <h2 class="mt-4 text-lg font-medium text-zinc-900 dark:text-zinc-100">Giỏ hàng của bạn đang trống</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                Hãy khám phá các đầu sách hiện có và chọn cho mình những cuốn sách yêu thích.
            </p>
            <a
                href="{{ route('books.index') }}"
                class="mt-6 inline-flex items-center rounded-md bg-zinc-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200"
            >
                Tiếp tục mua sắm
            </a>
        </div>
    @else
        <div class="grid gap-8 lg:grid-cols-[1fr_340px]">
            <section aria-label="Danh sách sản phẩm trong giỏ">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        Sản phẩm đã chọn ({{ $cart['item_count'] }})
                    </span>

                    @if ($confirmingClear)
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-medium text-red-600 dark:text-red-400">Xác nhận xóa hết giỏ hàng?</span>
                            <button
                                type="button"
                                wire:click="clearCart"
                                wire:loading.attr="disabled"
                                wire:target="clearCart"
                                class="cursor-pointer rounded-md bg-red-600 px-2.5 py-1 font-medium text-white hover:bg-red-700 disabled:opacity-50"
                            >
                                Xác nhận
                            </button>
                            <button
                                type="button"
                                wire:click="cancelClearCart"
                                class="cursor-pointer rounded-md border border-zinc-300 px-2.5 py-1 font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800"
                            >
                                Hủy
                            </button>
                        </div>
                    @else
                        <button
                            type="button"
                            wire:click="askClearCart"
                            class="cursor-pointer text-xs font-medium text-zinc-500 underline-offset-2 hover:text-red-600 hover:underline dark:text-zinc-400 dark:hover:text-red-400"
                        >
                            Xóa tất cả
                        </button>
                    @endif
                </div>

                <div class="space-y-4">
                    @foreach ($cart['items'] as $item)
                        @php
                            $coverId = $item['book_cover_id'];
                            $issueCode = $item['issue_code'];
                            $isHidden = $issueCode === \App\Services\CartService::ISSUE_BOOK_HIDDEN;
                            $isOutOfStock = $issueCode === \App\Services\CartService::ISSUE_OUT_OF_STOCK;
                            $isExceedsStock = $issueCode === \App\Services\CartService::ISSUE_EXCEEDS_STOCK;
                            $isUnavailableItem = $isHidden || $isOutOfStock;
                            $rowTarget = "increment({$coverId}), decrement({$coverId}), updateItemQuantity({$coverId}), quantities.{$coverId}, removeItem({$coverId}), adjustToAvailableStock({$coverId})";
                            $cardBorderClass = match ($issueCode) {
                                \App\Services\CartService::ISSUE_BOOK_HIDDEN, \App\Services\CartService::ISSUE_OUT_OF_STOCK => 'border-red-300 bg-red-50/40 dark:border-red-900/70 dark:bg-red-950/20',
                                \App\Services\CartService::ISSUE_EXCEEDS_STOCK => 'border-amber-300 bg-amber-50/40 dark:border-amber-800/70 dark:bg-amber-950/20',
                                default => 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900',
                            };
                        @endphp
                        <article
                            wire:key="cart-item-{{ $coverId }}"
                            wire:loading.class="opacity-60"
                            wire:target="{{ $rowTarget }}"
                            class="flex flex-col gap-4 rounded-xl border p-4 transition-opacity sm:flex-row {{ $cardBorderClass }}"
                        >
                            <div class="flex gap-4 sm:contents">
                                <img
                                    src="{{ $item['cover_image'] }}"
                                    alt="Bìa sách {{ $item['title'] }}"
                                    class="h-24 w-18 shrink-0 rounded-md border border-zinc-200 object-cover sm:h-32 sm:w-24 dark:border-zinc-700 {{ $isUnavailableItem ? 'opacity-60 grayscale' : '' }}"
                                >

                                <div class="min-w-0 flex-1 sm:hidden">
                                    @if (! $isHidden && filled($item['slug']))
                                        <a
                                            href="{{ route('books.show', $item['slug']) }}"
                                            class="line-clamp-2 text-base font-medium text-zinc-900 hover:underline dark:text-zinc-100"
                                        >
                                            {{ $item['title'] }}
                                        </a>
                                    @else
                                        <h2 class="line-clamp-2 text-base font-medium text-zinc-500 dark:text-zinc-400">
                                            {{ $item['title'] }}
                                        </h2>
                                    @endif

                                    @if (filled($item['author']))
                                        <p class="mt-0.5 truncate text-sm text-zinc-500 dark:text-zinc-400">
                                            {{ $item['author'] }}
                                        </p>
                                    @endif

                                    <p class="mt-1 text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                        {{ number_format($item['unit_price'], 0, ',', '.') }} đ
                                    </p>
                                </div>
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col justify-between gap-3">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <div class="hidden sm:block">
                                            @if (! $isHidden && filled($item['slug']))
                                                <a
                                                    href="{{ route('books.show', $item['slug']) }}"
                                                    class="line-clamp-2 text-base font-medium text-zinc-900 hover:underline dark:text-zinc-100"
                                                >
                                                    {{ $item['title'] }}
                                                </a>
                                            @else
                                                <h2 class="line-clamp-2 text-base font-medium text-zinc-500 dark:text-zinc-400">
                                                    {{ $item['title'] }}
                                                </h2>
                                            @endif

                                            @if (filled($item['author']))
                                                <p class="mt-0.5 truncate text-sm text-zinc-500 dark:text-zinc-400">
                                                    {{ $item['author'] }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 text-xs sm:mt-2">
                                            <span class="rounded bg-zinc-100 px-2 py-0.5 font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                                {{ $item['cover_label'] }}
                                            </span>

                                            @if ($item['is_available'])
                                                @if ($item['stock'] <= \App\Models\BookCover::LOW_STOCK_THRESHOLD)
                                                    <span class="font-medium text-amber-600 dark:text-amber-400">
                                                        Chỉ còn {{ $item['stock'] }} cuốn
                                                    </span>
                                                @else
                                                    <span class="text-zinc-500 dark:text-zinc-400">
                                                        Còn {{ $item['stock'] }} cuốn
                                                    </span>
                                                @endif
                                            @endif
                                        </div>

                                        @if ($issueCode !== null && filled($item['issue_message']))
                                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                                <p class="font-medium {{ $isExceedsStock ? 'text-amber-700 dark:text-amber-400' : 'text-red-600 dark:text-red-400' }}">
                                                    {{ $item['issue_message'] }}
                                                </p>

                                                @if ($isExceedsStock && $item['stock'] > 0)
                                                    <button
                                                        type="button"
                                                        wire:click="adjustToAvailableStock({{ $coverId }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="{{ $rowTarget }}"
                                                        class="cursor-pointer rounded border border-amber-400 bg-amber-100 px-2 py-0.5 font-medium text-amber-900 hover:bg-amber-200 disabled:opacity-50 dark:border-amber-700 dark:bg-amber-900/50 dark:text-amber-200 dark:hover:bg-amber-900"
                                                    >
                                                        Giảm về {{ $item['stock'] }} cuốn
                                                    </button>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex shrink-0 items-baseline justify-between gap-2 sm:block sm:text-right">
                                        <p class="hidden text-sm text-zinc-500 sm:block dark:text-zinc-400">
                                            Đơn giá: {{ number_format($item['unit_price'], 0, ',', '.') }} đ
                                        </p>
                                        <span class="text-xs text-zinc-500 sm:hidden dark:text-zinc-400">Thành tiền</span>
                                        <p class="text-base font-semibold text-zinc-900 sm:mt-1 dark:text-zinc-100">
                                            {{ number_format($item['line_total'], 0, ',', '.') }} đ
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                                    <div class="inline-flex items-center rounded-md border border-zinc-300 dark:border-zinc-700">
                                        <button
                                            type="button"
                                            wire:click="decrement({{ $coverId }})"
                                            wire:loading.attr="disabled"
                                            wire:target="{{ $rowTarget }}"
                                            @disabled($isUnavailableItem || $item['quantity'] <= 1)
                                            aria-label="Giảm số lượng {{ $item['title'] }}"
                                            class="cursor-pointer px-3 py-1.5 text-sm font-medium text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                        >
                                            −
                                        </button>
                                        <input
                                            type="number"
                                            min="1"
                                            max="{{ max(1, $item['stock']) }}"
                                            wire:model.live.debounce.350ms="quantities.{{ $coverId }}"
                                            wire:loading.attr="disabled"
                                            wire:target="{{ $rowTarget }}"
                                            @disabled($isUnavailableItem)
                                            aria-label="Số lượng {{ $item['title'] }}"
                                            class="w-16 border-x border-zinc-300 bg-transparent px-2 py-1.5 text-center text-sm text-zinc-900 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50 dark:border-zinc-700 dark:text-zinc-100"
                                        >
                                        <button
                                            type="button"
                                            wire:click="increment({{ $coverId }})"
                                            wire:loading.attr="disabled"
                                            wire:target="{{ $rowTarget }}"
                                            @disabled($isUnavailableItem || ! $item['can_increase'])
                                            aria-label="Tăng số lượng {{ $item['title'] }}"
                                            class="cursor-pointer px-3 py-1.5 text-sm font-medium text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40 dark:text-zinc-300 dark:hover:bg-zinc-800"
                                        >
                                            +
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="removeItem({{ $coverId }})"
                                        wire:loading.attr="disabled"
                                        wire:target="{{ $rowTarget }}"
                                        aria-label="Xóa {{ $item['title'] }} khỏi giỏ hàng"
                                        class="cursor-pointer rounded-md px-2.5 py-1.5 text-xs font-medium transition disabled:opacity-50
                                            {{ $isUnavailableItem
                                                ? 'border border-red-300 bg-red-100 text-red-700 hover:bg-red-200 dark:border-red-800 dark:bg-red-950 dark:text-red-300 dark:hover:bg-red-900'
                                                : 'text-zinc-500 hover:bg-red-50 hover:text-red-600 dark:text-zinc-400 dark:hover:bg-red-950/50 dark:hover:text-red-400' }}"
                                    >
                                        {{ $isUnavailableItem ? 'Xóa khỏi giỏ' : 'Xóa' }}
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <aside aria-label="Tóm tắt đơn hàng" class="h-fit rounded-xl border border-zinc-200 bg-zinc-50 p-5 lg:sticky lg:top-6 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">Tóm tắt đơn hàng</h2>

                <dl class="mt-4 space-y-2.5 border-b border-zinc-200 pb-4 text-sm dark:border-zinc-800">
                    <div class="flex items-center justify-between">
                        <dt class="text-zinc-600 dark:text-zinc-400">Số mặt hàng</dt>
                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $cart['item_count'] }} loại</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-zinc-600 dark:text-zinc-400">Tổng số lượng</dt>
                        <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ $cart['total_quantity'] }} cuốn</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-zinc-600 dark:text-zinc-400">Tạm tính</dt>
                        <dd class="text-base font-semibold text-zinc-900 dark:text-zinc-100">
                            {{ number_format($cart['subtotal'], 0, ',', '.') }} đ
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <dt>Phí vận chuyển</dt>
                        <dd class="text-right">{{ number_format($shippingFee, 0, ',', '.') }} đ (tính ở bước thanh toán)</dd>
                    </div>
                </dl>

                @if ($cart['has_issues'])
                    <p class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300">
                        Vui lòng xử lý các sản phẩm được cảnh báo để tiếp tục thanh toán.
                    </p>
                @endif

                <div class="mt-5 space-y-2.5">
                    <button
                        type="button"
                        wire:click="proceedToCheckout"
                        wire:loading.attr="disabled"
                        wire:target="proceedToCheckout"
                        @disabled(! $cart['can_checkout'])
                        class="w-full cursor-pointer rounded-md bg-zinc-900 px-4 py-2.5 text-center text-sm font-medium text-white transition hover:bg-zinc-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200"
                    >
                        <span wire:loading.remove wire:target="proceedToCheckout">Tiến hành thanh toán</span>
                        <span wire:loading wire:target="proceedToCheckout">Đang kiểm tra giỏ hàng...</span>
                    </button>

                    @guest
                        @if ($cart['can_checkout'] && Route::has('login'))
                            <p class="text-center text-xs text-zinc-500 dark:text-zinc-400">
                                Bạn có thể
                                <a href="{{ route('login') }}" class="font-medium text-zinc-800 underline hover:no-underline dark:text-zinc-200">
                                    đăng nhập
                                </a>
                                để đồng bộ giỏ hàng vào tài khoản.
                            </p>
                        @endif
                    @endguest

                    <a
                        href="{{ route('books.index') }}"
                        class="block w-full rounded-md border border-zinc-300 bg-white px-4 py-2.5 text-center text-sm font-medium text-zinc-800 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
                    >
                        Tiếp tục mua sắm
                    </a>
                </div>
            </aside>
        </div>
    @endif
</div>
