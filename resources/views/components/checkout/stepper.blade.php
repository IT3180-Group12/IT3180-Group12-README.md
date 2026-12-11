@props([
    'activeStep' => 2,
])

<nav aria-label="{{ __('Checkout progress') }}" class="mb-6">
    <ol class="flex items-center justify-center gap-2 text-xs font-medium sm:gap-4 sm:text-sm">
        {{-- Bước 1: Giỏ hàng --}}
        <li class="flex items-center gap-1.5 sm:gap-2 {{ $activeStep > 1 ? 'text-success' : ($activeStep === 1 ? 'font-semibold text-ink' : 'text-ink-muted') }}">
            @if ($activeStep === 2)
                <a
                    href="{{ route('cart.index') }}"
                    class="inline-flex items-center gap-1.5 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy sm:gap-2"
                >
                    <span class="flex size-6 items-center justify-center rounded-full border border-success/40 bg-surface text-xs text-success sm:size-7">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                    <span>{{ __('Cart') }}</span>
                </a>
            @else
                <span class="flex size-6 items-center justify-center rounded-full border text-xs sm:size-7 {{ $activeStep > 1 ? 'border-success/40 bg-surface text-success' : 'border-line bg-surface text-ink-muted' }}">
                    @if ($activeStep > 1)
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    @else
                        1
                    @endif
                </span>
                <span>{{ __('Cart') }}</span>
            @endif
        </li>

        <li class="h-px w-5 bg-line sm:w-10" aria-hidden="true"></li>

        {{-- Bước 2: Thanh toán --}}
        <li class="flex items-center gap-1.5 sm:gap-2 {{ $activeStep === 2 ? 'font-semibold text-ink' : ($activeStep > 2 ? 'text-success' : 'text-ink-muted') }}">
            <span class="flex size-6 items-center justify-center rounded-full border text-xs sm:size-7 {{ $activeStep === 2 ? 'border-navy bg-navy-soft font-semibold text-navy' : ($activeStep > 2 ? 'border-success/40 bg-surface text-success' : 'border-line bg-surface text-ink-muted') }}">
                @if ($activeStep > 2)
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                @else
                    2
                @endif
            </span>
            <span>{{ __('Checkout') }}</span>
        </li>

        <li class="h-px w-5 bg-line sm:w-10" aria-hidden="true"></li>

        {{-- Bước 3: Hoàn tất --}}
        <li class="flex items-center gap-1.5 sm:gap-2 {{ $activeStep === 3 ? 'font-semibold text-success' : 'text-ink-muted' }}">
            <span class="flex size-6 items-center justify-center rounded-full border text-xs sm:size-7 {{ $activeStep === 3 ? 'border-success/50 bg-surface text-success' : 'border-line bg-surface text-ink-muted' }}">
                @if ($activeStep === 3)
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                @else
                    3
                @endif
            </span>
            <span>{{ __('Complete') }}</span>
        </li>
    </ol>
</nav>
