@props(['book'])

@php
    $priceRange = $book->priceRange();
    $hasPriceRange = $priceRange['min'] !== $priceRange['max'];
    $isOutOfStock = $book->totalStock() <= 0;
    $hasMultipleCovers = $book->relationLoaded('covers') && $book->covers->count() > 1;
    $avgRating = $book->averageRating();
    $ratingCount = $book->ratingsCount();
@endphp

<a href="{{ route('books.show', $book->slug) }}"
   class="group flex flex-col overflow-hidden rounded-[10px] border border-line bg-paper transition hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy">
    <div class="relative aspect-[3/4] bg-surface">
        <img src="{{ $book->coverUrl() }}" alt="{{ __('Cover of :title', ['title' => $book->title]) }}" loading="lazy"
             class="h-full w-full object-cover">

        @if ($isOutOfStock)
            <span class="absolute left-2 top-2 rounded-md bg-night/80 px-2 py-1 text-xs font-medium text-on-night">
                {{ __('Out of stock') }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1.5 p-3">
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

        <p class="mt-auto pt-1 font-semibold tabular-nums text-navy">
            @if ($hasPriceRange)
                {{ number_format($priceRange['min'], 0, ',', '.') }} đ - {{ number_format($priceRange['max'], 0, ',', '.') }} đ
            @else
                {{ number_format($priceRange['min'], 0, ',', '.') }} đ
            @endif
        </p>
    </div>
</a>
