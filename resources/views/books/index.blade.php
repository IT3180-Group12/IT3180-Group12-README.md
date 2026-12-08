@extends('layouts.shop')

@section('full_bleed', true)

@section('content')
    {{-- Banner phủ kín khung nhìn đầu tiên, tràn 2 mép không bị thanh dịch ngang --}}
    <section class="flex min-h-[calc(100dvh-4.5rem)] w-full items-center border-b border-line bg-surface py-12">
        <div class="mx-auto grid w-full max-w-7xl items-center gap-10 px-6 sm:px-8 lg:grid-cols-12 lg:gap-12 lg:px-10">
            <div class="space-y-6 lg:col-span-5">
                <h1 class="max-w-lg text-4xl font-black leading-[1.06] tracking-tight text-ink sm:text-5xl lg:text-6xl">
                    {{ __('Find your next book') }}
                </h1>

                <p class="max-w-md text-base leading-relaxed text-ink-muted sm:text-lg">
                    {{ __('Browse books by genre, author and price that suit you.') }}
                </p>

                <div class="pt-2">
                    <a href="#catalog-anchor"
                       onclick="document.getElementById('catalog-anchor')?.scrollIntoView({ behavior: 'smooth' }); return false;"
                       class="inline-flex items-center justify-center rounded-full bg-brand px-8 py-3.5 text-sm font-semibold text-on-brand transition hover:bg-brand-hover">
                        {{ __('Explore now') }}
                    </a>
                </div>
            </div>

            {{-- Cụm 4 bìa sách xếp kiểu chong chóng, dãn rộng & đẩy sang phía bên phải --}}
            <div class="lg:col-span-7">
                <div class="grid w-full max-w-2xl grid-cols-2 gap-6 sm:gap-9 lg:ml-auto lg:mr-0 lg:gap-12">
                    @foreach ([
                        [
                            'slug' => 'nha-gia-kim',
                            'title' => 'Nhà Giả Kim',
                            'tilt' => '-rotate-3 -translate-y-2',
                        ],
                        [
                            'slug' => 'dac-nhan-tam',
                            'title' => 'Đắc Nhân Tâm',
                            'tilt' => 'rotate-3 translate-y-4',
                        ],
                        [
                            'slug' => 'clean-code',
                            'title' => 'Clean Code',
                            'tilt' => 'rotate-2 -translate-y-1',
                        ],
                        [
                            'slug' => 'designing-data-intensive-applications',
                            'title' => 'Designing Data-Intensive Applications',
                            'tilt' => '-rotate-3 translate-y-5',
                        ],
                    ] as $item)
                        <a href="{{ route('books.show', $item['slug']) }}"
                           class="group aspect-square overflow-hidden rounded-3xl border border-line bg-paper p-3.5 transition duration-300 hover:rotate-0 hover:scale-[1.03] {{ $item['tilt'] }}">
                            <img src="{{ asset('images/demo/'.$item['slug'].'.svg') }}"
                                 alt="{{ __('Cover of :title', ['title' => $item['title']]) }}"
                                 class="h-full w-full rounded-2xl object-cover transition duration-300 group-hover:scale-105">
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Mục Sản phẩm: Tiêu đề -> Bộ lọc client-side -> Lưới sản phẩm --}}
    <section id="catalog-section" aria-labelledby="heading-catalog" class="mx-auto max-w-6xl px-4 py-12">
        <div id="catalog-anchor" class="scroll-mt-8"></div>

        <div class="space-y-8">
            <h2 id="heading-catalog" class="text-center text-2xl font-extrabold uppercase tracking-tight text-ink sm:text-3xl">
                {{ __('Products') }}
            </h2>

            @if ($errors->any())
                <div class="rounded-md border border-danger bg-surface p-3 text-sm text-danger">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Bộ lọc trực tiếp trên danh sách sách đã có (không reload trang) --}}
            <form id="local-filter-form" method="GET" action="{{ route('books.index') }}"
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

                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit"
                            class="rounded-md bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">
                        {{ __('Filter') }}
                    </button>
                    <button type="button" id="clear-local-filters"
                            class="rounded-md border border-ink-muted bg-paper px-4 py-2 text-sm text-ink hover:bg-surface">
                        {{ __('Clear filters') }}
                    </button>
                </div>
            </form>

            @if ($books->isNotEmpty())
                <p id="local-books-count" class="text-sm text-ink-muted">
                    {{ __('Found :count books', ['count' => $books->count()]) }}
                </p>

                <div id="local-books-grid" class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 sm:gap-y-10 lg:grid-cols-4">
                    @foreach ($books as $index => $book)
                        @php
                            $range = $book->priceRange();
                            $catSlug = data_get($book, 'category.slug', '');
                            $pubName = (string) ($book->publisher ?? '');
                            $soldCount = (int) ($book->sold_count ?? $book->orders_count ?? 0);
                        @endphp
                        <div class="local-book-item flex"
                             data-index="{{ $index }}"
                             data-category="{{ $catSlug }}"
                             data-publisher="{{ $pubName }}"
                             data-min-price="{{ (int) ($range['min'] ?? 0) }}"
                             data-max-price="{{ (int) ($range['max'] ?? 0) }}"
                             data-sold="{{ $soldCount }}">
                            <div class="w-full">
                                <x-book-card :book="$book" />
                            </div>
                        </div>
                    @endforeach
                </div>

                <p id="local-empty-state"
                   class="hidden rounded-lg border border-dashed border-ink-muted bg-surface p-10 text-center text-ink-muted">
                    {{ __('No matching books yet. Try clearing filters to view all.') }}
                </p>

                @if ($books->hasPages())
                    <div class="pt-4">
                        {{ $books->links('pagination::tailwind') }}
                    </div>
                @endif
            @else
                <p class="rounded-lg border border-dashed border-ink-muted bg-surface p-10 text-center text-ink-muted">
                    @if (filled(request('q')))
                        {{ __('No books found matching ":query". Try another keyword or clear filters.', ['query' => request('q')]) }}
                    @else
                        {{ __('No matching books yet. Try clearing filters to view all.') }}
                    @endif
                </p>
            @endif
        </div>
    </section>

    <script>
        (() => {
            const form = document.getElementById('local-filter-form');
            const grid = document.getElementById('local-books-grid');
            const countEl = document.getElementById('local-books-count');
            const emptyEl = document.getElementById('local-empty-state');
            const clearBtn = document.getElementById('clear-local-filters');

            if (!form || !grid) return;

            const categoryEl = document.getElementById('category');
            const publisherEl = document.getElementById('publisher');
            const minPriceEl = document.getElementById('min_price');
            const maxPriceEl = document.getElementById('max_price');
            const sortEl = document.getElementById('sort');

            const items = Array.from(grid.querySelectorAll('.local-book-item'));

            function applyLocalFilter() {
                const selectedCategory = (categoryEl?.value || '').trim();
                const selectedPublisher = (publisherEl?.value || '').trim();
                const minPrice = minPriceEl?.value !== '' ? Number(minPriceEl.value) : null;
                const maxPrice = maxPriceEl?.value !== '' ? Number(maxPriceEl.value) : null;
                const sortBy = sortEl?.value || 'newest';

                const matched = items.filter((el) => {
                    const itemCat = (el.dataset.category || '').trim();
                    const itemPub = (el.dataset.publisher || '').trim();
                    const itemMin = Number(el.dataset.minPrice || 0);
                    const itemMax = Number(el.dataset.maxPrice || 0);

                    if (selectedCategory && itemCat !== selectedCategory) return false;
                    if (selectedPublisher && itemPub !== selectedPublisher) return false;
                    if (minPrice !== null && !Number.isNaN(minPrice) && itemMax < minPrice) return false;
                    if (maxPrice !== null && !Number.isNaN(maxPrice) && itemMin > maxPrice) return false;

                    return true;
                });

                matched.sort((a, b) => {
                    if (sortBy === 'price_asc') {
                        return Number(a.dataset.minPrice || 0) - Number(b.dataset.minPrice || 0);
                    }
                    if (sortBy === 'price_desc') {
                        return Number(b.dataset.maxPrice || 0) - Number(a.dataset.maxPrice || 0);
                    }
                    if (sortBy === 'bestseller') {
                        return Number(b.dataset.sold || 0) - Number(a.dataset.sold || 0);
                    }
                    return Number(a.dataset.index || 0) - Number(b.dataset.index || 0);
                });

                const matchedSet = new Set(matched);
                items.forEach((el) => {
                    el.classList.toggle('hidden', !matchedSet.has(el));
                });

                matched.forEach((el) => {
                    grid.appendChild(el);
                });

                if (countEl) {
                    countEl.textContent = `{{ __('Found :count books', ['count' => '__COUNT__']) }}`.replace('__COUNT__', matched.length);
                }

                if (emptyEl) {
                    emptyEl.classList.toggle('hidden', matched.length > 0);
                }
            }

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                applyLocalFilter();
            });

            [categoryEl, publisherEl, sortEl].forEach((el) => {
                el?.addEventListener('change', applyLocalFilter);
            });

            [minPriceEl, maxPriceEl].forEach((el) => {
                el?.addEventListener('input', applyLocalFilter);
            });

            clearBtn?.addEventListener('click', () => {
                if (categoryEl) categoryEl.value = '';
                if (publisherEl) publisherEl.value = '';
                if (minPriceEl) minPriceEl.value = '';
                if (maxPriceEl) maxPriceEl.value = '';
                if (sortEl) sortEl.value = 'newest';
                applyLocalFilter();
            });

            applyLocalFilter();
        })();
    </script>
@endsection