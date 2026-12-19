@props([
    'code',
    'title',
    'heading',
    'description',
    'showReload' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <script>
        (() => {
            try {
                const isDark = localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
            } catch (_) {}
        })();
    </script>
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col bg-paper text-ink antialiased">
    <header class="border-b border-line">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2 whitespace-nowrap">
                <img src="{{ asset('images/readme-mark.svg') }}" alt="" class="size-7">
                <span class="text-base font-bold tracking-tight">README<span class="font-mono font-medium text-brand">.md</span></span>
            </a>

            <div class="flex items-center gap-5 text-xs font-medium uppercase tracking-widest text-ink-muted">
                <span class="hidden rounded-full border border-line bg-brand-soft px-3 py-1 font-mono text-brand sm:inline">
                    {{ __('HTTP :code', ['code' => $code]) }}
                </span>
                <a href="{{ url('/books') }}" class="text-navy hover:underline">
                    {{ __('All books') }}
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-xl flex-1 flex-col items-center justify-center px-6 py-20 text-center">
        <p class="font-mono text-6xl font-bold tracking-tight text-brand sm:text-7xl">
            {{ $code }}
        </p>

        <h1 class="mt-5 text-xl font-semibold tracking-tight text-ink sm:text-2xl">
            {{ $heading }}
        </h1>

        <p class="mt-2.5 max-w-md text-sm leading-relaxed text-ink-muted">
            {{ $description }}
        </p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            @if ($showReload)
                <button
                    type="button"
                    onclick="window.location.reload()"
                    class="inline-flex cursor-pointer items-center bg-brand px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-on-brand transition hover:bg-brand-hover"
                >
                    {{ __('Reload page') }}
                </button>

                <a
                    href="{{ url('/') }}"
                    class="inline-flex items-center border border-line bg-surface px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-ink transition hover:border-brand hover:text-brand"
                >
                    {{ __('Back to shop') }}
                </a>
            @else
                <a
                    href="{{ url('/') }}"
                    class="inline-flex items-center bg-brand px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-on-brand transition hover:bg-brand-hover"
                >
                    {{ __('Back to shop') }}
                </a>
            @endif

            <button
                type="button"
                onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ url('/') }}'; }"
                class="inline-flex cursor-pointer items-center border border-line bg-paper px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-ink-muted transition hover:border-brand hover:text-ink"
            >
                {{ __('Go back') }}
            </button>
        </div>
    </main>

    <footer class="border-t border-line py-4 text-center font-mono text-xs tracking-widest text-ink-muted">
        README.md — {{ __('HTTP :code', ['code' => $code]) }}
    </footer>
</body>
</html>