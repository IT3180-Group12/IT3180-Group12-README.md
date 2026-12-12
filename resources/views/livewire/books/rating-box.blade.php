<div class="space-y-8">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-semibold text-ink">{{ __('Customer ratings') }}</h2>
        <span class="text-sm tabular-nums text-ink-muted">
            {{ trans_choice(':count rating|:count ratings', $summary['count']) }}
        </span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[17.5rem_1fr]">
        {{-- Tóm tắt điểm trung bình và phân bố 5 -> 1 sao --}}
        <div class="rounded-[0.625rem] border border-line bg-surface p-5">
            <div class="flex items-baseline gap-2">
                <span class="text-4xl font-bold tabular-nums text-ink">
                    {{ number_format($summary['average'], 1) }}
                </span>
                <span class="text-sm text-ink-muted">/ 5</span>
            </div>

            <div class="mt-2">
                <x-star-rating
                    :rating="$summary['average']"
                    :count="$summary['count']"
                    size="md"
                    :show-value="false"
                    :show-empty-label="true"
                />
            </div>

            <dl class="mt-5 space-y-2 text-xs">
                @for ($star = 5; $star >= 1; $star--)
                    @php
                        $starCount = $summary['distribution'][$star] ?? 0;
                        $starPercent = $summary['percentages'][$star] ?? 0;
                    @endphp
                    <div class="flex items-center gap-2">
                        <dt class="w-12 shrink-0 tabular-nums text-ink-muted">
                            {{ trans_choice(':count star|:count stars', $star) }}
                        </dt>
                        <dd class="flex flex-1 items-center gap-2">
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-paper">
                                <div class="h-full rounded-full bg-warning transition-all"
                                     style="width: {{ $starPercent }}%"></div>
                            </div>
                            <span class="w-7 text-right tabular-nums text-ink-muted">{{ $starCount }}</span>
                        </dd>
                    </div>
                @endfor
            </dl>
        </div>

        {{-- Khung gửi / sửa đánh giá --}}
        <div class="rounded-[0.625rem] border border-line bg-paper p-5">
            @if (filled($notice))
                @php
                    $noticeClass = match ($noticeType) {
                        'error' => 'border-danger bg-surface text-danger',
                        'success' => 'border-success bg-surface text-success',
                        default => 'border-line bg-surface text-ink-muted',
                    };
                @endphp
                <div role="{{ $noticeType === 'error' ? 'alert' : 'status' }}"
                     class="mb-4 rounded-md border px-3 py-2 text-sm {{ $noticeClass }}">
                    {{ $notice }}
                </div>
            @endif

            @if (! $isAuthenticated)
                <div class="space-y-3">
                    <h3 class="text-base font-semibold text-ink">{{ __('Rate this book') }}</h3>
                    <p class="text-sm text-ink-muted">
                        {{ __('Log in with an account that has purchased and received this book to share your rating.') }}
                    </p>
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}"
                           class="inline-flex min-h-11 items-center rounded-[0.625rem] border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy">
                            {{ __('Log in to rate') }}
                        </a>
                    @endif
                </div>
            @elseif (! $canRate)
                <div class="space-y-2">
                    <h3 class="text-base font-semibold text-ink">{{ __('Rate this book') }}</h3>
                    <p class="text-sm text-ink-muted">
                        {{ __('Only customers who have purchased and received this book can submit a rating.') }}
                    </p>
                </div>
            @else
                <form wire:submit="submitRating" class="space-y-4">
                    <div>
                        <h3 class="text-base font-semibold text-ink">
                            {{ $hasExistingRating ? __('Update your rating') : __('Rate this book') }}
                        </h3>
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ __('Choose from 1 to 5 stars and optionally add a short review.') }}
                        </p>
                    </div>

                    <div
                        x-data="{ hover: 0, selected: $wire.entangle('selectedRating') }"
                        role="radiogroup"
                        aria-label="{{ __('Star rating from 1 to 5') }}"
                        class="flex flex-wrap items-center gap-1.5"
                    >
                        @for ($star = 1; $star <= 5; $star++)
                            @php
                                $starLabel = trans_choice(':count star|:count stars', $star);
                            @endphp
                            <button
                                type="button"
                                wire:key="rate-star-{{ $star }}"
                                wire:click="selectRating({{ $star }})"
                                x-on:mouseenter="hover = {{ $star }}"
                                x-on:mouseleave="hover = 0"
                                role="radio"
                                aria-checked="{{ (int) $selectedRating === $star ? 'true' : 'false' }}"
                                aria-label="{{ $starLabel }}"
                                class="inline-flex size-11 cursor-pointer items-center justify-center rounded-md border border-line bg-paper transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                            >
                                <svg
                                    class="size-6 transition-colors"
                                    :class="(hover > 0 ? hover >= {{ $star }} : (selected ?? 0) >= {{ $star }}) ? 'text-warning' : 'text-line'"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 0 0 .95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 0 0-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.446a1 1 0 0 0-1.176 0l-3.367 2.446c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 0 0-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 0 0 .95-.69l1.286-3.957Z" />
                                </svg>
                            </button>
                        @endfor

                        @if ($selectedRating !== null)
                            <span class="ml-2 text-sm font-medium text-ink">
                                {{ trans_choice(':count star|:count stars', $selectedRating) }}
                            </span>
                        @endif
                    </div>

                    @error('selectedRating')
                        <p role="alert" class="text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror

                    <div x-data="{ len: {{ mb_strlen($comment) }} }">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="rating-comment-{{ $bookId }}" class="text-sm font-medium text-ink">
                                {{ __('Short review (optional)') }}
                            </label>
                            <span class="text-xs tabular-nums text-ink-muted">
                                <span x-text="len"></span>/{{ $maxCommentLength }}
                            </span>
                        </div>

                        <textarea
                            id="rating-comment-{{ $bookId }}"
                            rows="3"
                            maxlength="{{ $maxCommentLength }}"
                            wire:model="comment"
                            x-on:input="len = $el.value.length"
                            placeholder="{{ __('Share what you liked about this book...') }}"
                            class="w-full rounded-md border border-ink-muted bg-paper px-3 py-2 text-sm text-ink placeholder:text-ink-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy"
                        ></textarea>

                        @error('comment')
                            <p role="alert" class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="submitRating, deleteRating"
                            class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-[0.625rem] border border-line bg-paper px-4 py-2 text-sm font-medium text-ink transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="submitRating">
                                {{ $hasExistingRating ? __('Update rating') : __('Submit rating') }}
                            </span>
                            <span wire:loading wire:target="submitRating">{{ __('Saving...') }}</span>
                        </button>

                        @if ($hasExistingRating)
                            <button
                                type="button"
                                wire:click="deleteRating"
                                wire:confirm="{{ __('Remove your rating for this book?') }}"
                                wire:loading.attr="disabled"
                                wire:target="submitRating, deleteRating"
                                class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-[0.625rem] border border-danger bg-paper px-4 py-2 text-sm font-medium text-danger transition hover:bg-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ __('Remove rating') }}
                            </button>
                        @endif
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- Danh sách đánh giá của khách hàng --}}
    @if ($ratings->isEmpty())
        <p class="rounded-[0.625rem] border border-dashed border-line bg-surface px-4 py-8 text-center text-sm text-ink-muted">
            {{ __('This book has no ratings yet. Be the first buyer to share a review.') }}
        </p>
    @else
        <div class="space-y-4">
            @foreach ($ratings as $ratingItem)
                <article wire:key="book-rating-{{ $ratingItem->id }}"
                         class="rounded-[0.625rem] border border-line bg-paper p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-ink">{{ $ratingItem->user->name }}</span>
                            <span class="rounded-full bg-navy-soft px-2.5 py-0.5 text-xs font-medium text-navy">
                                {{ __('Verified purchase') }}
                            </span>
                        </div>

                        <time datetime="{{ $ratingItem->updated_at?->toIso8601String() }}"
                              class="text-xs tabular-nums text-ink-muted">
                            {{ $ratingItem->updated_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}
                        </time>
                    </div>

                    <div class="mt-2">
                        <x-star-rating :rating="$ratingItem->rating" :show-value="false" size="sm" />
                    </div>

                    @if (filled($ratingItem->comment))
                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-ink">
                            {{ $ratingItem->comment }}
                        </p>
                    @endif
                </article>
            @endforeach
        </div>

        @if ($ratings->hasPages())
            <div>
                {{ $ratings->links('pagination::tailwind') }}
            </div>
        @endif
    @endif
</div>
