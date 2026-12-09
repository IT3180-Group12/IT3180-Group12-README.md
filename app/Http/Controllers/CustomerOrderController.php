<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class CustomerOrderController extends Controller
{
    /**
     * Task 2.3.1 - DH-05: trang "Đơn hàng của tôi" của khách đang đăng nhập.
     */
    public function index(): View
    {
        return view('orders.index');
    }

    /**
     * Task 2.3.1: chi tiết và theo dõi một đơn hàng của chính khách đang đăng nhập.
     */
    public function show(Order $order): View
    {
        abort_unless((int) $order->user_id === (int) Auth::id(), 404);

        $order->load('items');

        return view('orders.show', ['order' => $order]);
    }
}
