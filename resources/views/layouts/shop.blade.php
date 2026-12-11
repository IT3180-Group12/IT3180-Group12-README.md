<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="overflow-y: scroll;">
<head>
    @include('partials.head')
    @stack('head')
</head>
<body class="min-h-screen flex-col overflow-x-clip bg-paper text-ink antialiased">
    <header class="border-b border-line">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 gap-y-3 px-4 py-4">
            {{-- Logo: mark + "README" + ".md" (mono, brand color) --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2 whitespace-nowrap"
               aria-label="{{ config('app.name') }} — {{ __('home') }}">
                <img src="{{ asset('images/readme-mark.svg') }}" alt="" class="size-8">
                <span class="text-lg font-bold tracking-tight">README<span class="font-mono font-medium text-brand">.md</span></span>
            </a>

            <a href="{{ route('books.index') }}" class="text-sm font-medium hover:underline">
                {{ __('All books') }}
            </a>

            <form action="{{ route('books.index') }}" method="GET"
                  class="order-last w-full md:order-none md:w-auto md:flex-1">
                <label for="header-q" class="sr-only">{{ __('Search books') }}</label>
                <input id="header-q" type="search" name="q" value="{{ request('q') }}"
                       placeholder="{{ __('Search by title, author or ISBN') }}"
                       class="w-full rounded-full border border-line bg-surface px-4 py-2.5 text-sm text-ink
                              placeholder:text-ink-muted focus:border-navy focus:outline-none">
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                <livewire:cart.mini-cart />

                <nav aria-label="{{ __('Account') }}" class="flex flex-wrap items-center gap-3 whitespace-nowrap sm:gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="hover:underline">{{ __('Account') }}</a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="hover:underline">{{ __('Log in') }}</a>
                        @endif

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="hover:underline">{{ __('Sign up') }}</a>
                        @endif
                    @endauth
                </nav>

                {{-- Language switcher: VI / EN --}}
                <x-locale-switcher />
            </div>
        </div>
    </header>

    @hasSection('full_bleed')
        <main class="full flex-1">
            @yield('content')
        </main>
    @else
        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
            @yield('content')
        </main>
    @endif

    <footer class="mt-12 bg-night text-on-night">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 text-sm sm:grid-cols-2 lg:grid-cols-4">

            {{-- Column 1: about --}}
            <div>
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold">
                    <img src="{{ asset('images/readme-mark-on-dark.svg') }}" alt="" class="size-8">
                    {{-- Fixed light burgundy: the footer is always dark, the light-theme brand color is unreadable here --}}
                    <span>README<span class="font-mono font-medium text-[#d67786]">.md</span></span>
                </a>
                <p class="mt-3 text-on-night/75">
                    {{ __('Online bookstore with nationwide delivery.') }}
                </p>
            </div>

            {{-- Column 2: shop (links to existing pages only) --}}
            <nav aria-label="{{ __('Shop') }}">
                <h2 class="font-semibold">{{ __('Shop') }}</h2>
                <ul class="mt-3 space-y-2 text-on-night/75">
                    <li><a href="{{ route('books.index') }}" class="hover:underline">{{ __('All books') }}</a></li>
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="hover:underline">{{ __('My account') }}</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:underline">{{ __('Log in') }}</a></li>
                        <li><a href="{{ route('register') }}" class="hover:underline">{{ __('Sign up') }}</a></li>
                    @endauth
                </ul>
            </nav>


            {{-- Column 3: contact (REPLACE with the team's real details) --}}
            <div>
                <h2 class="font-semibold">{{ __('Contact') }}</h2>
                <ul class="mt-3 space-y-2 text-on-night/75">
                    <li>Email: <a href="mailto:lienhe@example.com" class="hover:underline">readme12@gmail.com</a></li>
                    <li>Hotline: +84 913 039 956</li>
                </ul>
            </div>
        </div>

        {{-- Copyright line --}}
        <div class="border-t border-white/10 py-4 text-center text-xs text-on-night/60">
            © {{ date('Y') }} {{ config('app.name') }} — {{ __('Group 12') }}
        </div>
    </footer>
</body>
</html>