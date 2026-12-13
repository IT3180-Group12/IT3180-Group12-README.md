<div class="space-y-6">
    @if ($feedbackMessage)
        @php
            $feedbackClasses = match ($feedbackType) {
                'warning' => 'border-warning/30 text-warning',
                'info' => 'border-navy/30 text-navy',
                default => 'border-success/30 text-success',
            };
        @endphp
        <div role="status" class="flex items-center justify-between gap-3 rounded-xl border bg-surface px-4 py-3 text-sm font-medium {{ $feedbackClasses }}">
            <span>{{ $feedbackMessage }}</span>
            <button
                type="button"
                wire:click="dismissFeedback"
                aria-label="{{ __('Dismiss') }}"
                class="cursor-pointer rounded-md p-1 text-ink-muted transition hover:bg-paper hover:text-ink"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    <!-- Header Section -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">
                {{ __('Product category management') }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ __('Organize books by topic and control storefront visibility.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('Add new category') }}</span>
            </button>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Total categories') }}</p>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-2xl font-bold tracking-tight text-ink tabular-nums">
                    {{ $totalCategories }}
                </span>
                <span class="text-xs font-medium text-ink-muted">{{ __('All categories') }}</span>
            </div>
        </div>

        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Visible categories') }}</p>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-2xl font-bold tracking-tight text-success tabular-nums">
                    {{ $activeCategories }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-success">
                    <span class="size-2 rounded-full bg-success"></span>
                    {{ __('Visible to customers') }}
                </span>
            </div>
        </div>

        <div class="rounded-xl border border-line bg-surface p-5">
            <p class="text-sm font-medium text-ink-muted">{{ __('Hidden categories') }}</p>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <span class="text-2xl font-bold tracking-tight text-warning tabular-nums">
                    {{ $inactiveCategories }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-warning">
                    <span class="size-2 rounded-full bg-warning"></span>
                    {{ __('Hidden from storefront') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                wire:click="$set('statusFilter', 'all')"
                class="cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-medium transition {{ $statusFilter === 'all' ? 'bg-brand text-on-brand' : 'border border-line bg-paper text-ink-muted hover:text-ink' }}"
            >
                {{ __('All') }} ({{ $totalCategories }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'active')"
                class="cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-medium transition {{ $statusFilter === 'active' ? 'bg-brand text-on-brand' : 'border border-line bg-paper text-success hover:opacity-85' }}"
            >
                {{ __('Visible') }} ({{ $activeCategories }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'inactive')"
                class="cursor-pointer rounded-full px-3.5 py-1.5 text-xs font-medium transition {{ $statusFilter === 'inactive' ? 'bg-brand text-on-brand' : 'border border-line bg-paper text-warning hover:opacity-85' }}"
            >
                {{ __('Hidden') }} ({{ $inactiveCategories }})
            </button>
        </div>

        <div class="w-full sm:w-72">
            <label for="category-search" class="sr-only">{{ __('Search by category name or slug...') }}</label>
            <input
                id="category-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Search by category name or slug...') }}"
                class="w-full rounded-lg border border-line bg-paper px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-brand focus:outline-none"
            >
        </div>
    </div>

    <!-- Categories Table -->
    <div class="overflow-hidden rounded-xl border border-line bg-surface">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-paper text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="w-16 px-4 py-3.5 whitespace-nowrap">ID</th>
                        <th class="min-w-[14rem] px-4 py-3.5">{{ __('Category name & URL') }}</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">{{ __('Book count') }}</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">{{ __('Status') }}</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">{{ __('Created At') }}</th>
                        <th class="px-4 py-3.5 text-center whitespace-nowrap">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($categories as $category)
                        <tr class="transition hover:bg-paper/60">
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs font-medium text-ink-muted tabular-nums">
                                #{{ $category->id }}
                            </td>

                            @php
                                $fullAdminBooksUrl = route('admin.books.index', ['category' => $category->slug]);
                                $publicCatalogUrl = route('books.index', ['category' => $category->slug], false);
                                $fullPublicCatalogUrl = route('books.index', ['category' => $category->slug]);
                            @endphp
                            <td class="px-4 py-3.5">
                                <div>
                                    <a
                                        href="{{ $fullAdminBooksUrl }}"
                                        title="{{ __('View books in this category') }}"
                                        class="font-semibold text-ink transition hover:text-brand hover:underline underline-offset-2"
                                    >
                                        {{ $category->name }}
                                    </a>
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-2 font-mono text-xs text-ink-muted">
                                    <span>{{ $publicCatalogUrl }}</span>
                                    @if ($category->is_active)
                                    <button
                                        type="button"
                                        x-data="{
                                            copied: false,
                                            copy(text) {
                                                if (navigator.clipboard?.writeText) {
                                                    navigator.clipboard.writeText(text).then(() => this.markCopied()).catch(() => this.fallbackCopy(text));
                                                } else {
                                                    this.fallbackCopy(text);
                                                }
                                            },
                                            fallbackCopy(text) {
                                                const el = document.createElement('textarea');
                                                el.value = text;
                                                el.setAttribute('readonly', '');
                                                el.style.position = 'absolute';
                                                el.style.left = '-9999px';
                                                document.body.appendChild(el);
                                                el.select();
                                                document.execCommand('copy');
                                                document.body.removeChild(el);
                                                this.markCopied();
                                            },
                                            markCopied() {
                                                this.copied = true;
                                                setTimeout(() => { this.copied = false; }, 1500);
                                            }
                                        }"
                                        @click="copy(@js($fullPublicCatalogUrl))"
                                        title="{{ __('Copy category link') }}"
                                        aria-label="{{ __('Copy category link') }}"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-md border border-line bg-paper px-1.5 py-0.5 font-sans text-[0.6875rem] font-medium transition hover:border-brand hover:text-brand"
                                        :class="copied ? 'border-success/40 text-success' : 'text-ink-muted'"
                                    >
                                        <svg x-show="!copied" xmlns="http://www.w3.org/2000/svg" class="size-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                                        </svg>
                                        <svg x-show="copied" x-cloak xmlns="http://www.w3.org/2000/svg" class="size-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                        <span x-text="copied ? @js(__('Copied')) : @js(__('Copy'))">{{ __('Copy') }}</span>
                                    </button>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if ($category->books_count > 0)
                                    <a
                                        href="{{ $fullAdminBooksUrl }}"
                                        title="{{ __('View books in this category') }}"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-paper px-2.5 py-1 text-xs font-medium text-ink ring-1 ring-line tabular-nums transition hover:text-brand hover:ring-brand"
                                    >
                                        {{ trans_choice(':count book|:count books', $category->books_count, ['count' => $category->books_count]) }}
                                    </a>
                                @else
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs text-ink-muted tabular-nums">
                                        {{ trans_choice(':count book|:count books', 0, ['count' => 0]) }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="toggleStatus({{ $category->id }})"
                                    title="{{ $category->is_active ? __('Click to hide this category') : __('Click to show this category') }}"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium ring-1 ring-line transition hover:bg-paper {{ $category->is_active ? 'bg-paper text-success' : 'bg-paper text-warning' }}"
                                >
                                    <span class="size-1.5 rounded-full {{ $category->is_active ? 'bg-success' : 'bg-warning' }}"></span>
                                    <span>{{ $category->is_active ? __('Visible') : __('Hidden') }}</span>
                                </button>
                            </td>

                            <td class="px-4 py-3.5 text-center whitespace-nowrap text-xs text-ink-muted tabular-nums">
                                {{ $category->created_at ? $category->created_at->format('d/m/Y H:i') : '—' }}
                            </td>

                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $category->id }})"
                                        title="{{ __('Edit category') }}"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line bg-paper px-2.5 py-1.5 text-xs font-medium text-ink transition hover:border-navy hover:text-navy"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                        <span>{{ __('Edit') }}</span>
                                    </button>

                                    @if ($category->books_count > 0)
                                        <button
                                            type="button"
                                            wire:click="confirmDelete({{ $category->id }})"
                                            title="{{ __('Category has :count books and can only be hidden.', ['count' => $category->books_count]) }}"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line bg-paper px-2.5 py-1.5 text-xs font-medium text-warning transition hover:border-warning"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                            </svg>
                                            <span>{{ __('Delete') }}</span>
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="confirmDelete({{ $category->id }})"
                                            title="{{ __('Delete empty category') }}"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line bg-paper px-2.5 py-1.5 text-xs font-medium text-danger transition hover:border-danger"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                            <span>{{ __('Delete') }}</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-ink-muted">
                                <p class="font-medium text-ink">{{ __('No categories found.') }}</p>
                                <p class="mt-1 text-xs text-ink-muted">
                                    {{ $search !== '' ? __('Try another keyword or clear filters.') : __('Get started by clicking "Add new category".') }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="border-t border-line px-4 py-3">
                {{ $categories->links() }}
            </div>
        @endif
    </div>

    <!-- Modal 1: Thêm mới danh mục -->
    @if ($showCreateModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showCreateModal', false)"
            @click.self="$wire.set('showCreateModal', false)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-category-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-night/50 p-4"
        >
            <form wire:submit="createCategory" class="w-full max-w-md space-y-5 rounded-xl border border-line bg-paper p-6 shadow-xl">
                <div>
                    <h2 id="create-category-title" class="text-lg font-bold text-ink">
                        {{ __('Add new product category') }}
                    </h2>
                    <p class="mt-1 text-sm text-ink-muted">
                        {{ __('Category name and URL slug for this book group.') }}
                    </p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="create-category-name" class="block text-sm font-medium text-ink">
                            {{ __('Category name *') }}
                        </label>
                        <input
                            id="create-category-name"
                            type="text"
                            wire:model.live.debounce.300ms="name"
                            placeholder="{{ __('e.g., Programming, Vietnamese Literature...') }}"
                            required
                            autofocus
                            class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-brand focus:outline-none"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="create-category-slug" class="block text-sm font-medium text-ink">
                            {{ __('Slug *') }}
                        </label>
                        <input
                            id="create-category-slug"
                            type="text"
                            wire:model="slug"
                            placeholder="{{ __('e.g., programming-books') }}"
                            required
                            class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2 font-mono text-sm text-ink placeholder:text-ink-muted focus:border-brand focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ __('Auto-generated from the category name, used in /books?category={slug}') }}
                        </p>
                        @error('slug')
                            <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-surface p-3">
                        <input
                            type="checkbox"
                            wire:model="is_active"
                            class="mt-0.5 size-4 rounded border-line text-brand focus:ring-brand"
                        >
                        <span class="text-sm">
                            <span class="block font-medium text-ink">{{ __('Show on storefront immediately') }}</span>
                            <span class="block text-xs text-ink-muted">{{ __('If unchecked, this category and its books will be hidden from customers.') }}</span>
                        </span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                    <button
                        type="button"
                        wire:click="$set('showCreateModal', false)"
                        class="cursor-pointer rounded-[0.625rem] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="createCategory"
                        class="cursor-pointer rounded-[0.625rem] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ __('Create category') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Modal 2: Chỉnh sửa danh mục -->
    @if ($showEditModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showEditModal', false)"
            @click.self="$wire.set('showEditModal', false)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edit-category-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-night/50 p-4"
        >
            <form wire:submit="updateCategory" class="w-full max-w-md space-y-5 rounded-xl border border-line bg-paper p-6 shadow-xl">
                <div>
                    <h2 id="edit-category-title" class="text-lg font-bold text-ink">
                        {{ __('Update product category') }}
                    </h2>
                    <p class="mt-1 text-sm text-ink-muted">
                        {{ __('Edit the category name, URL slug, or storefront visibility.') }}
                    </p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="edit-category-name" class="block text-sm font-medium text-ink">
                            {{ __('Category name *') }}
                        </label>
                        <input
                            id="edit-category-name"
                            type="text"
                            wire:model.live.debounce.300ms="name"
                            required
                            autofocus
                            class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2 text-sm text-ink focus:border-brand focus:outline-none"
                        >
                        @error('name')
                            <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-category-slug" class="block text-sm font-medium text-ink">
                            {{ __('Slug *') }}
                        </label>
                        <input
                            id="edit-category-slug"
                            type="text"
                            wire:model="slug"
                            required
                            class="mt-1.5 w-full rounded-lg border border-line bg-surface px-3.5 py-2 font-mono text-sm text-ink focus:border-brand focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ __('Unique path in the address bar') }}
                        </p>
                        @error('slug')
                            <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-surface p-3">
                        <input
                            type="checkbox"
                            wire:model="is_active"
                            class="mt-0.5 size-4 rounded border-line text-brand focus:ring-brand"
                        >
                        <span class="text-sm">
                            <span class="block font-medium text-ink">{{ __('Visible to customers') }}</span>
                            <span class="block text-xs text-ink-muted">{{ __('If disabled, books in this category will be temporarily hidden from the store.') }}</span>
                        </span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                    <button
                        type="button"
                        wire:click="$set('showEditModal', false)"
                        class="cursor-pointer rounded-[0.625rem] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="updateCategory"
                        class="cursor-pointer rounded-[0.625rem] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ __('Save changes') }}
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Modal 3: Cảnh báo không thể xóa danh mục đang có sách -->
    @if ($showBlockedModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showBlockedModal', false)"
            @click.self="$wire.set('showBlockedModal', false)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="blocked-category-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-night/50 p-4"
        >
            <div class="w-full max-w-md space-y-5 rounded-xl border border-line bg-paper p-6 shadow-xl">
                <div class="flex items-start gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-danger/25 bg-brand-soft text-danger">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div>
                        <h2 id="blocked-category-title" class="text-lg font-bold text-ink">
                            {{ __('Cannot delete this category') }}
                        </h2>
                        <p class="mt-1 text-sm text-ink-muted">
                            {{ __('This category still contains books.') }}
                        </p>
                    </div>
                </div>

                <div class="rounded-xl border border-danger/25 bg-brand-soft/50 px-4 py-3 text-sm leading-relaxed text-ink">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-medium text-ink">"{{ $blockedCategoryName }}"</span>
                        <span class="rounded-full border border-danger/30 bg-paper px-2.5 py-0.5 text-xs font-semibold text-danger">
                            {{ trans_choice(':count book|:count books', $blockedCategoryBooksCount, ['count' => $blockedCategoryBooksCount]) }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-xs text-ink-muted">
                        {{ __('Remove or move all books from this category before deleting it permanently.') }}
                    </p>
                </div>

                <div class="flex items-start gap-3 rounded-xl border border-line bg-surface px-4 py-3 text-sm leading-relaxed text-ink-muted">
                    <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 size-4 shrink-0 text-navy" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                    <p>
                        <span class="font-medium text-ink">{{ __('Suggested action:') }}</span>
                        {{ __('Hide this category instead. Its books will no longer appear to customers while keeping all data intact.') }}
                    </p>
                </div>

                <div class="flex flex-col-reverse justify-end gap-2.5 border-t border-line pt-4 sm:flex-row">
                    <button
                        type="button"
                        wire:click="$set('showBlockedModal', false)"
                        class="cursor-pointer rounded-[0.625rem] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                    >
                        {{ __('Close') }}
                    </button>
                    <button
                        type="button"
                        wire:click="hideBlockedCategory"
                        wire:loading.attr="disabled"
                        wire:target="hideBlockedCategory"
                        class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-[0.625rem] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                        <span>{{ __('Hide category') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal 4: Xác nhận xóa danh mục an toàn (khi không có sách) -->
    @if ($showDeleteModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showDeleteModal', false)"
            @click.self="$wire.set('showDeleteModal', false)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-category-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-night/50 p-4"
        >
            <div class="w-full max-w-md space-y-5 rounded-xl border border-line bg-paper p-6 shadow-xl">
                <div class="flex items-start gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-danger/25 bg-brand-soft text-danger">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                    </div>
                    <div>
                        <h2 id="delete-category-title" class="text-lg font-bold text-ink">
                            {{ __('Confirm category deletion') }}
                        </h2>
                        <p class="mt-1 text-sm text-ink-muted">
                            {{ __('This action will permanently delete the category from the database.') }}
                        </p>
                    </div>
                </div>

                <p class="text-sm leading-relaxed text-ink-muted">
                    {!! __('Are you sure you want to delete ":name"? This category has no linked books.', ['name' => '<strong class="text-ink">'.e($deletingCategoryName).'</strong>']) !!}
                </p>

                <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                    <button
                        type="button"
                        wire:click="$set('showDeleteModal', false)"
                        class="cursor-pointer rounded-[0.625rem] border border-line bg-surface px-4 py-2 text-sm font-medium text-ink transition hover:bg-paper"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        wire:click="deleteCategory"
                        wire:loading.attr="disabled"
                        wire:target="deleteCategory"
                        class="cursor-pointer rounded-[0.625rem] bg-brand px-4 py-2 text-sm font-medium text-on-brand transition hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ __('Confirm delete') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
