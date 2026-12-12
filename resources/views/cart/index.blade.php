@extends('layouts.shop')

@section('content')
    @if (session('checkout_notice'))
        <div class="mx-auto max-w-6xl px-4 pt-6" role="status">
            <div class="flex items-start gap-3 rounded-[0.625rem] border border-line bg-surface p-4 text-sm text-ink">
                <svg class="mt-0.5 size-5 shrink-0 text-navy" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                </svg>
                <span>{{ session('checkout_notice') }}</span>
            </div>
        </div>
    @endif

    @if (session('checkout_error'))
        <div class="mx-auto max-w-6xl px-4 pt-6" role="alert">
            <div class="flex items-start gap-3 rounded-[0.625rem] border border-danger/40 bg-surface p-4 text-sm text-danger">
                <svg class="mt-0.5 size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ session('checkout_error') }}</span>
            </div>
        </div>
    @endif

    <livewire:cart.cart-page />
@endsection
