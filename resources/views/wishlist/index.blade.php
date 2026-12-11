@extends('layouts.shop')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Wishlist') }}</h1>
                <p class="mt-1 text-sm text-ink-muted">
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
            <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 sm:gap-y-10 lg:grid-cols-4">
                @foreach ($books as $book)
                    <x-book-card :book="$book" />
                @endforeach
            </div>

            <div>
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection