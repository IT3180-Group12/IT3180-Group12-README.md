<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class CustomerOrderController extends Controller
{
    /**
     * Task 2.3.1 - DH-05: trang "Đơn hàng của tôi" của khách đang đăng nhập.
     */
    public function index(): View
    {
        return view('orders.index');
    }
}
