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
        data-wishlist-wrapper
        data-book-id="{{ $book->id }}"
        data-wishlisted="{{ $resolvedWishlisted ? '1' : '0' }}"
        data-url="{{ route('wishlist.toggle', $book) }}"
        data-label-add="{{ __('Add to wishlist') }}"
        data-label-remove="{{ __('Remove from wishlist') }}"
        data-label-in="{{ __('In wishlist') }}"
        class="inline-flex"
    >
        <form action="{{ route('wishlist.toggle', $book) }}" method="POST" data-wishlist-form>
            @csrf

            @if ($variant === 'button')
                <button
                    type="submit"
                    aria-pressed="{{ $resolvedWishlisted ? 'true' : 'false' }}"
                    class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:border-brand hover:text-brand"
                >
                    <svg xmlns="http://www.w3.org/2000/svg"
                         data-wishlist-icon
                         class="size-4 shrink-0 transition {{ $resolvedWishlisted ? 'text-brand' : 'text-ink-muted' }}"
                         fill="{{ $resolvedWishlisted ? 'currentColor' : 'none' }}"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.8"
                         aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                    </svg>
                    <span data-wishlist-text>
                        {{ $resolvedWishlisted ? __('In wishlist') : __('Add to wishlist') }}
                    </span>
                </button>
            @else
                <button
                    type="submit"
                    aria-pressed="{{ $resolvedWishlisted ? 'true' : 'false' }}"
                    title="{{ $resolvedWishlisted ? __('Remove from wishlist') : __('Add to wishlist') }}"
                    aria-label="{{ $resolvedWishlisted ? __('Remove from wishlist') : __('Add to wishlist') }}"
                    class="inline-flex size-8 cursor-pointer items-center justify-center rounded-full border border-line bg-paper shadow-sm transition hover:border-brand"
                >
                    <svg xmlns="http://www.w3.org/2000/svg"
                         data-wishlist-icon
                         class="size-4 shrink-0 transition {{ $resolvedWishlisted ? 'text-brand' : 'text-ink-muted' }}"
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

    @once
        <script>
            if (!window.__wishlistSubmitBound) {
                window.__wishlistSubmitBound = true;

                document.addEventListener('submit', async function (event) {
                    if (!(event.target instanceof Element)) {
                        return;
                    }

                    const form = event.target.closest('form[data-wishlist-form]');
                    if (!form) {
                        return;
                    }

                    event.preventDefault();

                    const wrapper = form.closest('[data-wishlist-wrapper]');
                    if (!wrapper || wrapper.dataset.submitting === '1') {
                        return;
                    }

                    wrapper.dataset.submitting = '1';

                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                    }

                    const token = form.querySelector('input[name="_token"]')?.value
                        || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                        || '';

                    try {
                        const response = await fetch(wrapper.dataset.url, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                        });

                        if (!response.ok) {
                            if (response.status === 401 || response.status === 419) {
                                form.submit();
                            }

                            return;
                        }

                        const data = await response.json();
                        const wishlisted = Boolean(data.wishlisted);
                        const bookId = wrapper.dataset.bookId;

                        document.querySelectorAll(`[data-wishlist-wrapper][data-book-id="${bookId}"]`).forEach((item) => {
                            item.dataset.wishlisted = wishlisted ? '1' : '0';

                            const btn = item.querySelector('button[type="submit"]');
                            const icon = item.querySelector('[data-wishlist-icon]');
                            const text = item.querySelector('[data-wishlist-text]');

                            if (btn) {
                                btn.setAttribute('aria-pressed', wishlisted ? 'true' : 'false');
                                if (!text) {
                                    const label = wishlisted ? item.dataset.labelRemove : item.dataset.labelAdd;
                                    btn.setAttribute('title', label);
                                    btn.setAttribute('aria-label', label);
                                }
                            }

                            if (icon) {
                                icon.setAttribute('fill', wishlisted ? 'currentColor' : 'none');
                                icon.classList.toggle('text-brand', wishlisted);
                                icon.classList.toggle('text-ink-muted', !wishlisted);
                            }

                            if (text) {
                                text.textContent = wishlisted ? item.dataset.labelIn : item.dataset.labelAdd;
                            }
                        });

                        window.dispatchEvent(new CustomEvent('wishlist-updated', {
                            detail: {
                                bookId: Number(bookId),
                                wishlisted,
                                count: data.wishlist_count ?? null,
                                message: data.message ?? '',
                            },
                        }));
                    } catch (_) {
                        form.submit();
                    } finally {
                        delete wrapper.dataset.submitting;
                        if (submitBtn) {
                            submitBtn.disabled = false;
                        }
                    }
                });
            }
        </script>
    @endonce
@endif