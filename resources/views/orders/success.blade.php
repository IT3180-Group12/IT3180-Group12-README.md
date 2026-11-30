@extends('layouts.shop')

@section('content')
    {{-- Bản tạm cho 2.2.1. Giao diện đầy đủ: 2.2.3. Mã QR chuyển khoản: 2.2.2 --}}
    <div class="mx-auto max-w-2xl px-4 py-10">
        <h1 class="text-2xl font-semibold">Đặt hàng thành công</h1>

        <p class="mt-4">Mã đơn hàng: <strong>{{ $order->code }}</strong></p>
        <p>Tổng thanh toán: <strong>{{ number_format($order->total, 0, ',', '.') }} đ</strong></p>
        <p>
            Phương thức thanh toán:
            {{ $order->payment_method === \App\Models\Order::PAYMENT_BANK_QR ? 'Chuyển khoản QR' : 'Thanh toán khi nhận hàng (COD)' }}
        </p>

        <ul class="mt-4 list-disc pl-6">
            @foreach ($order->items as $item)
                <li>{{ $item->book_title }} ({{ $item->cover_type }}) × {{ $item->quantity }}</li>
            @endforeach
        </ul>
    </div>
@endsection
