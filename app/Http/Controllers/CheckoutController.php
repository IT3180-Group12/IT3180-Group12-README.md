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

        $fullCart = $cartService->getCart($user);

        if ($fullCart['items'] === []) {
            return redirect()
                ->route('cart.index')
                ->with('checkout_notice', __('Your cart is empty. Please add books before checkout.'));
        }

        $cart = $cartService->getSelectedCart($user);

        if ($cart['items'] === []) {
            return redirect()
                ->route('cart.index')
                ->with('checkout_notice', __('Please select at least one item to proceed to checkout.'));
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
                : __('Please resolve unavailable or out-of-stock items before checkout.');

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
            'title' => __('Checkout'),
            'cart' => $cart,
            'shippingFee' => $shippingFee,
            'total' => $total,
            'selectedAddressId' => $selectedAddressId,
            'hasAddresses' => $addresses->isNotEmpty(),
            'checkoutToken' => $checkoutToken,
            'selectedCoverIds' => array_map(
                fn (array $item): int => $item['book_cover_id'],
                $cart['items'],
            ),
        ]);
    }

    /**
     * Task 2.2.1 - DH-02: khách bấm "Đặt hàng".
     */
    public function store(PlaceOrderRequest $request, OrderService $orderService, CartService $cartService): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{address_id: int|string, payment_method: string, note?: string|null, checkout_token: string, selected_cover_ids?: list<int|string>} $data */
        $data = $request->validated();

        $selectedCoverIds = null;

        if (array_key_exists('selected_cover_ids', $data)) {
            $selectedCoverIds = array_values(array_unique(array_map('intval', $data['selected_cover_ids'])));
        } elseif ($cartService->getUnselectedCoverIds() !== []) {
            $selectedCoverIds = $cartService->getSelectedCoverIds($user);
        }

        try {
            $order = $orderService->placeOrder(
                $user,
                (int) $data['address_id'],
                $data['payment_method'],
                $data['note'] ?? null,
                $data['checkout_token'],
                $selectedCoverIds,
            );
        } catch (OrderPlacementException $exception) {
            return back()
                ->withInput()
                ->withErrors(['order' => [$exception->getMessage(), ...$exception->problems]]);
        }

        $cartService->pruneSelection($user);

        return redirect()->route('orders.success', $order);
    }

    /**
     * Trang "Đặt hàng thành công" (M10 - DH-02, tích hợp COD / mã QR tĩnh 2.2.2).
     */
    public function success(Request $request, Order $order, PaymentService $paymentService): View
    {
        abort_unless((int) $order->user_id === (int) $request->user()?->id, 404);

        return view('orders.success', [
            'title' => __('Order placed successfully'),
            'order' => $order->load('items'),
            'payment' => $paymentService->getOrderPaymentSummary($order),
        ]);
    }
}
