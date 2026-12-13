@php
    use App\Models\BookCover;
    use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

    $hasOpenModal = $showBookModal || $showImportModal;
@endphp

<div class="space-y-6">
    @if ($feedbackMessage)
        @php
            $feedbackClasses = match ($feedbackType) {
                'warning' => 'border-warning/30 text-warning',
                'danger' => 'border-danger/30 text-danger',
                default => 'border-success/30 text-success',
            };
        @endphp
        <div role="status" class="flex items-center justify-between gap-3 rounded-xl border bg-surface px-4 py-3 text-sm font-medium {{ $feedbackClasses }}">
            <span>{{ $feedbackMessage }}</span>
            <button
                type="button"
                wire:click="dismissFeedback"
                aria-label="{{ __('Close notification') }}"
                class="cursor-pointer rounded-md p-1 text-ink-muted transition hover:bg-paper hover:text-ink"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">
                {{ __('Book & inventory management') }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ __('Manage book titles, cover variants, pricing, storefront visibility, and atomic stock imports.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.dashboard') }}"
                class="inline-flex items-center rounded-lg border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition hover:bg-paper"
            >
                {{ __('Admin Dashboard') }}
            </a>
            <a
                href="{{ route('admin.categories.index') }}"
                class="inline-flex items-center rounded-lg border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition hover:bg-paper"
            >
                {{ __('Manage Categories') }}
            </a>
            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex cursor-pointer items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy {{ $hasOpenModal ? 'border border-line bg-surface text-ink hover:bg-paper' : 'bg-brand text-on-brand hover:bg-brand-hover' }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('Add new book') }}</span>
            </button>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Total books') }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-ink tabular-nums">
                {{ $totalBooks }}
            </p>
            <p class="mt-1 text-xs text-ink-muted">
                {{ __(':active visible · :hidden hidden', ['active' => $activeBooks, 'hidden' => $hiddenBooks]) }}
            </p>
        </div>

        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Visible books') }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-success tabular-nums">
                {{ $activeBooks }}
            </p>
            <p class="mt-1 text-xs text-success">
                {{ __('Shown on storefront when category is active') }}
            </p>
        </div>

        <button
            type="button"
            wire:click="setStockFilter('low_stock')"
            class="cursor-pointer rounded-xl border bg-surface p-5 text-left transition hover:bg-paper {{ $stockFilter === 'low_stock' ? 'border-navy bg-navy-soft' : 'border-line' }}"
        >
            <p class="text-sm font-medium text-ink-muted">{{ __('Low stock') }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-warning tabular-nums">
                {{ $lowStockBooksCount }}
            </p>
            <p class="mt-1 text-xs text-warning">
                {{ __(':count cover variants ≤ :threshold', ['count' => $lowStockVariantsCount, 'threshold' => BookCover::LOW_STOCK_THRESHOLD]) }}
            </p>
        </button>

        <button
            type="button"
            wire:click="setStockFilter('out_of_stock')"
            class="cursor-pointer rounded-xl border bg-surface p-5 text-left transition hover:bg-paper {{ $stockFilter === 'out_of_stock' ? 'border-navy bg-navy-soft' : 'border-line' }}"
        >
            <p class="text-sm font-medium text-ink-muted">{{ __('Out of stock') }}</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-danger tabular-nums">
                {{ $outOfStockBooksCount }}
            </p>
            <p class="mt-1 text-xs text-danger">
                {{ __(':count cover variants at 0', ['count' => $outOfStockVariantsCount]) }}
            </p>
        </button>
    </div>

    {{-- QT-02 / BR-17 Low-Stock & Out-of-Stock Alert Banner --}}
    @if ($lowStockVariantsCount > 0 || $outOfStockVariantsCount > 0)
        <div role="alert" class="flex flex-col gap-3 rounded-xl border border-warning/40 bg-brand-soft px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <p class="text-sm font-semibold text-ink">
                    {{ __('Inventory warning (low-stock threshold ≤ :threshold)', ['threshold' => BookCover::LOW_STOCK_THRESHOLD]) }}
                </p>
                <p class="text-xs text-ink-muted">
                    {{ __('There are :low low-stock cover variants and :out out-of-stock cover variants that need restocking.', ['low' => $lowStockVariantsCount, 'out' => $outOfStockVariantsCount]) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($lowStockVariantsCount > 0)
                    <button
                        type="button"
                        wire:click="setStockFilter('low_stock')"
                        class="cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $stockFilter === 'low_stock' ? 'border-navy bg-navy-soft text-navy' : 'border-line bg-paper text-ink hover:bg-surface' }}"
                    >
                        {{ __('Filter low stock (:count)', ['count' => $lowStockBooksCount]) }}
                    </button>
                @endif

                @if ($outOfStockVariantsCount > 0)
                    <button
                        type="button"
                        wire:click="setStockFilter('out_of_stock')"
                        class="cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $stockFilter === 'out_of_stock' ? 'border-navy bg-navy-soft text-navy' : 'border-line bg-paper text-ink hover:bg-surface' }}"
                    >
                        {{ __('Filter out of stock (:count)', ['count' => $outOfStockBooksCount]) }}
                    </button>
                @endif

                @if ($stockFilter !== 'all')
                    <button
                        type="button"
                        wire:click="setStockFilter('all')"
                        class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-surface"
                    >
                        {{ __('Show all') }}
                    </button>
                @endif
            </div>
        </div>
    @endif

    {{-- Filters & Search Toolbar --}}
    <div class="space-y-3 rounded-xl border border-line bg-surface p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)_minmax(0,1.05fr)_minmax(0,0.9fr)]">
            <div>
                <label for="admin-books-search" class="sr-only">{{ __('Search books') }}</label>
                <input
                    id="admin-books-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Search by title, author or ISBN') }}"
                    class="w-full rounded-lg border border-ink-muted/40 bg-paper px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-navy focus:outline-none"
                >
            </div>

            <div>
                <label for="admin-books-category" class="sr-only">{{ __('Category') }}</label>
                <select
                    id="admin-books-category"
                    wire:model.live="categoryFilter"
                    class="w-full rounded-lg border border-ink-muted/40 bg-paper pl-3 pr-8 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                >
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="admin-books-publisher" class="sr-only">{{ __('Publisher') }}</label>
                <select
                    id="admin-books-publisher"
                    wire:model.live="publisherFilter"
                    class="w-full rounded-lg border border-ink-muted/40 bg-paper pl-3 pr-8 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                >
                    <option value="">{{ __('All publishers') }}</option>
                    @foreach ($publishers as $pub)
                        <option value="{{ $pub }}">{{ $pub }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="admin-books-status" class="sr-only">{{ __('Status') }}</label>
                <select
                    id="admin-books-status"
                    wire:model.live="statusFilter"
                    class="w-full rounded-lg border border-ink-muted/40 bg-paper pl-3 pr-8 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                >
                    <option value="all">{{ __('All statuses') }}</option>
                    <option value="active">{{ __('Visible') }}</option>
                    <option value="inactive">{{ __('Hidden') }}</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter by inventory status') }}">
                <button
                    type="button"
                    wire:click="setStockFilter('all')"
                    class="cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $stockFilter === 'all' ? 'border-navy bg-navy-soft text-navy' : 'border-line bg-paper text-ink-muted hover:text-ink' }}"
                >
                    {{ __('All inventory') }}
                </button>
                <button
                    type="button"
                    wire:click="setStockFilter('low_stock')"
                    class="cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $stockFilter === 'low_stock' ? 'border-navy bg-navy-soft text-navy' : 'border-line bg-paper text-warning hover:bg-surface' }}"
                >
                    {{ __('Low stock') }} ({{ $lowStockBooksCount }})
                </button>
                <button
                    type="button"
                    wire:click="setStockFilter('out_of_stock')"
                    class="cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium transition {{ $stockFilter === 'out_of_stock' ? 'border-navy bg-navy-soft text-navy' : 'border-line bg-paper text-danger hover:bg-surface' }}"
                >
                    {{ __('Out of stock') }} ({{ $outOfStockBooksCount }})
                </button>
            </div>

            @if ($hasActiveFilters)
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-surface"
                >
                    {{ __('Clear filters') }}
                </button>
            @endif
        </div>
    </div>

    {{-- Books Table --}}
    <div class="overflow-hidden rounded-xl border border-line bg-surface">
        @if ($books->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-base font-semibold text-ink">{{ __('No books found.') }}</p>
                <p class="mt-1 text-sm text-ink-muted">
                    {{ $hasActiveFilters ? __('Try adjusting your search keywords or clearing filters.') : __('Click "Add new book" to add your first book title.') }}
                </p>
                @if ($hasActiveFilters)
                    <button
                        type="button"
                        wire:click="clearFilters"
                        class="mt-4 cursor-pointer rounded-lg border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:bg-surface"
                    >
                        {{ __('Clear filters') }}
                    </button>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-left text-sm">
                    <thead class="bg-paper text-xs font-semibold uppercase text-ink-muted">
                        <tr>
                            <th class="px-4 py-3.5">{{ __('Book') }}</th>
                            <th class="px-4 py-3.5">{{ __('Category') }}</th>
                            <th class="px-4 py-3.5">{{ __('Cover variants & prices') }}</th>
                            <th class="px-4 py-3.5">{{ __('Inventory') }}</th>
                            <th class="px-4 py-3.5">{{ __('Status') }}</th>
                            <th class="px-4 py-3.5 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($books as $book)
                            <tr wire:key="admin-book-{{ $book->id }}" class="align-top transition hover:bg-paper/60">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-start gap-3">
                                        <img
                                            src="{{ $book->coverUrl() }}"
                                            alt="{{ __('Cover of :title', ['title' => $book->title]) }}"
                                            class="h-16 w-12 shrink-0 rounded border border-line bg-paper object-cover"
                                        >
                                        <div class="min-w-0 space-y-0.5">
                                            <p class="font-semibold text-ink">{{ $book->title }}</p>
                                            <p class="text-xs text-ink-muted">{{ $book->author }}</p>
                                            <p class="text-xs text-ink-muted">
                                                {{ $book->publisher }} · {{ $book->publish_year }} · {{ __(':count pages', ['count' => $book->pages]) }}
                                            </p>
                                            @if (filled($book->isbn))
                                                <p class="font-mono text-xs text-ink-muted">ISBN: {{ $book->isbn }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 text-sm text-ink">
                                    <span>{{ $book->category?->name ?? '—' }}</span>
                                    @if ($book->category && ! $book->category->is_active)
                                        <span class="mt-1 block text-xs font-medium text-warning">
                                            {{ __('Parent category is hidden') }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5">
                                    <ul class="space-y-1.5">
                                        @foreach ($book->covers as $cover)
                                            <li class="flex items-center justify-between gap-3 text-xs">
                                                <span class="font-medium text-ink">{{ $cover->coverLabel() }}</span>
                                                <span class="font-semibold text-navy tabular-nums">
                                                    {{ number_format($cover->price, 0, ',', '.') }} đ
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>

                                <td class="px-4 py-3.5">
                                    <ul class="space-y-1.5">
                                        @foreach ($book->covers as $cover)
                                            @php
                                                $stockClass = match (true) {
                                                    $cover->stock <= 0 => 'border-danger/30 text-danger',
                                                    $cover->stock <= BookCover::LOW_STOCK_THRESHOLD => 'border-warning/30 text-warning',
                                                    default => 'border-success/30 text-success',
                                                };
                                                $stockText = match (true) {
                                                    $cover->stock <= 0 => __('Out of stock'),
                                                    $cover->stock <= BookCover::LOW_STOCK_THRESHOLD => __('Low stock (:count)', ['count' => $cover->stock]),
                                                    default => __('In stock (:count)', ['count' => $cover->stock]),
                                                };
                                            @endphp
                                            <li class="flex items-center justify-between gap-2 text-xs">
                                                <span class="text-ink-muted">{{ $cover->coverLabel() }}:</span>
                                                <button
                                                    type="button"
                                                    wire:click="openImportModal({{ $book->id }}, {{ $cover->id }})"
                                                    title="{{ __('Import stock for :cover', ['cover' => $cover->coverLabel()]) }}"
                                                    class="inline-flex cursor-pointer items-center rounded-full border bg-paper px-2 py-0.5 text-xs font-medium tabular-nums transition hover:bg-surface {{ $stockClass }}"
                                                >
                                                    {{ $stockText }}
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="mt-2 text-xs text-ink-muted tabular-nums">
                                        {{ __('Total stock: :count', ['count' => $book->totalStock()]) }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($book->is_active)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-success/30 bg-paper px-2.5 py-0.5 text-xs font-medium text-success">
                                            <span class="size-1.5 rounded-full bg-success"></span>
                                            {{ __('Visible') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-warning/30 bg-paper px-2.5 py-0.5 text-xs font-medium text-warning">
                                            <span class="size-1.5 rounded-full bg-warning"></span>
                                            {{ __('Hidden') }}
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openImportModal({{ $book->id }})"
                                            class="cursor-pointer rounded-lg border border-line bg-paper px-2.5 py-1.5 text-xs font-medium text-navy transition hover:bg-surface"
                                        >
                                            {{ __('Import stock') }}
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $book->id }})"
                                            class="cursor-pointer rounded-lg border border-line bg-paper px-2.5 py-1.5 text-xs font-medium text-ink transition hover:bg-surface"
                                        >
                                            {{ __('Edit') }}
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="toggleBookStatus({{ $book->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleBookStatus({{ $book->id }})"
                                            class="cursor-pointer rounded-lg border border-line bg-paper px-2.5 py-1.5 text-xs font-medium transition hover:bg-surface {{ $book->is_active ? 'text-warning' : 'text-success' }}"
                                        >
                                            {{ $book->is_active ? __('Hide') : __('Show') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($books->hasPages())
                <div class="border-t border-line bg-paper px-4 py-3">
                    {{ $books->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- Modal 1: Create / Edit Book & Cover Variants --}}
    @if ($showBookModal)
        @php
            $previewUrl = $existingCoverUrl;
            if ($coverImage instanceof TemporaryUploadedFile && $coverImage->isPreviewable()) {
                $previewUrl = $coverImage->temporaryUrl();
            }
        @endphp
        <div
            x-data
            @keydown.escape.window="$wire.closeBookModal()"
            @click.self="$wire.closeBookModal()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="book-modal-title"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-night/50 p-4"
        >
            <div class="my-8 w-full max-w-3xl space-y-5 rounded-xl border border-line bg-paper p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                    <div>
                        <h2 id="book-modal-title" class="text-lg font-bold text-ink">
                            {{ $editingBookId ? __('Edit book') : __('Add new book') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            {{ __('Configure book details, cover image, and individual cover variants (SP-06 & SP-07).') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeBookModal"
                        aria-label="{{ __('Close') }}"
                        class="cursor-pointer rounded-md p-1 text-ink-muted transition hover:bg-surface hover:text-ink"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveBook" class="space-y-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="book-title" class="block text-sm font-medium text-ink">
                                {{ __('Book title') }} *
                            </label>
                            <input
                                id="book-title"
                                type="text"
                                wire:model="title"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                            >
                            @error('title')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="book-author" class="block text-sm font-medium text-ink">
                                {{ __('Author') }} *
                            </label>
                            <input
                                id="book-author"
                                type="text"
                                wire:model="author"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                            >
                            @error('author')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="book-category" class="block text-sm font-medium text-ink">
                                {{ __('Category') }} *
                            </label>
                            <select
                                id="book-category"
                                wire:model="category_id"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                            >
                                <option value="">{{ __('Select a category') }}</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="book-publisher" class="block text-sm font-medium text-ink">
                                {{ __('Publisher') }} *
                            </label>
                            <input
                                id="book-publisher"
                                type="text"
                                wire:model="publisher"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                            >
                            @error('publisher')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="book-isbn" class="block text-sm font-medium text-ink">
                                {{ __('ISBN (10 or 13 digits)') }}
                            </label>
                            <input
                                id="book-isbn"
                                type="text"
                                wire:model="isbn"
                                placeholder="{{ __('Optional') }}"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:text-ink-muted focus:border-navy focus:outline-none"
                            >
                            @error('isbn')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="book-publish-year" class="block text-sm font-medium text-ink">
                                {{ __('Publish year') }} *
                            </label>
                            <input
                                id="book-publish-year"
                                type="number"
                                wire:model="publish_year"
                                min="1900"
                                max="{{ now()->year }}"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                            >
                            @error('publish_year')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="book-pages" class="block text-sm font-medium text-ink">
                                {{ __('Pages') }} *
                            </label>
                            <input
                                id="book-pages"
                                type="number"
                                wire:model="pages"
                                min="1"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                            >
                            @error('pages')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="book-cover-image" class="block text-sm font-medium text-ink">
                                {{ __('Cover image') }}
                            </label>
                            <div class="mt-1.5 flex flex-wrap items-center gap-4">
                                @if ($previewUrl)
                                    <img
                                        src="{{ $previewUrl }}"
                                        alt="{{ __('Cover image preview') }}"
                                        class="h-20 w-16 shrink-0 rounded-lg border border-line bg-surface object-cover"
                                    >
                                @endif
                                <div class="min-w-0 flex-1 space-y-1">
                                    <input
                                        id="book-cover-image"
                                        type="file"
                                        wire:model="coverImage"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        class="block w-full text-xs text-ink-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-line file:bg-surface file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink hover:file:bg-paper"
                                    >
                                    <p class="text-xs text-ink-muted">{{ __('JPG, PNG, WEBP · Max 2 MB') }}</p>
                                    <p wire:loading wire:target="coverImage" class="text-xs font-medium text-navy">
                                        {{ __('Uploading image...') }}
                                    </p>
                                </div>
                            </div>
                            @error('coverImage')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="book-description" class="block text-sm font-medium text-ink">
                                {{ __('Description') }}
                            </label>
                            <textarea
                                id="book-description"
                                rows="3"
                                wire:model="description"
                                class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                            ></textarea>
                            @error('description')
                                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Cover Variants Section (SP-07) --}}
                    <div class="space-y-3 rounded-xl border border-line bg-surface p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-ink">{{ __('Cover variants & pricing') }} *</h3>
                                <p class="text-xs text-ink-muted">
                                    {{ __('Each cover type has its own unit price and stock count.') }}
                                </p>
                            </div>

                            @if (count($covers) < count(BookCover::ALLOWED_COVER_TYPES))
                                <button
                                    type="button"
                                    wire:click="addCoverRow"
                                    class="cursor-pointer rounded-lg border border-line bg-paper px-3 py-1.5 text-xs font-medium text-navy transition hover:bg-surface"
                                >
                                    + {{ __('Add cover variant') }}
                                </button>
                            @endif
                        </div>

                        @error('covers')
                            <p class="text-xs text-danger">{{ $message }}</p>
                        @enderror

                        <div class="space-y-3">
                            @foreach ($covers as $index => $coverRow)
                                <div
                                    wire:key="cover-row-{{ $index }}-{{ $coverRow['id'] ?? 'new' }}"
                                    class="grid grid-cols-1 gap-3 rounded-lg border border-line bg-paper p-3 sm:grid-cols-12 sm:items-end"
                                >
                                    <div class="sm:col-span-4">
                                        <label for="cover-type-{{ $index }}" class="block text-xs font-medium text-ink-muted">
                                            {{ __('Cover type') }}
                                        </label>
                                        <select
                                            id="cover-type-{{ $index }}"
                                            wire:model="covers.{{ $index }}.cover_type"
                                            class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-2.5 py-1.5 text-sm text-ink focus:border-navy focus:outline-none"
                                        >
                                            <option value="{{ BookCover::COVER_PAPERBACK }}">{{ __('Paperback') }}</option>
                                            <option value="{{ BookCover::COVER_HARDCOVER }}">{{ __('Hardcover') }}</option>
                                        </select>
                                        @error("covers.{$index}.cover_type")
                                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label for="cover-price-{{ $index }}" class="block text-xs font-medium text-ink-muted">
                                            {{ __('Price (đ)') }}
                                        </label>
                                        <input
                                            id="cover-price-{{ $index }}"
                                            type="number"
                                            min="1"
                                            wire:model="covers.{{ $index }}.price"
                                            class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-2.5 py-1.5 text-sm text-ink focus:border-navy focus:outline-none"
                                        >
                                        @error("covers.{$index}.price")
                                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label for="cover-stock-{{ $index }}" class="block text-xs font-medium text-ink-muted">
                                            {{ __('Stock') }}
                                        </label>
                                        <input
                                            id="cover-stock-{{ $index }}"
                                            type="number"
                                            min="0"
                                            wire:model="covers.{{ $index }}.stock"
                                            class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-2.5 py-1.5 text-sm text-ink focus:border-navy focus:outline-none"
                                        >
                                        @error("covers.{$index}.stock")
                                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="sm:col-span-2 sm:text-right">
                                        @if (count($covers) > 1 && $coverRow['can_delete'])
                                            <button
                                                type="button"
                                                wire:click="removeCoverRow({{ $index }})"
                                                class="cursor-pointer rounded-lg border border-danger/30 bg-surface px-2.5 py-1.5 text-xs font-medium text-danger transition hover:bg-paper"
                                            >
                                                {{ __('Remove') }}
                                            </button>
                                        @elseif (! $coverRow['can_delete'])
                                            <span class="block text-xs text-ink-muted">
                                                {{ __('Locked (in use)') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
                        <input
                            type="checkbox"
                            wire:model="is_active"
                            class="size-4 rounded border-ink-muted text-brand focus:ring-navy"
                        >
                        <span>{{ __('Show on storefront immediately') }}</span>
                    </label>

                    <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                        <button
                            type="button"
                            wire:click="closeBookModal"
                            class="cursor-pointer rounded-[0.625rem] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper"
                        >
                            {{ __('Cancel') }}
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="saveBook,coverImage"
                            class="cursor-pointer rounded-[0.625rem] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="saveBook">
                                {{ $editingBookId ? __('Save changes') : __('Create book') }}
                            </span>
                            <span wire:loading wire:target="saveBook">{{ __('Saving...') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal 2: Atomic Stock Import (QT-02) --}}
    @if ($showImportModal && $importingBook)
        <div
            x-data
            @keydown.escape.window="$wire.closeImportModal()"
            @click.self="$wire.closeImportModal()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="import-stock-title"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-night/50 p-4"
        >
            <div class="my-8 w-full max-w-lg space-y-5 rounded-xl border border-line bg-paper p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                    <div>
                        <h2 id="import-stock-title" class="text-lg font-bold text-ink">
                            {{ __('Import stock') }}
                        </h2>
                        <p class="mt-0.5 text-sm font-medium text-navy">
                            {{ $importingBook->title }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeImportModal"
                        aria-label="{{ __('Close') }}"
                        class="cursor-pointer rounded-md p-1 text-ink-muted transition hover:bg-surface hover:text-ink"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="importStock" class="space-y-4">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-ink">{{ __('Select cover variant to restock') }} *</p>
                        <div class="space-y-2">
                            @foreach ($importingBook->covers as $variant)
                                @php
                                    $variantStatusClass = match (true) {
                                        $variant->stock <= 0 => 'text-danger',
                                        $variant->stock <= BookCover::LOW_STOCK_THRESHOLD => 'text-warning',
                                        default => 'text-success',
                                    };
                                @endphp
                                <label
                                    wire:key="import-variant-{{ $variant->id }}"
                                    class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border p-3 transition {{ (int) $importCoverId === (int) $variant->id ? 'border-navy bg-navy-soft' : 'border-line bg-surface hover:bg-paper' }}"
                                >
                                    <span class="flex items-center gap-2.5">
                                        <input
                                            type="radio"
                                            wire:model.live="importCoverId"
                                            value="{{ $variant->id }}"
                                            class="size-4 border-ink-muted text-brand focus:ring-navy"
                                        >
                                        <span class="text-sm font-medium text-ink">{{ $variant->coverLabel() }}</span>
                                        <span class="text-xs text-ink-muted tabular-nums">
                                            ({{ number_format($variant->price, 0, ',', '.') }} đ)
                                        </span>
                                    </span>

                                    <span class="text-xs font-semibold tabular-nums {{ $variantStatusClass }}">
                                        {{ __('Current stock: :count', ['count' => $variant->stock]) }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('importCoverId')
                            <p class="text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="import-quantity" class="block text-sm font-medium text-ink">
                            {{ __('Additional quantity to import') }} *
                        </label>
                        <input
                            id="import-quantity"
                            type="number"
                            min="1"
                            max="100000"
                            wire:model="importQuantity"
                            class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink focus:border-navy focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ __('Quantity will be atomically added to the selected cover variant.') }}
                        </p>
                        @error('importQuantity')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="import-note" class="block text-sm font-medium text-ink">
                            {{ __('Import note') }}
                        </label>
                        <input
                            id="import-note"
                            type="text"
                            wire:model="importNote"
                            placeholder="{{ __('e.g., Restock batch from distributor') }}"
                            class="mt-1 w-full rounded-lg border border-ink-muted/40 bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-navy focus:outline-none"
                        >
                        @error('importNote')
                            <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($importingMovements->isNotEmpty())
                        <div class="space-y-2 rounded-lg border border-line bg-surface p-3">
                            <p class="text-xs font-semibold uppercase text-ink-muted">{{ __('Recent stock movements') }}</p>
                            <ul class="space-y-1.5 text-xs">
                                @foreach ($importingMovements as $movement)
                                    @php
                                        $movementLabel = match ($movement->type) {
                                            'import' => __('Import'),
                                            'sale' => __('Sale'),
                                            'cancel_return' => __('Order return'),
                                            default => __('Adjustment'),
                                        };
                                    @endphp
                                    <li class="flex items-start justify-between gap-2 border-t border-line/60 pt-1.5 first:border-t-0 first:pt-0">
                                        <div class="min-w-0">
                                            <span class="font-medium text-ink">
                                                {{ $movementLabel }} · {{ $movement->bookCover?->coverLabel() ?? '—' }}
                                            </span>
                                            @if (filled($movement->note))
                                                <p class="truncate text-ink-muted">{{ $movement->note }}</p>
                                            @endif
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <span class="font-semibold tabular-nums {{ $movement->quantity_change >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $movement->quantity_change >= 0 ? '+'.$movement->quantity_change : $movement->quantity_change }}
                                            </span>
                                            <p class="text-ink-muted">{{ $movement->created_at?->format('d/m/Y H:i') }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                        <button
                            type="button"
                            wire:click="closeImportModal"
                            class="cursor-pointer rounded-[0.625rem] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper"
                        >
                            {{ __('Cancel') }}
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="importStock"
                            class="cursor-pointer rounded-[0.625rem] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="importStock">{{ __('Confirm stock import') }}</span>
                            <span wire:loading wire:target="importStock">{{ __('Processing...') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
