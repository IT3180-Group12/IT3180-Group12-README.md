<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>

    <body class="min-h-screen bg-white antialiased">
        <main class="grid min-h-svh lg:grid-cols-[3fr_2fr]">
            {{-- Phần giới thiệu --}}
            <section class="bg-[#f3f1f1] px-6 py-8 sm:px-12 lg:p-16">
                <div class="mx-auto flex h-full max-w-xl flex-col justify-center">
                    <a
                        href="{{ route('home') }}"
                        class="mb-6 inline-flex size-10 items-center justify-center rounded bg-black text-white"
                        aria-label="Về trang chủ {{ config('app.name') }}"
                        wire:navigate
                    >
                        <x-app-logo-icon class="size-7 fill-current" />
                    </a>

                    <h1 class="max-w-sm text-3xl font-bold tracking-tight text-zinc-950 sm:text-4xl">
                        Đăng nhập để tiếp tục mua sắm
                    </h1>

                    <p class="mt-3 max-w-sm text-sm leading-6 text-zinc-600">
                        Tiếp tục giỏ hàng, theo dõi đơn hàng và khám phá
                        những cuốn sách mới.
                    </p>

                    {{-- Khung chờ ảnh minh họa --}}
                    <div
                        class="mt-8 hidden grid-cols-2 gap-4 lg:grid"
                        aria-hidden="true"
                    >
                        <div class="aspect-square rounded-2xl bg-[#e0e5e6]"></div>
                        <div class="aspect-square rounded-2xl bg-[#e8e2dc]"></div>
                        <div class="aspect-square rounded-2xl bg-[#e2dfdb]"></div>
                        <div class="aspect-square rounded-2xl bg-[#dce2df]"></div>
                    </div>
                </div>
            </section>

            {{-- Form đăng nhập --}}
            <section class="flex items-center justify-center bg-[#dedede] px-6 py-12 sm:px-10 lg:px-8">
                <div class="w-full max-w-md rounded-3xl bg-white p-7 text-zinc-950 sm:p-10">
                    {{ $slot }}
                </div>
            </section>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>