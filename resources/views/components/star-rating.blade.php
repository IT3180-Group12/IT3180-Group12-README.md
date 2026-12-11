@props([
    'rating' => 0.0,
    'count' => null,
    'size' => 'sm',
    'showValue' => true,
    'showEmptyLabel' => false,
])

@php
    $clamped = max(0.0, min(5.0, (float) $rating));
    $displayValue = round($clamped * 2) / 2;
    $formattedRating = number_format($clamped, 1);

    $sizeClass = match ($size) {
        'lg' => 'size-5',
        'md' => 'size-4.5',
        default => 'size-4',
    };

    $textClass = match ($size) {
        'lg' => 'text-base',
        'md' => 'text-sm',
        default => 'text-xs',
    };

    $hasCount = $count !== null;
    $numericCount = $hasCount ? (int) $count : 0;

    $ariaLabel = ($hasCount && $numericCount === 0)
        ? __('No ratings yet')
        : __('Rated :rating out of 5 stars', ['rating' => $formattedRating]);
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5']) }}
     aria-label="{{ $ariaLabel }}">
    <span class="inline-flex items-center gap-0.5" aria-hidden="true">
        @for ($star = 1; $star <= 5; $star++)
            @if ($displayValue >= $star)
                <svg class="{{ $sizeClass }} text-warning" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 0 0 .95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 0 0-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.446a1 1 0 0 0-1.176 0l-3.367 2.446c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 0 0-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 0 0 .95-.69l1.286-3.957Z" />
                </svg>
            @elseif ($displayValue >= $star - 0.5)
                @php
                    $clipId = 'half-star-'.\Illuminate\Support\Str::random(8);
                @endphp
                <svg class="{{ $sizeClass }}" viewBox="0 0 20 20">
                    <defs>
                        <clipPath id="{{ $clipId }}">
                            <rect x="0" y="0" width="10" height="20" />
                        </clipPath>
                    </defs>
                    <path class="text-line" fill="currentColor" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 0 0 .95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 0 0-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.446a1 1 0 0 0-1.176 0l-3.367 2.446c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 0 0-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 0 0 .95-.69l1.286-3.957Z" />
                    <path class="text-warning" fill="currentColor" clip-path="url(#{{ $clipId }})" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 0 0 .95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 0 0-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.446a1 1 0 0 0-1.176 0l-3.367 2.446c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 0 0-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 0 0 .95-.69l1.286-3.957Z" />
                </svg>
            @else
                <svg class="{{ $sizeClass }} text-line" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 0 0 .95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.446a1 1 0 0 0-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.367-2.446a1 1 0 0 0-1.176 0l-3.367 2.446c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 0 0-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 0 0 .95-.69l1.286-3.957Z" />
                </svg>
            @endif
        @endfor
    </span>

    @if ($hasCount && $numericCount === 0 && $showEmptyLabel)
        <span class="{{ $textClass }} text-ink-muted">{{ __('No ratings yet') }}</span>
    @else
        @if ($showValue)
            <span class="{{ $textClass }} font-medium tabular-nums text-ink">{{ $formattedRating }}</span>
        @endif

        @if ($hasCount)
            <span class="{{ $textClass }} tabular-nums text-ink-muted">({{ $numericCount }})</span>
        @endif
    @endif
</div>
