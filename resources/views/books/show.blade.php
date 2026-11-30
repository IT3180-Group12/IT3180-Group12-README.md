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

            <livewire:books.purchase-box :book="$book" />

            <dl class="mt-8 grid grid-cols-[140px_1fr] gap-y-2 border-t border-zinc-200 pt-6 text-sm dark:border-zinc-800">
                <dt class="text-zinc-500">Nhà xuất bản</dt>
                <dd>{{ $book->publisher }}</dd>

                <dt class="text-zinc-500">Năm xuất bản</dt>
                <dd>{{ $book->publish_year }}</dd>

                <dt class="text-zinc-500">Số trang</dt>
                <dd>{{ $book->pages }}</dd>

                <dt class="text-zinc-500">Loại bìa</dt>
                <dd
                    data-book-cover-spec
                    x-data="{ defaultLabel: @js($book->coverLabelsText()), selectedLabel: null }"
                    x-on:book-cover-selection-changed.window="if ($event.detail && $event.detail.bookId === {{ $book->id }}) { selectedLabel = $event.detail.label ?? null; }"
                    x-text="selectedLabel ?? defaultLabel"
                >{{ $book->coverLabelsText() }}</dd>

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
