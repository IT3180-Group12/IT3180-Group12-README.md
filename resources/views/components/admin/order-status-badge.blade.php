{{-- Nhãn trạng thái đơn có màu. Dùng: <x-admin.order-status-badge :order="$order" /> --}}
@props(['order'])
@use('App\Models\Order')

@php
    $badgeClass = match ($order->status) {
        Order::STATUS_PENDING => 'bg-paper text-warning',
        Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING => 'bg-navy-soft text-navy',
        Order::STATUS_COMPLETED => 'bg-paper text-success',
        Order::STATUS_CANCELLED => 'bg-paper text-danger',
        default => 'bg-paper text-ink-muted',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap rounded-full border border-line px-2.5 py-0.5 text-xs font-medium', $badgeClass]) }}>
    {{ $order->statusLabel() }}
</span>