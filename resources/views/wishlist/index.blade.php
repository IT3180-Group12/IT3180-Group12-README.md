@extends('layouts.shop')

@section('content')
    <div
        x-data="{
            removedIds: [],
            totalCount: {{ (int) $books->total() }},
            onWishlistUpdated(event) {
                const detail = event.detail ?? {};
                if (detail.wishlisted === false && detail.bookId !== undefined) {
                    const id = Number(detail.bookId);
                    if (! this.removedIds.includes(id)) {
                        this.removedIds.push(id);
                    }
                    if (typeof detail.count === 'number') {
                        this.totalCount = detail.count;
                    } else {
                        this.totalCount = Math.max(0, this.totalCount - 1);
                    }
                }
            },
            formatCountText() {
                const count = this.totalCount;
                if (count <= 0) {
                    return @js(trans_choice('{0} No saved books yet.|{1} :count saved book.|[2,*] :count saved books.', 0, ['count' => 0]));
                }
                if (count === 1) {
                    return @js(trans_choice('{0} No saved books yet.|{1} :count saved book.|[2,*] :count saved books.', 1, ['count' => 1]));
                }
                const template = @js(trans_choice('{0} No saved books yet.|{1} :count saved book.|[2,*] :count saved books.', 2, ['count' => ':count']));
                return template.replace(':count', String(count));
            }
        }"
        @wishlist-updated.window="onWishlistUpdated($event)"
        class="mx-auto max-w-6xl space-y-6"
    >
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Wishlist') }}</h1>
                <p class="mt-1 text-sm text-ink-muted" x-text="formatCountText()">
                    {{ trans_choice('{0} No saved books yet.|{1} :count saved book.|[2,*] :count saved books.', $books->total(), ['count' => $books->total()]) }}
                </p>
            </div>

            <a href="{{ route('books.index') }}"
               class="inline-flex items-center rounded-lg border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:border-brand hover:text-brand">
                {{ __('Continue browsing') }}
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-brand/30 bg-surface px-4 py-3 text-sm text-brand">
                {{ session('status') }}
            </div>
        @endif

        @if ($books->isEmpty())
            <div class="rounded-xl border border-dashed border-line bg-surface px-6 py-12 text-center">
                <p class="text-base font-semibold text-ink">{{ __('Your wishlist is empty.') }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ __('Click the heart icon on any book to save it for later.') }}</p>
                <a href="{{ route('books.index') }}"
                   class="mt-5 inline-flex items-center justify-center rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-on-brand transition hover:bg-brand-hover">
                    {{ __('Explore books') }}
                </a>
            </div>
        @else
            <div x-show="totalCount > 0" class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 sm:gap-y-10 lg:grid-cols-4">
                @foreach ($books as $book)
                    <div x-show="!removedIds.includes({{ (int) $book->id }})" x-cloak>
                        <x-book-card :book="$book" />
                    </div>
                @endforeach
            </div>

            <div x-show="totalCount <= 0" x-cloak class="rounded-xl border border-dashed border-line bg-surface px-6 py-12 text-center">
                <p class="text-base font-semibold text-ink">{{ __('Your wishlist is empty.') }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ __('Click the heart icon on any book to save it for later.') }}</p>
                <a href="{{ route('books.index') }}"
                   class="mt-5 inline-flex items-center justify-center rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-on-brand transition hover:bg-brand-hover">
                    {{ __('Explore books') }}
                </a>
            </div>

            <div x-show="totalCount > 0">
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection