@extends('layouts.shop')

@push('head')
    <meta name="description" content="{{ __('Browse books by category, publisher, price and reader ratings.') }}">
    <link rel="canonical" href="{{ route('books.index') }}">
@endpush

@section('full_bleed', true)

@section('content')
    @php
        $activeCategory = collect($categories)->firstWhere('slug', request('category'));
        $activeQuery = collect(request()->only(['q', 'category', 'publisher', 'min_price', 'max_price', 'min_rating', 'sort']))
            ->filter(fn ($value): bool => filled($value))
            ->all();

        $activeChips = [];
        if (filled(request('q'))) {
            $activeChips['q'] = __('Keyword: :value', ['value' => request('q')]);
        }
        if ($activeCategory) {
            $activeChips['category'] = __('Category: :value', ['value' => $activeCategory->name]);
        } elseif (filled(request('category'))) {
            $activeChips['category'] = __('Category: :value', ['value' => request('category')]);
        }
        if (filled(request('publisher'))) {
            $activeChips['publisher'] = __('Publisher: :value', ['value' => request('publisher')]);
        }
        if (filled(request('min_price'))) {
            $activeChips['min_price'] = __('Price from :value đ', ['value' => number_format((int) request('min_price'), 0, ',', '.')]);
        }
        if (filled(request('max_price'))) {
            $activeChips['max_price'] = __('Price up to :value đ', ['value' => number_format((int) request('max_price'), 0, ',', '.')]);
        }
        if (filled(request('min_rating'))) {
            $activeChips['min_rating'] = trans_choice('From :count star|From :count stars', (int) request('min_rating'));
        }
    @endphp

    <section aria-label="{{ __('All books') }}" class="mx-auto max-w-6xl px-4 py-6">
        <div class="space-y-5">
            @if ($errors->any())
                <div role="alert" class="rounded-md border border-danger bg-surface p-3.5 text-sm text-danger">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('books.index') }}"
                  class="grid gap-3 rounded-lg border border-line bg-surface p-4 sm:grid-cols-2 lg:grid-cols-6">
                <input type="hidden" name="q" value="{{ request('q') }}">

                <div>
                    <label for="category" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('Category') }}
                    </label>
                    <select id="category" name="category"
                            class="w-full rounded-md border border-ink-muted bg-paper px-3 py-2 text-sm text-ink">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="publisher" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('Publisher') }}
                    </label>
                    <select id="publisher" name="publisher"
                            class="w-full rounded-md border border-ink-muted bg-paper px-3 py-2 text-sm text-ink">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($publishers as $publisher)
                            <option value="{{ $publisher }}" @selected(request('publisher') === $publisher)>
                                {{ $publisher }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="min_price" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('Price from (VND)') }}
                    </label>
                    <input id="min_price" type="number" name="min_price" min="0" step="1000"
                           value="{{ request('min_price') }}"
                           placeholder="{{ __('e.g. 0') }}"
                           class="w-full rounded-md border border-ink-muted bg-paper px-3 py-2 text-sm tabular-nums text-ink placeholder:text-ink-muted/60">
                </div>

                <div>
                    <label for="max_price" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('Price to (VND)') }}
                    </label>
                    <input id="max_price" type="number" name="max_price" min="0" step="1000"
                           value="{{ request('max_price') }}"
                           placeholder="{{ __('e.g. 500,000') }}"
                           class="w-full rounded-md border border-ink-muted bg-paper px-3 py-2 text-sm tabular-nums text-ink placeholder:text-ink-muted/60">
                </div>

                <div>
                    <label for="min_rating" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('Rating') }}
                    </label>
                    <select id="min_rating" name="min_rating"
                            class="w-full rounded-md border border-ink-muted bg-paper px-3 py-2 text-sm text-ink">
                        <option value="">{{ __('All') }}</option>
                        @for ($stars = 5; $stars >= 1; $stars--)
                            <option value="{{ $stars }}" @selected((string) request('min_rating') === (string) $stars)>
                                {{ trans_choice('From :count star|From :count stars', $stars) }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="sort" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('Sort by') }}
                    </label>
                    <select id="sort" name="sort"
                            class="w-full rounded-md border border-ink-muted bg-paper px-3 py-2 text-sm text-ink">
                        <option value="newest" @selected(request('sort', 'newest') === 'newest')>{{ __('Newest') }}</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>{{ __('Price: low to high') }}</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('Price: high to low') }}</option>
                        <option value="bestseller" @selected(request('sort') === 'bestseller')>{{ __('Best selling') }}</option>
                        <option value="rating_desc" @selected(request('sort') === 'rating_desc')>{{ __('Highest rated') }}</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-1 sm:col-span-2 lg:col-span-6">
                    <button type="submit"
                            class="inline-flex cursor-pointer items-center rounded-md border border-transparent bg-brand px-4 py-1.5 text-sm font-medium text-on-brand hover:bg-brand-hover">
                        {{ __('Filter') }}
                    </button>
                    <a href="{{ route('books.index') }}"
                       class="inline-flex items-center rounded-md border border-ink-muted bg-paper px-4 py-1.5 text-sm text-ink hover:bg-surface">
                        {{ __('Clear filters') }}
                    </a>
                </div>
            </form>

            @if ($activeChips !== [])
                <div class="flex flex-wrap items-center gap-2" aria-label="{{ __('Active filters') }}">
                    <span class="text-xs font-medium text-ink-muted">{{ __('Filtering by:') }}</span>
                    @foreach ($activeChips as $chipKey => $chipLabel)
                        <a href="{{ route('books.index', \Illuminate\Support\Arr::except($activeQuery, [$chipKey])) }}"
                           aria-label="{{ __('Remove filter :filter', ['filter' => $chipLabel]) }}"
                           class="inline-flex items-center gap-1.5 rounded-full border border-line bg-navy-soft px-3 py-1 text-xs font-medium text-navy transition hover:border-navy">
                            <span>{{ $chipLabel }}</span>
                            <span aria-hidden="true">&times;</span>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($books->isEmpty())
                <p class="rounded-lg border border-dashed border-ink-muted bg-surface p-10 text-center text-ink-muted">
                    @if (filled(request('q')))
                        {{ __('No matching books found for ":query". Try another keyword or clear filters.', ['query' => request('q')]) }}
                    @else
                        {{ __('No books match your filters. Try clearing filters to view all books.') }}
                    @endif
                </p>
            @else
                <p class="text-sm tabular-nums text-ink-muted">
                    {{ trans_choice('Found :count book|Found :count books', $books->total()) }}
                </p>

                <div class="grid grid-cols-2 gap-x-4 gap-y-6 sm:gap-x-6 sm:gap-y-8 lg:grid-cols-4">
                    @foreach ($books as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>

                @if ($books->hasPages())
                    <div class="pt-4">
                        {{ $books->links('pagination::tailwind') }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection