<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderPlacementException;
use App\Http\Requests\PlaceOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Task 2.2.1 - DH-02: khách bấm "Đặt hàng".
     */
    public function store(PlaceOrderRequest $request, OrderService $orderService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{address_id: int|string, payment_method: string, note?: string|null, checkout_token: string} $data */
        $data = $request->validated();

        try {
            $order = $orderService->placeOrder(
                $user,
                (int) $data['address_id'],
                $data['payment_method'],
                $data['note'] ?? null,
                $data['checkout_token'],
            );
        } catch (OrderPlacementException $exception) {
            return back()
                ->withInput()
                ->withErrors(['order' => [$exception->getMessage(), ...$exception->problems]]);
        }

        return redirect()->route('orders.success', $order);
    }

    /**
     * Trang "Đặt hàng thành công" (bản tạm, 2.2.3 làm giao diện, 2.2.2 thêm QR).
     */
    public function success(Request $request, Order $order): View
    {
        abort_unless((int) $order->user_id === (int) $request->user()?->id, 404);

        return view('orders.success', ['order' => $order->load('items')]);
    }
}
