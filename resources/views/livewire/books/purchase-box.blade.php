<div wire:poll.visible.10s="refreshStock">
    {{-- Hiển thị đơn giá theo biến thể đang chọn hoặc khoảng giá của sách --}}
    <p class="mt-4 text-3xl font-semibold tabular-nums text-navy">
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
            <span class="font-medium text-danger">{{ __('Product currently unavailable') }}</span>
        @elseif ($availability !== null)
            @php
                $statusClass = match ($availability['status']) {
                    'out_of_stock', 'unavailable' => 'text-danger',
                    'low_stock' => 'text-warning',
                    default => 'text-success',
                };
            @endphp
            <span class="font-medium {{ $statusClass }}">
                {{ $availability['label'] }}
            </span>
        @elseif ($totalStock === 0)
            <span class="font-medium text-danger">{{ __('Out of stock') }}</span>
        @else
            <span class="text-ink-muted">{{ __('Choose a cover type to see price and stock') }}</span>
        @endif
    </p>

    {{-- Bộ chọn biến thể loại bìa của sách --}}
    @if ($covers->isNotEmpty())
        <div class="mt-5">
            <p class="mb-2 text-sm font-medium text-ink-muted">{{ __('Cover type') }}</p>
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
                        class="cursor-pointer rounded-[0.625rem] border px-3.5 py-2 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy
                            {{ $isSelected
                                ? 'border-brand bg-brand text-on-brand'
                                : 'border-ink-muted bg-paper text-ink hover:border-navy' }}
                            {{ $cover->isOutOfStock() && ! $isSelected ? 'opacity-65' : '' }}"
                    >
                        <span>{{ $cover->coverLabel() }}</span>
                        @if ($cover->isOutOfStock())
                            <span class="text-xs font-normal">({{ __('Out of stock') }})</span>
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
                'error' => 'border-danger bg-surface text-danger',
                'warning' => 'border-warning bg-surface text-warning',
                'success' => 'border-success bg-surface text-success',
                default => 'border-line bg-surface text-ink-muted',
            };
        @endphp
        <div role="{{ $noticeType === 'error' ? 'alert' : 'status' }}"
             class="mt-4 rounded-md border px-3 py-2 text-sm {{ $noticeClass }}">
            {{ $notice }}
        </div>
    @endif

    {{-- Chọn số lượng và thêm vào giỏ hàng --}}
    @php
        $canPurchase = $isBookVisible && $availability !== null && $availability['stock'] > 0;
        $maxQuantity = max(1, (int) ($availability['max_quantity'] ?? 1));
        $currentQuantity = is_numeric($quantity) ? max(1, (int) $quantity) : 1;
    @endphp

    <div class="mt-6 flex flex-wrap items-center gap-3">
        <label for="quantity" class="text-sm text-ink">{{ __('Quantity') }}</label>
        <div class="inline-flex items-center overflow-hidden rounded-[0.625rem] border border-ink-muted bg-paper focus-within:border-navy focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-navy">
            <button
                type="button"
                wire:click="decrementQuantity"
                wire:loading.attr="disabled"
                wire:target="decrementQuantity, incrementQuantity, addToCart"
                @disabled(! $canPurchase || $currentQuantity <= 1)
                aria-label="{{ __('Decrease quantity') }}"
                class="inline-flex size-10 cursor-pointer items-center justify-center text-base font-medium text-ink transition hover:bg-surface focus-visible:bg-surface focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-40"
            >
                −
            </button>
            <input
                id="quantity"
                type="number"
                inputmode="numeric"
                min="1"
                max="{{ $maxQuantity }}"
                wire:model.live.debounce.300ms="quantity"
                wire:blur="normalizeQuantityInput"
                @disabled(! $canPurchase)
                class="h-10 w-14 border-x border-line bg-transparent px-1 text-center text-sm tabular-nums text-ink [appearance:textfield] focus:outline-none disabled:cursor-not-allowed disabled:opacity-50 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
            >
            <button
                type="button"
                wire:click="incrementQuantity"
                wire:loading.attr="disabled"
                wire:target="decrementQuantity, incrementQuantity, addToCart"
                @disabled(! $canPurchase || $currentQuantity >= $maxQuantity)
                aria-label="{{ __('Increase quantity') }}"
                class="inline-flex size-10 cursor-pointer items-center justify-center text-base font-medium text-ink transition hover:bg-surface focus-visible:bg-surface focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-40"
            >
                +
            </button>
        </div>
        <button
            type="button"
            wire:click="addToCart"
            wire:loading.attr="disabled"
            wire:target="addToCart, buyNow"
            @disabled(! $canPurchase)
            class="cursor-pointer rounded-[0.625rem] bg-brand px-5 py-2.5 text-sm font-medium text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy disabled:cursor-not-allowed disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="addToCart, buyNow">{{ __('Add to cart') }}</span>
            <span wire:loading wire:target="addToCart, buyNow">{{ __('Checking...') }}</span>
        </button>

        <button
            type="button"
            wire:click="buyNow"
            wire:loading.attr="disabled"
            wire:target="addToCart, buyNow"
            @disabled(! $canPurchase)
            class="cursor-pointer rounded-[0.625rem] border border-navy bg-navy-soft px-5 py-2.5 text-sm font-medium text-navy transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy disabled:cursor-not-allowed disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="buyNow">{{ __('Buy now') }}</span>
            <span wire:loading wire:target="buyNow">{{ __('Processing...') }}</span>
        </button>
    </div>
</div>
