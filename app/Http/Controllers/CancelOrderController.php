<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderCancellationException;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CancelOrderController extends Controller
{
    /**
     * Task 2.3.2 - DH-04: khách bấm "Hủy đơn" trong chi tiết đơn.
     */
    public function __invoke(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Đơn của người khác: trả 404 như thể đơn không tồn tại
        abort_unless((int) $order->user_id === (int) $user->id, 404);

        try {
            $orderService->cancelByCustomer($user, $order);
        } catch (OrderCancellationException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', __('Order :code has been cancelled. Stock has been restored.', ['code' => $order->code]));
    }
}
