@php
    // Menu sidebar. Mỗi mục: route = tên route đích, label = nhãn (dịch bằng __()),
    // icon = tên icon Heroicons (Flux có sẵn), active = mẫu tên route để tô "đang ở trang này".
    // Mục nào CHƯA có route (trang chưa làm) sẽ tự ẩn nhờ Route::has() bên dưới.
    $adminNav = [
        ['route' => 'admin.dashboard',        'label' => 'Overview',      'icon' => 'squares-2x2',             'active' => 'admin.dashboard'],
        ['route' => 'admin.orders.index',     'label' => 'Orders',        'icon' => 'clipboard-document-list', 'active' => 'admin.orders.*'],
        ['route' => 'admin.revenue.index',    'label' => 'Revenue',       'icon' => 'banknotes',               'active' => 'admin.revenue.*'],
        ['route' => 'admin.books.index',      'label' => 'Books',         'icon' => 'book-open',               'active' => 'admin.books.*'],
        ['route' => 'admin.categories.index', 'label' => 'Categories',    'icon' => 'tag',                     'active' => 'admin.categories.*'],
        ['route' => 'admin.inventory.index',  'label' => 'Inventory',     'icon' => 'archive-box',             'active' => 'admin.inventory.*'],
        ['route' => 'admin.customers.index',  'label' => 'Customers',     'icon' => 'users',                   'active' => 'admin.customers.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    @stack('head')
</head>
{{-- x-data: biến Alpine navOpen = sidebar đang mở trên điện thoại hay không --}}
<body class="min-h-screen bg-paper text-ink antialiased" x-data="{ navOpen: false }">
    {{-- Lớp nền tối phía sau sidebar (chỉ điện thoại), bấm vào để đóng --}}
    <div x-show="navOpen" x-cloak x-transition.opacity @click="navOpen = false"
         class="fixed inset-0 z-30 bg-night/60 lg:hidden"></div>

    <div class="lg:flex">
        {{-- SIDEBAR: điện thoại thì trượt ra/vào, màn hình lớn (lg) thì luôn hiện và dính bên trái --}}
        <aside :class="navOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col bg-night text-on-night transition-transform duration-200
                      lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex items-center justify-between px-5 py-5">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 whitespace-nowrap">
                    <img src="{{ asset('images/readme-mark-on-dark.svg') }}" alt="" class="size-8">
                    <span class="text-lg font-bold tracking-tight">README<span class="font-mono font-medium text-brand-soft">.md</span></span>
                </a>
                <button type="button" @click="navOpen = false" class="rounded-md p-1 text-on-night/70 hover:text-on-night lg:hidden"
                        aria-label="{{ __('Close menu') }}">
                    <flux:icon.x-mark class="size-5" />
                </button>
            </div>

            <p class="px-5 text-xs font-semibold uppercase tracking-wider text-on-night/50">{{ __('Administration') }}</p>

            <nav aria-label="{{ __('Admin navigation') }}" class="mt-2 flex-1 space-y-1 overflow-y-auto px-3">
                @foreach ($adminNav as $item)
                    @continue(! Route::has($item['route'])) {{-- trang chưa có route → bỏ qua mục này --}}
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route']) }}"
                       @if ($isActive) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition
                              {{ $isActive ? 'bg-on-night/10 font-semibold text-on-night' : 'text-on-night/70 hover:bg-on-night/5 hover:text-on-night' }}">
                        <flux:icon :icon="$item['icon']" class="size-5 shrink-0" />
                        <span>{{ __($item['label']) }}</span>
                    </a>
                @endforeach
            </nav>

            {{-- Khối tài khoản: bấm vào để mở trang Tài khoản (sửa tên, đổi mật khẩu) --}}
            @php $isAccountActive = request()->routeIs('admin.account'); @endphp
            <a href="{{ route('admin.account') }}"
               @if ($isAccountActive) aria-current="page" @endif
               title="{{ __('My account') }}"
               class="flex items-center gap-3 border-t border-on-night/10 px-5 py-4 text-sm transition
                      {{ $isAccountActive ? 'bg-on-night/10' : 'hover:bg-on-night/5' }}">
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium">{{ auth()->user()->name }}</span>
                    <span class="block truncate text-xs text-on-night/60">{{ auth()->user()->email }}</span>
                </span>
                <flux:icon.cog-6-tooth class="size-5 shrink-0 text-on-night/60" />
            </a>
        </aside>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            {{-- THANH TRÊN: nút mở menu (điện thoại), đổi ngôn ngữ, đăng xuất --}}
            <header class="flex items-center gap-3 border-b border-line px-4 py-3 lg:px-8">
                <button type="button" @click="navOpen = true" class="rounded-md p-1 text-ink-muted hover:text-ink lg:hidden"
                        aria-label="{{ __('Open menu') }}">
                    <flux:icon.bars-3 class="size-6" />
                </button>

                <div class="ml-auto flex items-center gap-3 text-sm">
                    <x-locale-switcher />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf {{-- token chống CSRF, bắt buộc với form POST --}}
                        <button type="submit"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-1.5 font-medium text-ink transition hover:border-brand hover:text-brand">
                            <flux:icon.arrow-right-start-on-rectangle class="size-4" />
                            {{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 lg:px-8">
                {{-- Livewire full-page truyền nội dung qua $slot; trang Blade @extends dùng @yield('content') --}}
                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </main>
        </div>
    </div>

    @fluxScripts {{-- script cho component <flux:...> (trang Danh mục đang dùng) --}}
</body>
</html>
