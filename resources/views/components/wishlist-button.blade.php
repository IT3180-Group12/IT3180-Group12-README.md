@props([
    'book',
    'variant' => 'icon',
    'initialWishlisted' => null,
])

@php
    $isAuthenticated = auth()->check();
    $resolvedWishlisted = $isAuthenticated
        ? (bool) ($initialWishlisted ?? ($book->is_wishlisted ?? false))
        : false;
@endphp

@if (! $isAuthenticated)
    @if ($variant === 'button')
        <a href="{{ route('wishlist.login-redirect', $book) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:border-brand hover:text-brand">
            <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
            </svg>
            <span>{{ __('Add to wishlist') }}</span>
        </a>
    @else
        <a href="{{ route('wishlist.login-redirect', $book) }}"
           title="{{ __('Add to wishlist') }}"
           aria-label="{{ __('Add to wishlist') }}"
           class="inline-flex size-8 items-center justify-center rounded-full border border-line bg-paper text-ink-muted shadow-sm transition hover:border-brand hover:text-brand">
            <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
            </svg>
        </a>
    @endif
@else
    <div
        data-wishlisted="{{ $resolvedWishlisted ? '1' : '0' }}"
        data-url="{{ route('wishlist.toggle', $book) }}"
        x-data="{
            wishlisted: false,
            submitting: false,
            init() {
                this.wishlisted = this.$el.dataset.wishlisted === '1';
            },
            async toggleWishlist() {
                if (this.submitting) {
                    return;
                }

                this.submitting = true;

                try {
                    const metaToken = document.querySelector('meta[name=csrf-token]')?.getAttribute('content');
                    const inputToken = this.$refs.form?.querySelector('input[name=_token]')?.value;
                    const token = metaToken || inputToken || '';

                    const response = await fetch(this.$el.dataset.url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });

                    if (! response.ok) {
                        this.$refs.form.submit();
                        return;
                    }

                    const data = await response.json();
                    this.wishlisted = Boolean(data.wishlisted);
                    this.$el.dataset.wishlisted = this.wishlisted ? '1' : '0';
                    window.dispatchEvent(new CustomEvent('wishlist-updated', {
                        detail: {
                            bookId: @js($book->id),
                            wishlisted: this.wishlisted,
                            count: data.wishlist_count ?? null,
                            message: data.message ?? '',
                        },
                    }));
                } catch (_) {
                    this.$refs.form.submit();
                } finally {
                    this.submitting = false;
                }
            }
        }"
        class="inline-flex"
    >
        <form x-ref="form"
              action="{{ route('wishlist.toggle', $book) }}"
              method="POST"
              @submit.prevent="toggleWishlist()">
            @csrf

            @if ($variant === 'button')
                <button
                    type="submit"
                    :aria-pressed="wishlisted ? 'true' : 'false'"
                    class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:border-brand hover:text-brand"
                >
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="size-4 shrink-0 transition"
                         :class="wishlisted ? 'text-brand' : 'text-ink-muted'"
                         :fill="wishlisted ? 'currentColor' : 'none'"
                         fill="{{ $resolvedWishlisted ? 'currentColor' : 'none' }}"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.8"
                         aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                    <span x-text="wishlisted ? '{{ __('In wishlist') }}' : '{{ __('Add to wishlist') }}'">
                        {{ $resolvedWishlisted ? __('In wishlist') : __('Add to wishlist') }}
                    </span>
                </button>
            @else
                <button
                    type="submit"
                    :aria-pressed="wishlisted ? 'true' : 'false'"
                    :title="wishlisted ? '{{ __('Remove from wishlist') }}' : '{{ __('Add to wishlist') }}'"
                    :aria-label="wishlisted ? '{{ __('Remove from wishlist') }}' : '{{ __('Add to wishlist') }}'"
                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-full border border-line bg-paper shadow-sm transition hover:border-brand"
                >
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="size-4 shrink-0 transition"
                         :class="wishlisted ? 'text-brand' : 'text-ink-muted'"
                         :fill="wishlisted ? 'currentColor' : 'none'"
                         fill="{{ $resolvedWishlisted ? 'currentColor' : 'none' }}"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.8"
                         aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                </button>
            @endif
        </form>
    </div>
@endif