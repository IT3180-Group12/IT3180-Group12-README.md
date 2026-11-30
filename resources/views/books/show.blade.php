@extends('layouts.shop')

@push('head')
    <meta name="description"
          content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $book->description), 155) }}">
@endpush

@section('content')
    <nav class="mb-6 text-sm text-ink-muted">
        <a href="{{ route('books.index') }}" class="hover:underline">Tất cả sách</a>
        <span class="mx-1">/</span>
        <a href="{{ route('books.index', ['category' => $book->category->slug]) }}" class="hover:underline">
            {{ $book->category->name }}
        </a>
    </nav>

    <div class="grid gap-8 md:grid-cols-[320px_1fr]">
        <div class="overflow-hidden rounded-lg border border-line bg-surface">
            <img src="{{ $book->coverUrl() }}" alt="Bìa sách {{ $book->title }}" class="w-full object-cover">
        </div>

        <div>
            <h1 class="text-2xl font-semibold">{{ $book->title }}</h1>
            <p class="mt-1 text-ink-muted">{{ $book->author }}</p>

            <livewire:books.purchase-box :book="$book" />

            <dl class="mt-8 grid grid-cols-[140px_1fr] gap-y-2 border-t border-line pt-6 text-sm">
                <dt class="text-ink-muted">Nhà xuất bản</dt>
                <dd>{{ $book->publisher }}</dd>

                <dt class="text-ink-muted">Năm xuất bản</dt>
                <dd>{{ $book->publish_year }}</dd>

                <dt class="text-ink-muted">Số trang</dt>
                <dd>{{ $book->pages }}</dd>

                <dt class="text-ink-muted">Loại bìa</dt>
                <dd
                    data-book-cover-spec
                    x-data="{ defaultLabel: @js($book->coverLabelsText()), selectedLabel: null }"
                    x-on:book-cover-selection-changed.window="if ($event.detail && $event.detail.bookId === {{ $book->id }}) { selectedLabel = $event.detail.label ?? null; }"
                    x-text="selectedLabel ?? defaultLabel"
                >{{ $book->coverLabelsText() }}</dd>

                @if ($book->isbn)
                    <dt class="text-ink-muted">ISBN</dt>
                    <dd>{{ $book->isbn }}</dd>
                @endif

                <dt class="text-ink-muted">Danh mục</dt>
                <dd>{{ $book->category->name }}</dd>
            </dl>
        </div>
    </div>

    @if (filled($book->description))
        <section class="mt-10 border-t border-line pt-6">
            <h2 class="mb-3 text-lg font-semibold">Giới thiệu sách</h2>
            <div class="max-w-3xl text-sm leading-relaxed text-ink">
                {!! nl2br(e($book->description)) !!}
            </div>
        </section>
    @endif
@endsection