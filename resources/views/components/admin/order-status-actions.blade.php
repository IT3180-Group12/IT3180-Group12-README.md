{{--
    Các nút chuyển trạng thái đơn được phép (theo OrderStatusService::ALLOWED_TRANSITIONS).
    Component Livewire chứa nút phải có action updateStatus(int $orderId, string $status).
    Dùng: <x-admin.order-status-actions :order="$order" :next="$nextStatuses" />
--}}
@props(['order', 'next' => []])
@use('App\Models\Order')

@php
    $labels = [
        Order::STATUS_CONFIRMED => __('Confirm order'),
        Order::STATUS_SHIPPING => __('Start shipping'),
        Order::STATUS_COMPLETED => __('Mark as completed'),
        Order::STATUS_CANCELLED => __('Cancel order'),
    ];
@endphp

@if ($next === [])
    <span class="text-xs text-ink-muted">—</span>
@else
    <div {{ $attributes->class('flex flex-wrap gap-2') }}>
        @foreach ($next as $status)
            <button
                type="button"
                wire:click="updateStatus({{ $order->id }}, '{{ $status }}')"
                @if ($status === Order::STATUS_CANCELLED)
                    wire:confirm="{{ __('Cancel order :code? Stock will be returned.', ['code' => $order->code]) }}"
                @endif
                wire:loading.attr="disabled"
                @class([
                    'cursor-pointer whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-medium transition disabled:cursor-not-allowed disabled:opacity-50',
                    'border border-line bg-paper text-danger hover:border-danger' => $status === Order::STATUS_CANCELLED,
                    'bg-brand text-on-brand hover:bg-brand-hover' => $status !== Order::STATUS_CANCELLED,
                ])
            >
                {{ $labels[$status] ?? $status }}
            </button>
        @endforeach
    </div>
@endif