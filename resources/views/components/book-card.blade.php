@props(['book'])

@php
    $priceRange = $book->priceRange();
    $hasPriceRange = $priceRange['min'] !== $priceRange['max'];
    $isOutOfStock = $book->totalStock() <= 0;
    $hasMultipleCovers = $book->relationLoaded('covers') && $book->covers->count() > 1;
    $avgRating = $book->averageRating();
    $ratingCount = $book->ratingsCount();
@endphp

<div class="group relative flex flex-col overflow-hidden rounded-[0.625rem] border border-line bg-paper transition hover:border-ink-muted/40 hover:shadow-md focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-navy">
    <div class="relative aspect-[5/6] overflow-hidden bg-surface">
        <a href="{{ route('books.show', $book->slug) }}" class="block h-full w-full">
            <img src="{{ $book->coverUrl() }}" alt="{{ __('Cover of :title', ['title' => $book->title]) }}" loading="lazy"
                 class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
        </a>

        @if ($isOutOfStock)
            <span class="pointer-events-none absolute left-2 top-2 rounded-md bg-night/80 px-2 py-1 text-xs font-medium text-on-night">
                {{ __('Out of stock') }}
            </span>
        @endif

        <div class="absolute right-2 top-2 z-10">
            <x-wishlist-button
                :book="$book"
                variant="icon"
                :initial-wishlisted="(bool) ($book->is_wishlisted ?? false)"
            />
        </div>
    </div>

    <a href="{{ route('books.show', $book->slug) }}" class="flex flex-1 flex-col gap-1 p-2.5">
        <h3 class="line-clamp-2 text-sm font-semibold text-ink group-hover:underline">{{ $book->title }}</h3>
        <p class="text-xs text-ink-muted">{{ $book->author }}</p>

        <x-star-rating
            :rating="$avgRating"
            :count="$ratingCount"
            size="sm"
            :show-empty-label="true"
        />

        @if ($hasMultipleCovers)
            <p class="text-xs text-ink-muted">{{ $book->coverLabelsText() }}</p>
        @endif

        <p class="mt-auto pt-1.5 text-sm font-semibold text-brand">
            @if ($hasPriceRange)
                {{ number_format($priceRange['min'], 0, ',', '.') }} đ - {{ number_format($priceRange['max'], 0, ',', '.') }} đ
            @else
                {{ number_format($priceRange['min'], 0, ',', '.') }} đ
            @endif
        </p>
    </a>
</div>