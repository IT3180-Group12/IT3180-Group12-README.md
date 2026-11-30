{{-- Language switcher. Current language in bold; the other is a link to /language/{code}. --}}
<nav aria-label="{{ __('Language') }}" {{ $attributes->merge(['class' => 'flex items-center gap-1.5 text-sm']) }}>
    @foreach (['vi' => 'VI', 'en' => 'EN'] as $code => $label)
        @if (app()->getLocale() === $code)
            <span class="font-semibold" aria-current="true">{{ $label }}</span>
        @else
            <a href="{{ route('locale.switch', $code) }}" lang="{{ $code }}"
               class="opacity-70 hover:underline hover:opacity-100">{{ $label }}</a>
        @endif

        @if (! $loop->last)
            <span class="opacity-40" aria-hidden="true">/</span>
        @endif
    @endforeach
</nav>