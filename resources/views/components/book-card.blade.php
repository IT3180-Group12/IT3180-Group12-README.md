@props(['book'])

@php
    $priceRange = $book->priceRange();
    $hasPriceRange = $priceRange['min'] !== $priceRange['max'];
    $isOutOfStock = $book->totalStock() <= 0;
    $hasMultipleCovers = $book->relationLoaded('covers') && $book->covers->count() > 1;
@endphp

<a href="{{ route('books.show', $book->slug) }}"
   class="group flex flex-col overflow-hidden rounded-lg border border-zinc-200 transition hover:shadow-md dark:border-zinc-800">
    <div class="relative aspect-[3/4] bg-zinc-100 dark:bg-zinc-800">
        <img src="{{ $book->coverUrl() }}" alt="Bìa sách {{ $book->title }}" loading="lazy"
             class="h-full w-full object-cover">

        @if ($isOutOfStock)
            <span class="absolute left-2 top-2 rounded bg-zinc-900/80 px-2 py-1 text-xs font-medium text-white">
                Hết hàng
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1 p-3">
        <h3 class="line-clamp-2 text-sm font-medium group-hover:underline">{{ $book->title }}</h3>
        <p class="text-xs text-zinc-500">{{ $book->author }}</p>
        @if ($hasMultipleCovers)
            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $book->coverLabelsText() }}</p>
        @endif
        <p class="mt-auto pt-2 font-semibold">
            @if ($hasPriceRange)
                {{ number_format($priceRange['min'], 0, ',', '.') }} đ - {{ number_format($priceRange['max'], 0, ',', '.') }} đ
            @else
                {{ number_format($priceRange['min'], 0, ',', '.') }} đ
            @endif
        </p>
    </div>
</a>
