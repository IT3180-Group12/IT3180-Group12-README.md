@extends('layouts.shop')

@push('head')
    <meta name="description"
          content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $book->description), 155) }}">
    <link rel="canonical" href="{{ route('books.show', $book->slug) }}">
@endpush

@section('content')
    @php
        $avgRating = $book->averageRating();
        $ratingCount = $book->ratingsCount();
    @endphp

    <nav aria-label="{{ __('Breadcrumb') }}" class="mb-6 text-sm text-ink-muted">
        <a href="{{ route('books.index') }}" class="text-navy hover:underline">{{ __('All books') }}</a>
        <span class="mx-1" aria-hidden="true">/</span>
        <a href="{{ route('books.index', ['category' => $book->category->slug]) }}" class="text-navy hover:underline">
            {{ $book->category->name }}
        </a>
    </nav>

    <div class="grid gap-8 md:grid-cols-[20rem_1fr]">
        <div class="overflow-hidden rounded-[0.625rem] border border-line bg-surface">
            <img src="{{ $book->coverUrl() }}"
                 alt="{{ __('Cover of :title', ['title' => $book->title]) }}"
                 class="w-full object-cover">
        </div>

        <div>
            <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $book->title }}</h1>
            <p class="mt-1 text-ink-muted">{{ $book->author }}</p>

            <a
                href="#ratings"
                x-data="{
                    average: {{ $avgRating }},
                    count: {{ $ratingCount }},
                    formattedAverage() {
                        return Number(this.average).toFixed(1);
                    }
                }"
                x-on:book-rating-updated.window="if ($event.detail && $event.detail.bookId === {{ $book->id }}) { average = $event.detail.average; count = $event.detail.count; }"
                class="mt-2 inline-flex flex-wrap items-center gap-2 text-sm text-ink-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                <span class="inline-flex items-center gap-0.5" aria-hidden="true">
                    @for ($star = 1; $star <= 5; $star++)
                        <svg
                            class="size-4"
                            :class="Math.round(average * 2) / 2 >= {{ $star }} ? 'text-warning' : 'text-line'"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 0 0 .95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 0 0-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.446a1 1 0 0 0-1.176 0l-3.367 2.446c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 0 0-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 0 0 .95-.69l1.286-3.957Z" />
                        </svg>
                    @endfor
                </span>

                <span class="font-medium tabular-nums text-ink" x-text="formattedAverage()">{{ number_format($avgRating, 1) }}</span>
                <span class="tabular-nums text-ink-muted">(<span x-text="count">{{ $ratingCount }}</span>)</span>
                <span class="text-navy hover:underline">{{ __('View ratings') }}</span>
            </a>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-wishlist-button
                    :book="$book"
                    variant="button"
                    :initial-wishlisted="(bool) ($book->is_wishlisted ?? false)"
                />
            </div>

            <livewire:books.purchase-box :book="$book" />

            <dl class="mt-8 grid grid-cols-[8.75rem_1fr] gap-y-2 border-t border-line pt-6 text-sm">
                <dt class="text-ink-muted">{{ __('Publisher') }}</dt>
                <dd class="text-ink">{{ $book->publisher }}</dd>

                <dt class="text-ink-muted">{{ __('Publish year') }}</dt>
                <dd class="tabular-nums text-ink">{{ $book->publish_year }}</dd>

                <dt class="text-ink-muted">{{ __('Pages') }}</dt>
                <dd class="tabular-nums text-ink">{{ $book->pages }}</dd>

                <dt class="text-ink-muted">{{ __('Cover type') }}</dt>
                <dd
                    data-book-cover-spec
                    x-data="{ defaultLabel: @js($book->coverLabelsText()), selectedLabel: null }"
                    x-on:book-cover-selection-changed.window="if ($event.detail && $event.detail.bookId === {{ $book->id }}) { selectedLabel = $event.detail.label ?? null; }"
                    x-text="selectedLabel ?? defaultLabel"
                >{{ $book->coverLabelsText() }}</dd>

                @if ($book->isbn)
                    <dt class="text-ink-muted">{{ __('ISBN') }}</dt>
                    <dd class="font-mono text-ink">{{ $book->isbn }}</dd>
                @endif

                <dt class="text-ink-muted">{{ __('Category') }}</dt>
                <dd class="text-ink">{{ $book->category->name }}</dd>
            </dl>
        </div>
    </div>

    @if (filled($book->description))
        <section class="mt-10 border-t border-line pt-6">
            <h2 class="mb-3 text-lg font-semibold text-ink">{{ __('Book description') }}</h2>
            <div class="max-w-3xl text-sm leading-relaxed text-ink">
                {!! nl2br(e($book->description)) !!}
            </div>
        </section>
    @endif

    <section id="ratings" class="mt-10 border-t border-line pt-8">
        <livewire:books.rating-box :book="$book" />
    </section>

    @if ($relatedBooks->isNotEmpty())
        <section class="mt-10 border-t border-line pt-8">
            <h2 class="mb-4 text-lg font-semibold text-ink">{{ __('Related books') }}</h2>
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($relatedBooks as $relatedBook)
                    <x-book-card :book="$relatedBook" />
                @endforeach
            </div>
        </section>
    @endif
@endsection