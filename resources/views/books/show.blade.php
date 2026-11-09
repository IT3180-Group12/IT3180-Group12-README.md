@extends('layouts.shop')

@push('head')
    <meta name="description"
          content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $book->description), 155) }}">
@endpush

@section('content')
    <nav class="mb-6 text-sm text-zinc-500">
        <a href="{{ route('books.index') }}" class="hover:underline">Tất cả sách</a>
        <span class="mx-1">/</span>
        <a href="{{ route('books.index', ['category' => $book->category->slug]) }}" class="hover:underline">
            {{ $book->category->name }}
        </a>
    </nav>

    <div class="grid gap-8 md:grid-cols-[320px_1fr]">
        <div class="overflow-hidden rounded-lg border border-zinc-200 bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-800">
            <img src="{{ $book->coverUrl() }}" alt="Bìa sách {{ $book->title }}" class="w-full object-cover">
        </div>

        <div>
            <h1 class="text-2xl font-semibold">{{ $book->title }}</h1>
            <p class="mt-1 text-zinc-500">{{ $book->author }}</p>

            <p class="mt-4 text-3xl font-semibold">{{ number_format($book->price, 0, ',', '.') }} đ</p>

            <p class="mt-2 text-sm">
                @if ($book->stock === 0)
                    <span class="font-medium text-red-600 dark:text-red-400">Hết hàng</span>
                @elseif ($book->stock <= 5)
                    <span class="font-medium text-amber-600 dark:text-amber-400">
                        Chỉ còn {{ $book->stock }} cuốn
                    </span>
                @else
                    <span class="font-medium text-green-600 dark:text-green-400">Còn hàng</span>
                @endif
            </p>

            <div class="mt-6 flex items-center gap-3">
                <label for="quantity" class="text-sm">Số lượng</label>
                <input id="quantity" type="number" value="1" min="1" max="{{ max($book->stock, 1) }}"
                       @disabled($book->stock === 0)
                       class="w-20 rounded-md border border-zinc-300 px-2 py-2 text-sm
                              disabled:opacity-50 dark:border-zinc-700 dark:bg-zinc-800">
                <button type="button" @disabled($book->stock === 0)
                        class="rounded-md bg-zinc-900 px-5 py-2 text-sm font-medium text-white
                               hover:bg-zinc-700 disabled:cursor-not-allowed disabled:opacity-50
                               dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                    Thêm vào giỏ
                </button>
            </div>

            <dl class="mt-8 grid grid-cols-[140px_1fr] gap-y-2 border-t border-zinc-200 pt-6 text-sm dark:border-zinc-800">
                <dt class="text-zinc-500">Nhà xuất bản</dt>
                <dd>{{ $book->publisher }}</dd>

                <dt class="text-zinc-500">Năm xuất bản</dt>
                <dd>{{ $book->publish_year }}</dd>

                <dt class="text-zinc-500">Số trang</dt>
                <dd>{{ $book->pages }}</dd>

                <dt class="text-zinc-500">Loại bìa</dt>
                <dd>{{ $book->cover_type === 'hardcover' ? 'Bìa cứng' : 'Bìa mềm' }}</dd>

                @if ($book->isbn)
                    <dt class="text-zinc-500">ISBN</dt>
                    <dd>{{ $book->isbn }}</dd>
                @endif

                <dt class="text-zinc-500">Danh mục</dt>
                <dd>{{ $book->category->name }}</dd>
            </dl>
        </div>
    </div>

    @if (filled($book->description))
        <section class="mt-10 border-t border-zinc-200 pt-6 dark:border-zinc-800">
            <h2 class="mb-3 text-lg font-semibold">Giới thiệu sách</h2>
            <div class="max-w-3xl text-sm leading-relaxed text-zinc-700 dark:text-zinc-300">
                {!! nl2br(e($book->description)) !!}
            </div>
        </section>
    @endif
@endsection
