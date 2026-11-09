@props(['book'])

<a href="{{ route('books.show', $book->slug) }}"
   class="group flex flex-col overflow-hidden rounded-lg border border-zinc-200 transition hover:shadow-md dark:border-zinc-800">
    <div class="relative aspect-[3/4] bg-zinc-100 dark:bg-zinc-800">
        <img src="{{ $book->coverUrl() }}" alt="Bìa sách {{ $book->title }}" loading="lazy"
             class="h-full w-full object-cover">

        @if ($book->stock === 0)
            <span class="absolute left-2 top-2 rounded bg-zinc-900/80 px-2 py-1 text-xs font-medium text-white">
                Hết hàng
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1 p-3">
        <h3 class="line-clamp-2 text-sm font-medium group-hover:underline">{{ $book->title }}</h3>
        <p class="text-xs text-zinc-500">{{ $book->author }}</p>
        <p class="mt-auto pt-2 font-semibold">{{ number_format($book->price, 0, ',', '.') }} đ</p>
    </div>
</a>
