<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="overflow-y: scroll;">
<head>
    <script>
        (() => {
            const isDark = localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
            document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
        })();
    </script>
    @include('partials.head')
    @stack('head')
</head>
<body class="flex min-h-screen flex-col overflow-x-clip bg-paper text-ink antialiased">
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
                       class="w-full rounded-full border border-zinc-200 bg-white px-4 py-2.5 text-sm text-zinc-800
                              placeholder:text-ink-muted focus:border-navy focus:outline-none
                              dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                @cannot('admin')
                    <livewire:cart.mini-cart />
                @endcannot

                <nav aria-label="{{ __('Account') }}" class="flex flex-wrap items-center gap-2 whitespace-nowrap">
                    @auth
                        @can('admin')
                                {{-- Admin: chỉ có lối vào trang quản trị + đăng xuất --}}
                                <a href="{{ route('admin.dashboard') }}"
                                class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-1.5 text-sm font-medium text-ink transition hover:border-brand hover:text-brand">
                                    {{ __('Admin') }}
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf {{-- token chống CSRF, bắt buộc với form POST --}}
                                    <button type="submit"
                                            class="inline-flex cursor-pointer items-center rounded-full border border-line bg-paper px-3 py-1.5 text-sm font-medium text-ink transition hover:border-brand hover:text-brand">
                                        {{ __('Log out') }}
                                    </button>
                                </form>
                        @else
                            {{-- Khách hàng: Wishlist + Tài khoản --}}
                            <a href="{{ route('wishlist.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-1.5 text-sm font-medium text-ink transition hover:border-brand hover:text-brand">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                </svg>
                                <span>{{ __('Wishlist') }}</span>
                            </a>

                            <a href="{{ route('dashboard') }}"
                            class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-white px-3 py-1.5 text-sm font-medium text-zinc-800 transition hover:border-zinc-400 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:border-zinc-500 dark:hover:bg-zinc-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>{{ __('Account') }}</span>
                            </a>
                        @endcan
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-white px-3 py-1.5 text-sm font-medium text-zinc-800 transition hover:border-zinc-400 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:border-zinc-500 dark:hover:bg-zinc-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>
                                <span>{{ __('Log in') }}</span>
                            </a>
                        @endif

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                               class="inline-flex items-center rounded-full border border-zinc-200 bg-white px-3 py-1.5 text-sm font-medium text-zinc-800 transition hover:border-zinc-400 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:border-zinc-500 dark:hover:bg-zinc-700">
                                {{ __('Sign up') }}
                            </a>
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
                        <li><a href="{{ route('wishlist.index') }}" class="hover:underline">{{ __('Wishlist') }}</a></li>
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