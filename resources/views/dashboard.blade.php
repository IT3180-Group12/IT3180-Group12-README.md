@extends('layouts.shop')

@section('content')
    <div
        class="mx-auto max-w-6xl"
        x-data="{
            page: 'ho-so',
            status: @js(session('status')),
            validPages: ['ho-so', 'so-dia-chi', 'bao-mat', 'giao-dien', 'don-mua'],
            normalize(val) {
                return this.validPages.includes(val) ? val : 'ho-so';
            },
            init() {
                const hash = location.hash.slice(1);
                const flashed = @js(session('dashboard_tab'));
                const refPath = document.referrer ? new URL(document.referrer).pathname : '';
                const isSamePage = refPath === location.pathname;
                const saved = isSamePage ? sessionStorage.getItem('dashboard_page') : null;

                this.page = this.normalize(flashed || hash || saved || 'ho-so');
                sessionStorage.setItem('dashboard_page', this.page);

                if (flashed || (!hash && saved)) {
                    history.replaceState(null, '', '#' + this.page);
                }

                if (this.status) {
                    setTimeout(() => this.status = null, 4000);
                }
            },
            syncPage() {
                this.page = this.normalize(location.hash.slice(1));
                sessionStorage.setItem('dashboard_page', this.page);
                this.status = null;
            }
        }"
        @hashchange.window="syncPage()"
    >
        <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-12">

            {{-- Cột trái Sidebar --}}
            <aside class="border-r border-line/80 pr-4 md:col-span-3">
                <div class="space-y-6">
                    <div>
                        <h2 class="mb-3 text-base font-bold text-ink">{{ __('My account') }}</h2>
                        <nav class="space-y-2 text-sm">
                            @foreach ([
                                'ho-so' => __('Profile'),
                                'so-dia-chi' => __('Address book'),
                                'bao-mat' => __('Security'),
                                'giao-dien' => __('Appearance'),
                            ] as $key =>$label)
                                <a
                                    href="#{{ $key }}"
                                    class="block py-1.5"
                                    :class="page === '{{ $key }}' ? 'font-bold text-brand' : 'text-ink-muted hover:text-ink'"
                                >{{ $label }}</a>
                            @endforeach
                        </nav>
                    </div>

                    <div class="border-t border-line pt-4">
                        <a
                            href="#don-mua"
                            class="block py-1.5 text-sm"
                            :class="page === 'don-mua' ? 'font-bold text-brand' : 'text-ink-muted hover:text-ink'"
                        >{{ __('My orders') }}</a>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="pt-8">
                        @csrf
                        <button
                            type="submit"
                            class="flex w-full cursor-pointer items-center justify-center gap-2 border border-line py-2 text-sm text-ink-muted hover:border-brand hover:text-brand"
                        >
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4H5v16h4m7-4 4-4-4-4m4 4H9" />
                            </svg>
                            {{ __('Log out') }}
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Cột phải Content --}}
            <main class="md:col-span-9">
                <div
                    x-cloak
                    x-show="status"
                    class="mb-4 flex items-center justify-between border border-brand/30 bg-white px-4 py-3 text-[0.8125rem] text-brand dark:bg-surface"
                >
                    <span x-text="status"></span>
                    <button type="button" @click="status = null" aria-label="{{ __('Close notification') }}" class="cursor-pointer pl-4 text-base leading-none hover:opacity-75">&times;</button>
                </div>

                <div x-show="page === 'don-mua'">
                    @include('partials.customer-orders', ['orders' => $orders])
                </div>
                <div x-cloak x-show="page !== 'don-mua'">
                    @include('partials.customer-settings', ['profile' => $profile, 'addresses' =>$addresses])
                </div>
            </main>

        </div>
    </div>
@endsection