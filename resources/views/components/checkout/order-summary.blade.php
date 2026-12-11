@props([
    'items' => [],
    'subtotal' => 0,
    'shippingFee' => 30000,
    'total' => 0,
    'readonly' => false,
])

@php
    $itemCollection = collect($items);
@endphp

<div class="rounded-[0.625rem] border border-line bg-surface p-5">
    <div class="flex items-center justify-between gap-3 border-b border-line pb-3.5">
        <h2 class="text-base font-semibold text-ink">
            {{ __('Order summary (:count)', ['count' => $itemCollection->count()]) }}
        </h2>

        @if (! $readonly)
            <a
                href="{{ route('cart.index') }}"
                class="text-xs font-medium text-navy hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                {{ __('Edit cart') }}
            </a>
        @endif
    </div>

    <div class="my-3 max-h-80 divide-y divide-line overflow-y-auto pr-1">
        @forelse ($itemCollection as $item)
            @php
                $isArray = is_array($item);
                $title = $isArray ? (string) ($item['title'] ?? '') : (string) $item->book_title;
                $coverType = $isArray ? (string) ($item['cover_type'] ?? 'paperback') : (string) ($item->cover_type ?? 'paperback');
                $coverLabel = $isArray
                    ? (string) ($item['cover_label'] ?? \App\Models\BookCover::labelForType($coverType))
                    : \App\Models\BookCover::labelForType($coverType);
                $coverImage = $isArray
                    ? ($item['cover_image'] ?? null)
                    : ($item->relationLoaded('book') && $item->book ? $item->book->coverUrl() : null);
                $unitPrice = (int) ($isArray ? ($item['unit_price'] ?? 0) : $item->unit_price);
                $quantity = (int) ($isArray ? ($item['quantity'] ?? 1) : $item->quantity);
                $lineTotal = (int) ($isArray && isset($item['line_total']) ? $item['line_total'] : ($unitPrice * $quantity));
                $isHardcover = $coverType === \App\Models\BookCover::COVER_HARDCOVER;
            @endphp

            <div class="flex items-start gap-3 py-3">
                @if (is_string($coverImage) && $coverImage !== '')
                    <div class="relative size-14 shrink-0 overflow-hidden rounded-md border border-line bg-paper">
                        <img
                            src="{{ $coverImage }}"
                            alt="{{ $title }}"
                            class="h-full w-full object-cover"
                            onerror="this.src='{{ asset('images/book-placeholder.svg') }}'"
                        >
                        <span class="absolute right-0.5 bottom-0.5 rounded bg-night px-1 py-0.5 font-mono text-[0.625rem] font-medium text-on-night">
                            x{{ $quantity }}
                        </span>
                    </div>
                @endif

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-ink" title="{{ $title }}">
                        {{ $title }}
                    </p>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[0.6875rem] font-medium {{ $isHardcover ? 'bg-brand-soft text-ink' : 'bg-navy-soft text-navy' }}">
                            {{ $coverLabel }}
                        </span>
                        <span class="tabular-nums text-ink-muted">
                            {{ number_format($unitPrice, 0, ',', '.') }} đ × {{ $quantity }}
                        </span>
                    </div>
                </div>

                <div class="whitespace-nowrap text-right text-sm font-semibold tabular-nums text-navy">
                    {{ number_format($lineTotal, 0, ',', '.') }} đ
                </div>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-ink-muted">
                {{ __('No books in this order yet.') }}
            </p>
        @endforelse
    </div>

    <div class="space-y-2.5 border-t border-line pt-3.5 text-sm">
        <div class="flex items-center justify-between text-ink-muted">
            <span>{{ __('Subtotal') }}</span>
            <span class="font-medium tabular-nums text-navy">
                {{ number_format((int) $subtotal, 0, ',', '.') }} đ
            </span>
        </div>

        <div class="flex items-center justify-between text-ink-muted">
            <span>{{ __('Shipping fee') }}</span>
            <span class="font-medium tabular-nums text-navy">
                {{ number_format((int) $shippingFee, 0, ',', '.') }} đ
            </span>
        </div>

        <div class="flex items-baseline justify-between border-t border-line pt-3">
            <span class="text-base font-semibold text-ink">{{ __('Total payment') }}</span>
            <span class="text-xl font-bold tabular-nums text-navy">
                {{ number_format((int) $total, 0, ',', '.') }} đ
            </span>
        </div>
    </div>
</div>
