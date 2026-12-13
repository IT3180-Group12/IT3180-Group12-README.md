@extends('layouts.shop')

@section('full_bleed', true)

@section('content')
    {{-- HERO --}}
    <section class="relative flex min-h-[calc(100dvh-4.5rem)] w-full items-center overflow-hidden border-b border-line bg-surface py-8 lg:py-10">
        {{-- 1. Ảnh nền chìm --}}
        <div aria-hidden="true"
             style="background-image: var(--hero-bg-image);"
             class="pointer-events-none absolute inset-0 bg-cover bg-[center_62%] bg-no-repeat transition-all duration-300"></div>

        {{-- 2. Lớp phủ token bg-surface để làm ảnh chìm vào tông màu trang (giảm số /75 xuống /65 nếu muốn ảnh đậm hơn) --}}
        <div aria-hidden="true"
     class="pointer-events-none absolute inset-0 bg-gradient-to-r from-surface/70 via-surface/65 to-surface/35"></div>

        {{-- 3. Nội dung chính --}}
        <div class="relative z-10 mx-auto grid w-full max-w-6xl items-center gap-8 px-6 sm:px-8 lg:grid-cols-12 lg:gap-10 lg:px-8">
            <div class="space-y-5 lg:col-span-5 lg:-translate-y-30">
                <h1 style="text-shadow: var(--hero-title-shadow);"
                    class="max-w-md text-3xl font-black leading-[1.08] tracking-tight text-[var(--color-hero-title)] sm:text-4xl lg:text-5xl">
                    {{ __('Your library') }}
                </h1>

                <p style="text-shadow: var(--hero-subtitle-shadow);"
                   class="max-w-sm text-sm leading-relaxed text-[var(--color-hero-subtitle)] sm:text-base">
                    {{ __('Search by genre, author and price.') }}
                </p>

                <div class="pt-1">
                    <a href="#catalog-anchor"
                       onclick="document.getElementById('catalog-anchor')?.scrollIntoView({ behavior: 'smooth' }); return false;"
                       class="inline-flex items-center justify-center rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-on-brand transition hover:bg-brand-hover">
                        {{ __('Explore now') }}
                    </a>
                </div>
            </div>

            {{-- SÁCH TRÊN HERO --}}
            <div class="lg:col-span-7">
                <div class="grid w-full max-w-lg grid-cols-2 gap-5 sm:gap-7 lg:ml-auto lg:mr-0 lg:gap-8">
                    @foreach ([
                        [
                            'slug' => 'nha-gia-kim',
                            'title' => 'Nhà Giả Kim',
                            'tilt' => '-rotate-3 -translate-y-1.5',
                        ],
                        [
                            'slug' => 'dac-nhan-tam',
                            'title' => 'Đắc Nhân Tâm',
                            'tilt' => 'rotate-3 translate-y-3',
                        ],
                        [
                            'slug' => 'clean-code',
                            'title' => 'Clean Code',
                            'tilt' => 'rotate-2 -translate-y-1',
                        ],
                        [
                            'slug' => 'designing-data-intensive-applications',
                            'title' => 'Designing Data-Intensive Applications',
                            'tilt' => '-rotate-3 translate-y-3.5',
                        ],
                    ] as $item)
                        <a href="{{ route('books.show', $item['slug']) }}"
                           class="group aspect-square overflow-hidden rounded-2xl border border-line bg-paper p-2.5 transition duration-300 hover:rotate-0 hover:scale-[1.03] {{ $item['tilt'] }}">
                            <img src="{{ asset('images/demo/'.$item['slug'].'.svg') }}"
                                 alt="{{ __('Cover of :title', ['title' => $item['title']]) }}"
                                 class="h-full w-full rounded-xl object-cover transition duration-300 group-hover:scale-105">
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- SẢN PHẨM --}}
    <section id="catalog-section" aria-labelledby="heading-catalog" class="mx-auto max-w-6xl px-4 py-12">
        <div id="catalog-anchor" class="scroll-mt-8"></div>

        <div class="space-y-8">
            <h2 id="heading-catalog" class="text-center text-2xl font-extrabold uppercase tracking-tight text-ink sm:text-3xl">
                {{ __('Products') }}
            </h2>

            @if (($books ?? collect())->isEmpty())
                <p class="rounded-lg border border-dashed border-ink-muted bg-surface p-10 text-center text-ink-muted">
                    {{ __('No matching books yet. Try clearing filters to view all.') }}
                </p>
            @else
                <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 sm:gap-y-10 lg:grid-cols-4">
                    @foreach ($books as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>

                <div class="pt-2 text-center">
                    <a href="{{ route('books.index') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-full border border-line bg-paper px-6 py-2.5 text-sm font-semibold text-ink transition hover:bg-surface">
                        <span>{{ __('View all') }}</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- NÚT MŨI TÊN --}}
    <button type="button"
            id="scroll-to-top-btn"
            aria-label="{{ __('Back to top') }}"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            style="position: fixed; bottom: 1rem; right: 1rem; z-index: 9999;"
            class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-line bg-paper text-ink shadow-sm hover:border-brand hover:bg-brand hover:text-on-brand">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd" />
        </svg>
    </button>
@endsection