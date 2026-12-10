@extends('layouts.shop')

@section('full_bleed', true)

@section('content')
    <section aria-label="{{ __('All books') }}" class="mx-auto max-w-6xl py-4">
        <div class="space-y-6">
            @if ($errors->any())
                <div class="rounded-md border border-danger bg-surface p-3 text-sm text-danger">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('books.index') }}"
                  class="grid gap-3 rounded-lg border border-line bg-surface p-4 sm:grid-cols-2 lg:grid-cols-5">
                <input type="hidden" name="q" value="{{ request('q') }}">

                <div>
                    <label for="category" class="mb-1 block text-xs font-medium text-ink">
                        {{ __('Category') }}
                    </label>
                    <select id="category" name="category"
                            class="w-full rounded-md border border-ink-muted bg-paper px-2 py-2 text-sm text-ink">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="publisher" class="mb-1 block text-xs font-medium text-ink">
                        {{ __('Publisher') }}
                    </label>
                    <select id="publisher" name="publisher"
                            class="w-full rounded-md border border-ink-muted bg-paper px-2 py-2 text-sm text-ink">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($publishers as $publisher)
                            <option value="{{ $publisher }}" @selected(request('publisher') === $publisher)>
                                {{ $publisher }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="min_price" class="mb-1 block text-xs font-medium text-ink">
                        {{ __('Min price (đ)') }}
                    </label>
                    <input id="min_price" type="number" name="min_price" min="0" step="1000"
                           value="{{ request('min_price') }}"
                           class="w-full rounded-md border border-ink-muted bg-paper px-2 py-2 text-sm text-ink">
                </div>

                <div>
                    <label for="max_price" class="mb-1 block text-xs font-medium text-ink">
                        {{ __('Max price (đ)') }}
                    </label>
                    <input id="max_price" type="number" name="max_price" min="0" step="1000"
                           value="{{ request('max_price') }}"
                           class="w-full rounded-md border border-ink-muted bg-paper px-2 py-2 text-sm text-ink">
                </div>

                <div>
                    <label for="sort" class="mb-1 block text-xs font-medium text-ink">
                        {{ __('Sort by') }}
                    </label>
                    <select id="sort" name="sort"
                            class="w-full rounded-md border border-ink-muted bg-paper px-2 py-2 text-sm text-ink">
                        <option value="newest" @selected(request('sort', 'newest') === 'newest')>{{ __('Newest') }}</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>{{ __('Price: low to high') }}</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('Price: high to low') }}</option>
                        <option value="bestseller" @selected(request('sort') === 'bestseller')>{{ __('Bestselling') }}</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit"
                            class="inline-flex items-center rounded-md border border-transparent bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">
                        {{ __('Filter') }}
                    </button>
                    <a href="{{ route('books.index') }}"
                       class="inline-flex items-center rounded-md border border-ink-muted bg-paper px-4 py-2 text-sm text-ink hover:bg-surface">
                        {{ __('Clear filters') }}
                    </a>
                </div>
            </form>

            @if ($books->isEmpty())
                <p class="rounded-lg border border-dashed border-ink-muted bg-surface p-10 text-center text-ink-muted">
                    @if (filled(request('q')))
                        {{ __('No books found matching ":query". Try another keyword or clear filters.', ['query' => request('q')]) }}
                    @else
                        {{ __('No matching books yet. Try clearing filters to view all.') }}
                    @endif
                </p>
            @else
                <p class="text-sm text-ink-muted">
                    {{ __('Found :count books', ['count' => $books->total()]) }}
                </p>

                <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 sm:gap-y-10 lg:grid-cols-4">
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