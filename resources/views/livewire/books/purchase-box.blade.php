<div wire:poll.visible.10s="refreshStock">
    {{-- Hiển thị đơn giá theo biến thể đang chọn hoặc khoảng giá của sách --}}
    <p class="mt-4 text-3xl font-semibold">
        @if ($availability !== null)
            {{ number_format($availability['price'], 0, ',', '.') }} đ
        @elseif ($minPrice === $maxPrice)
            {{ number_format($minPrice, 0, ',', '.') }} đ
        @else
            {{ number_format($minPrice, 0, ',', '.') }} đ - {{ number_format($maxPrice, 0, ',', '.') }} đ
        @endif
    </p>

    {{-- Hiển thị trạng thái tồn kho thời gian thực theo quy tắc BR-17 --}}
    <p class="mt-2 text-sm">
        @if (! $isBookVisible)
            <span class="font-medium text-red-600 dark:text-red-400">Sản phẩm hiện không khả dụng</span>
        @elseif ($availability !== null)
            @php
                $statusClass = match ($availability['status']) {
                    'out_of_stock', 'unavailable' => 'text-red-600 dark:text-red-400',
                    'low_stock' => 'text-amber-600 dark:text-amber-400',
                    default => 'text-green-600 dark:text-green-400',
                };
            @endphp
            <span class="font-medium {{ $statusClass }}">
                {{ $availability['label'] }}
            </span>
        @elseif ($totalStock === 0)
            <span class="font-medium text-red-600 dark:text-red-400">Hết hàng</span>
        @else
            <span class="text-zinc-500 dark:text-zinc-400">Chọn loại bìa để xem giá và tồn kho</span>
        @endif
    </p>

    {{-- Bộ chọn biến thể loại bìa của sách --}}
    @if ($covers->isNotEmpty())
        <div class="mt-5">
            <p class="mb-2 text-sm font-medium text-zinc-700 dark:text-zinc-300">Loại bìa</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($covers as $cover)
                    @php
                        $isSelected = $selectedCoverId === $cover->id;
                    @endphp
                    <button
                        type="button"
                        wire:key="cover-{{ $cover->id }}"
                        wire:click="selectCover({{ $cover->id }})"
                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        class="cursor-pointer rounded-md border px-3.5 py-2 text-sm font-medium transition
                            {{ $isSelected
                                ? 'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-900'
                                : 'border-zinc-300 bg-white text-zinc-800 hover:border-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:border-zinc-500' }}
                            {{ $cover->isOutOfStock() && ! $isSelected ? 'opacity-65' : '' }}"
                    >
                        <span>{{ $cover->coverLabel() }}</span>
                        @if ($cover->isOutOfStock())
                            <span class="text-xs font-normal">(Hết hàng)</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Thông báo khi tồn kho thay đổi hoặc thiếu lựa chọn --}}
    @if (filled($notice))
        @php
            $noticeClass = match ($noticeType) {
                'error' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/60 dark:text-red-300',
                'warning' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/60 dark:text-amber-300',
                'success' => 'border-green-200 bg-green-50 text-green-700 dark:border-green-900/60 dark:bg-green-950/60 dark:text-green-300',
                default => 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
            };
        @endphp
        <div role="status" class="mt-4 rounded-md border px-3 py-2 text-sm {{ $noticeClass }}">
            {{ $notice }}
        </div>
    @endif

    {{-- Chọn số lượng và thêm vào giỏ hàng --}}
    @php
        $canPurchase = $isBookVisible && $availability !== null && $availability['stock'] > 0;
        $maxQuantity = max(1, (int) ($availability['max_quantity'] ?? 1));
    @endphp

    <div class="mt-6 flex items-center gap-3">
        <label for="quantity" class="text-sm">Số lượng</label>
        <input
            id="quantity"
            type="number"
            min="1"
            max="{{ $maxQuantity }}"
            wire:model.live.debounce.300ms="quantity"
            @disabled(! $canPurchase)
            class="w-20 rounded-md border border-zinc-300 px-2 py-2 text-sm
                   disabled:opacity-50 dark:border-zinc-700 dark:bg-zinc-800"
        >
        <button
            type="button"
            wire:click="addToCart"
            wire:loading.attr="disabled"
            @disabled(! $canPurchase)
            class="cursor-pointer rounded-md bg-zinc-900 px-5 py-2 text-sm font-medium text-white
                   hover:bg-zinc-700 disabled:cursor-not-allowed disabled:opacity-50
                   dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200"
        >
            <span wire:loading.remove wire:target="addToCart">Thêm vào giỏ</span>
            <span wire:loading wire:target="addToCart">Đang kiểm tra...</span>
        </button>
    </div>
</div>
