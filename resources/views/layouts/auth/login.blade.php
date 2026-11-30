@props([
    'title' => null,
    // Heading of the intro column (English key, translated with __() below)
    'heading' => 'Log in to keep shopping',
    // Lines of the README.md card (max 12), English keys translated with __() below.
    // Supported prefixes: "# ", "## ", "> ", "- [x] ", "- [ ] ", "<!--"
    'readme' => [
        '# Welcome back',
        '',
        '> Every book is a README for something you want to understand.',
        '',
        '## Log in to',
        '- [x] pick up your cart where you left off',
        '- [x] track your orders',
        '- [ ] find your next book',
        '',
        '<!-- 100 titles · nationwide delivery -->',
    ],
])

@php
    // The blinking cursor sits at the end of the last unchecked task ("- [ ] ...")
    $cursorIndex = collect($readme)
        ->filter(fn ($line) => str_starts_with($line, '- [ ] '))
        ->keys()
        ->last();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>

    <body class="min-h-screen bg-paper text-ink antialiased">
        {{--
            Large screens: 2 columns x 3 rows. Row 2 holds the content of both columns and both blocks
            are pushed to its bottom (self-end), so the README card and the form card share one bottom line.
            Rows 1 and 3 split the leftover space equally, keeping the group vertically centred.
        --}}
        <main class="grid min-h-svh lg:grid-cols-[11fr_9fr] lg:grid-rows-[1fr_auto_1fr]">
            {{-- Column backgrounds (large screens only), spanning all 3 rows --}}
            <div class="hidden bg-paper lg:col-start-1 lg:row-span-3 lg:row-start-1 lg:block" aria-hidden="true"></div>
            <div class="hidden bg-night lg:col-start-2 lg:row-span-3 lg:row-start-1 lg:block" aria-hidden="true"></div>

            {{-- Top bar: way back to the shop + language switcher (top of the page on mobile, top of the navy column on large screens) --}}
            <div class="flex items-center justify-between gap-4 px-6 pt-6 text-sm text-ink-muted sm:px-12
                        lg:col-start-2 lg:row-start-1 lg:self-start lg:px-12 lg:pt-8 lg:pb-8 lg:text-on-night/75">
                <a href="{{ route('home') }}" class="hover:underline lg:hover:text-on-night" wire:navigate>
                    &larr; {{ __('Back to shop') }}
                </a>

                <x-locale-switcher />
            </div>

            {{-- Intro column --}}
            <section class="bg-paper px-6 py-8 sm:px-12 lg:col-start-1 lg:row-start-2 lg:self-stretch lg:bg-transparent lg:px-16 lg:py-0">
                <div class="mx-auto flex max-w-xl flex-col lg:h-full">
                    {{-- Logo + shop name, same as the shop header --}}
                    <a
                        href="{{ route('home') }}"
                        class="mb-6 inline-flex w-fit items-center gap-2.5"
                        aria-label="{{ config('app.name') }} — {{ __('home') }}"
                        wire:navigate
                    >
                        <x-app-logo-icon class="size-10" />
                        <span class="text-xl font-bold tracking-tight text-ink">README<span class="font-mono font-medium text-brand">.md</span></span>
                    </a>

                    <h1 class="max-w-sm text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                        {{ $heading }}
                    </h1>

                    {{-- "README.md" card: a note written in markdown, styled like a code editor (large screens only) --}}
                    <div class="dark mt-6 hidden flex-1 flex-col overflow-hidden rounded-2xl border border-line bg-paper lg:flex"
                         aria-hidden="true">
                        {{-- Title bar: 3 dots + file name --}}
                        <div class="flex items-center gap-2 border-b border-line bg-night px-4 py-2">
                            <span class="size-2.5 rounded-full bg-brand"></span>
                            <span class="size-2.5 rounded-full bg-warning"></span>
                            <span class="size-2.5 rounded-full bg-success"></span>
                            <span class="ml-2 font-mono text-xs text-ink-muted">README<span class="text-brand">.md</span></span>
                        </div>

                        {{-- Body: line-number column + text column. Ligatures off so "<!--" isn't turned into an arrow --}}
                        <div class="grid flex-1 grid-cols-[auto_1fr] content-between gap-x-4 px-4 py-4 font-mono text-sm leading-6 text-ink [font-variant-ligatures:none]">
                            @foreach (range(1, 12) as $number)
                                @php
                                    // Translate the line; empty lines stay empty
                                    $line = filled($readme[$number - 1] ?? '') ? __($readme[$number - 1]) : '';
                                @endphp

                                {{-- Line number; line 12 in burgundy (the group number, same as the logo) --}}
                                <span class="text-right {{ $number === 12 ? 'text-brand' : 'text-line' }}">{{ $number }}</span>

                                {{-- Line text, coloured by its markdown prefix --}}
                                <span>
                                    @if (str_starts_with($line, '## '))
                                        <span class="text-brand">##</span> {{ Str::after($line, '## ') }}
                                    @elseif (str_starts_with($line, '# '))
                                        <span class="text-brand">#</span> <span class="font-medium">{{ Str::after($line, '# ') }}</span>
                                    @elseif (str_starts_with($line, '> '))
                                        <span class="text-ink-muted"><span class="text-navy">&gt;</span> {{ Str::after($line, '> ') }}</span>
                                    @elseif (str_starts_with($line, '- [x] ') || str_starts_with($line, '- [ ] '))
                                        <span class="text-navy">{{ Str::substr($line, 0, 5) }}</span> {{ Str::substr($line, 6) }}@if ($number - 1 === $cursorIndex)<span
                                            class="ml-0.5 inline-block h-4 w-2 translate-y-0.5 bg-brand animate-blink motion-reduce:animate-none"></span>@endif
                                    @elseif (str_starts_with($line, '<!--'))
                                        <span class="text-ink-muted">{{ $line }}</span>
                                    @else
                                        {{ $line }}
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- Form on the night-navy column --}}
            <section class="flex justify-center bg-night px-6 py-12 sm:px-10 lg:col-start-2 lg:row-start-2 lg:self-end lg:bg-transparent lg:px-12 lg:py-0">
                <div class="w-full max-w-md rounded-3xl border border-line bg-paper p-7 text-ink shadow-xl sm:p-10">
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