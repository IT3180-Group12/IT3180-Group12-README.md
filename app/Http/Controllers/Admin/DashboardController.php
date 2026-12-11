<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** @var array<string, list<string>> */
    private const ALLOWED_TRANSITIONS = [
        Order::STATUS_PENDING => [
            Order::STATUS_CONFIRMED,
            Order::STATUS_SHIPPING,
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
        ],
        Order::STATUS_CONFIRMED => [
            Order::STATUS_SHIPPING,
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
        ],
        Order::STATUS_SHIPPING => [
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
        ],
        Order::STATUS_COMPLETED => [],
        Order::STATUS_CANCELLED => [],
    ];

    public function index(): View
    {
        $orders = Order::query()
            ->with(['items.book', 'user'])
            ->latest()
            ->get();

        // BR-12: Doanh thu chỉ tính đơn hoàn thành (completed) và không bao gồm phí vận chuyển
        $completedOrders = $orders->where('status', Order::STATUS_COMPLETED);
        $totalRevenue = $completedOrders->sum(function (Order $order): int {
            $subtotal = $order->subtotal ?? ((int) $order->total - (int) ($order->shipping_fee ?? 0));

            return max(0, (int) $subtotal);
        });

        $totalOrdersCount = $orders->count();
        $pendingCount = $orders->where('status', Order::STATUS_PENDING)->count();
        $shippingCount = $orders->whereIn('status', [
            Order::STATUS_CONFIRMED,
            Order::STATUS_SHIPPING,
        ])->count();

        $serializedOrders = $orders->map(function (Order $order): array {
            $subtotal = $order->subtotal ?? ((int) $order->total - (int) ($order->shipping_fee ?? 0));
            $user = $order->user;

            return [
                'id' => $order->id,
                'code' => $order->code,
                'customer_name' => $order->recipient_name ?? $user->name ?? __('Guest'),
                'customer_phone' => $order->phone ?? $user->phone ?? '',
                'status' => $order->status,
                'payment_method' => $order->payment_method ?? Order::PAYMENT_COD,
                'payment_status' => $order->payment_status ?? Order::PAYMENT_STATUS_UNPAID,
                'subtotal' => max(0, (int) $subtotal),
                'shipping_fee' => (int) ($order->shipping_fee ?? 0),
                'total' => (int) ($order->total ?? 0),
                'created_at' => $order->created_at?->format('d/m/Y H:i') ?? '',
                'items_count' => (int) $order->items->sum('quantity'),
                'update_url' => route('admin.orders.update-status', $order),
            ];
        })->values();

        return view('admin.dashboard', [
            'totalRevenue' => (int) $totalRevenue,
            'totalOrdersCount' => $totalOrdersCount,
            'pendingCount' => $pendingCount,
            'shippingCount' => $shippingCount,
            'serializedOrders' => $serializedOrders,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    Order::STATUS_PENDING,
                    Order::STATUS_CONFIRMED,
                    Order::STATUS_SHIPPING,
                    Order::STATUS_COMPLETED,
                    Order::STATUS_CANCELLED,
                ]),
            ],
        ]);

        $targetStatus = $validated['status'];

        DB::transaction(function () use ($order, $targetStatus): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($order->id);

            $currentStatus = $lockedOrder->status;

            if ($currentStatus === $targetStatus) {
                return;
            }

            $allowedNext = self::ALLOWED_TRANSITIONS[$currentStatus];
            if (! in_array($targetStatus, $allowedNext, true)) {
                abort(422, __('Invalid order status transition.'));
            }

            if ($targetStatus === Order::STATUS_CANCELLED) {
                foreach ($lockedOrder->items as $item) {
                    if ($item->book_id) {
                        DB::table('books')
                            ->where('id', $item->book_id)
                            ->increment('stock', (int) $item->quantity);
                    }
                }

                if ($lockedOrder->payment_status === Order::PAYMENT_STATUS_PAID) {
                    $lockedOrder->payment_status = Order::PAYMENT_STATUS_REFUNDED;
                }
            } elseif ($targetStatus === Order::STATUS_COMPLETED && $lockedOrder->payment_status === Order::PAYMENT_STATUS_UNPAID) {
                $lockedOrder->payment_status = Order::PAYMENT_STATUS_PAID;
            }

            $lockedOrder->status = $targetStatus;
            $lockedOrder->save();
        });

        return back()->with('status', __('Order status updated.'));
    }
}
