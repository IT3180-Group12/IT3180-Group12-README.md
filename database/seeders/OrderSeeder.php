<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $customerId = User::query()->where('email', 'vana@gmail.com')->value('id');
        $adminId = User::query()->where('email', 'admin@bookstore.vn')->value('id');

        if (! $customerId || ! $adminId) {
            return;
        }

        // Tạo Giỏ hàng & Sản phẩm trong giỏ cho khách hàng mẫu
        $cart = Cart::firstOrCreate(['user_id' => $customerId]);

        CartItem::firstOrCreate(
            [
                'cart_id' => $cart->id,
                'book_id' => 2,
            ],
            [
                'quantity' => 1,
            ]
        );

        // Tạo Đơn hàng mẫu
        // Khách hàng mẫu mua:
        // - 2 cuốn Book #1 (Clean Code): 350.000 x 2 = 700.000đ
        // - 1 cuốn Book #3 (Đắc Nhân Tâm): 88.000 x 1 = 88.000đ
        $subtotal = 788000;
        $shippingFee = 30000;
        $total = $subtotal + $shippingFee; // 818.000đ

        $order = Order::firstOrCreate(
            ['id' => 1],
            [
                'user_id' => $customerId,
                'recipient_name' => 'Nguyễn Văn A',
                'phone' => '0912345678',
                'shipping_address' => 'Số 1 Đại Cồ Việt, Phường Bách Khoa, Hà Nội',
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'payment_method' => 'cod',
                'payment_status' => 'paid',
                'status' => 'completed',
                'note' => 'Giao hàng trong giờ hành chính',
            ]
        );

        // Chi tiết đơn hàng (order_items)
        OrderItem::firstOrCreate(
            [
                'order_id' => $order->id,
                'book_id' => 1,
            ],
            [
                'book_title' => 'Clean Code: A Handbook of Agile Software Craftsmanship',
                'unit_price' => 350000,
                'quantity' => 2,
            ]
        );

        OrderItem::firstOrCreate(
            [
                'order_id' => $order->id,
                'book_id' => 3,
            ],
            [
                'book_title' => 'Đắc Nhân Tâm',
                'unit_price' => 88000,
                'quantity' => 1,
            ]
        );

        // Lịch sử kho (stock_movements)
        // Ràng buộc nghiệp vụ: books.stock == SUM(quantity_change)
        $movements = [
            // Đợt 1: Nhập kho ban đầu (Admin thao tác)
            [
                'book_id' => 1,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 50,
                'note' => 'Nhập kho lô sách đầu tiên',
                'created_at' => $now->copy()->subDays(5),
            ],
            [
                'book_id' => 2,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 30,
                'note' => 'Nhập sách CNTT mới',
                'created_at' => $now->copy()->subDays(5),
            ],
            [
                'book_id' => 3,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 100,
                'note' => 'Nhập sách kỹ năng sống',
                'created_at' => $now->copy()->subDays(5),
            ],
            [
                'book_id' => 4,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 15,
                'note' => 'Nhập tiểu thuyết',
                'created_at' => $now->copy()->subDays(5),
            ],

            // Đợt 2: Xuất kho khi đơn hàng hoàn thành
            [
                'book_id' => 1,
                'order_id' => $order->id,
                'user_id' => $customerId,
                'type' => 'sale',
                'quantity_change' => -2, // 50 - 2 = 48 (Khớp books.stock)
                'note' => 'Xuất kho cho đơn hàng #'.$order->id,
                'created_at' => $now,
            ],
            [
                'book_id' => 3,
                'order_id' => $order->id,
                'user_id' => $customerId,
                'type' => 'sale',
                'quantity_change' => -1, // 100 - 1 = 99 (Khớp books.stock)
                'note' => 'Xuất kho cho đơn hàng #'.$order->id,
                'created_at' => $now,
            ],
        ];

        foreach ($movements as $m) {
            StockMovement::firstOrCreate(
                [
                    'book_id' => $m['book_id'],
                    'order_id' => $m['order_id'],
                    'type' => $m['type'],
                    'quantity_change' => $m['quantity_change'],
                    'note' => $m['note'],
                ],
                $m
            );
        }
    }
}
