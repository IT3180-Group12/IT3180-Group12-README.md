<!DOCTYPE html>
<html lang="vi">
<head>
    @include('partials.head')
    @stack('head')
</head>
<body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
    <header class="border-b border-zinc-200 dark:border-zinc-800">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 gap-y-3 px-4 py-4">
            <a href="{{ route('home') }}" class="whitespace-nowrap text-lg font-bold">
                Book Store
            </a>

            <a href="{{ route('books.index') }}" class="text-sm font-medium hover:underline">
                Tất cả sách
            </a>

            <form action="{{ route('books.index') }}" method="GET"
                  class="order-last w-full md:order-none md:w-auto md:flex-1">
                <label for="header-q" class="sr-only">Tìm sách</label>
                <input id="header-q" type="search" name="q" value="{{ request('q') }}"
                       placeholder="Tìm theo tên sách, tác giả hoặc ISBN"
                       class="w-full rounded-full border border-zinc-200 bg-zinc-100 px-4 py-2.5 text-sm
                              placeholder:text-zinc-500 focus:border-zinc-500 focus:outline-none
                              dark:border-zinc-700 dark:bg-zinc-800 dark:placeholder:text-zinc-400">
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                <livewire:cart.mini-cart />

                <nav aria-label="Tài khoản" class="flex flex-wrap items-center gap-3 whitespace-nowrap sm:gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="hover:underline">Tài khoản</a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="hover:underline">Đăng nhập</a>
                        @endif

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="hover:underline">Đăng ký</a>
                        @endif
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-zinc-200 px-4 py-6 text-center text-sm text-zinc-500 dark:border-zinc-800">
        Book Store — Nhóm 12, học phần IT3180
    </footer>
</body>
</html>