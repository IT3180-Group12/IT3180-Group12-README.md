<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderPlacementException;
use App\Http\Requests\PlaceOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Task 2.2.3 - DH-01: hiển thị trang Thanh toán (M09).
     */
    public function index(Request $request, CartService $cartService): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $cart = $cartService->getCart($user);

        if ($cart['items'] === []) {
            return redirect()
                ->route('cart.index')
                ->with('checkout_notice', 'Giỏ hàng của bạn đang trống. Vui lòng thêm sách trước khi thanh toán.');
        }

        if (! $cart['can_checkout']) {
            $issues = [];
            foreach ($cart['items'] as $item) {
                if (is_string($item['issue_message']) && $item['issue_message'] !== '') {
                    $issues[] = $item['issue_message'];
                }
            }

            $message = $issues !== []
                ? implode(' ', array_unique($issues))
                : 'Vui lòng xử lý các sản phẩm không khả dụng hoặc vượt tồn kho trước khi thanh toán.';

            return redirect()
                ->route('cart.index')
                ->with('checkout_error', $message);
        }

        $shippingFee = (int) config('bookstore.shipping_fee', 30000);
        $total = $cart['subtotal'] + $shippingFee;

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $oldAddressId = is_numeric(old('address_id')) ? (int) old('address_id') : null;
        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        $selectedAddressId = ($oldAddressId !== null && $addresses->contains('id', $oldAddressId))
            ? $oldAddressId
            : $defaultAddress?->id;

        $oldToken = old('checkout_token');
        $checkoutToken = is_string($oldToken) && $oldToken !== ''
            ? $oldToken
            : (string) Str::uuid();

        return view('checkout.index', [
            'title' => 'Thanh toán',
            'cart' => $cart,
            'shippingFee' => $shippingFee,
            'total' => $total,
            'selectedAddressId' => $selectedAddressId,
            'hasAddresses' => $addresses->isNotEmpty(),
            'checkoutToken' => $checkoutToken,
        ]);
    }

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
     * Trang "Đặt hàng thành công" (M10 - DH-02, tích hợp COD / mã QR tĩnh 2.2.2).
     */
    public function success(Request $request, Order $order, PaymentService $paymentService): View
    {
        abort_unless((int) $order->user_id === (int) $request->user()?->id, 404);

        return view('orders.success', [
            'title' => 'Đặt hàng thành công',
            'order' => $order->load('items'),
            'payment' => $paymentService->getOrderPaymentSummary($order),
        ]);
    }
}
