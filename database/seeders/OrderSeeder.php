<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Khởi tạo dữ liệu mẫu cho giỏ hàng, đơn hàng và lịch sử biến động kho.
     * Áp dụng tính idempotent để có thể chạy lại nhiều lần mà không làm sai lệch tồn kho.
     */
    public function run(): void
    {
        $now = now();

        // Xác thực tài khoản khách hàng và quản trị viên từ CSDL
        $customerId = User::query()->where('email', 'vana@gmail.com')->value('id');
        $adminId = User::query()->where('email', 'admin@bookstore.vn')->value('id');

        if (! $customerId || ! $adminId) {
            return;
        }

        // Xác thực các đầu sách mẫu bắt buộc phải tồn tại để đảm bảo toàn vẹn khóa ngoại
        $books = Book::query()->whereIn('id', [1, 2, 3, 4])->get()->keyBy('id');
        if ($books->count() < 4) {
            return;
        }

        $book1 = $books->get(1);
        $book2 = $books->get(2);
        $book3 = $books->get(3);
        $book4 = $books->get(4);

        // Khởi tạo giỏ hàng và sản phẩm trong giỏ cho khách hàng
        $cart = Cart::firstOrCreate(['user_id' => $customerId]);

        CartItem::firstOrCreate(
            [
                'cart_id' => $cart->id,
                'book_id' => $book2->id,
            ],
            [
                'quantity' => 1,
            ]
        );

        // Khởi tạo đơn hàng mẫu kèm tính toán doanh số động dựa trên đơn giá sách thực tế
        $unitPrice1 = $book1->price;
        $unitPrice3 = $book3->price;
        $subtotal = ($unitPrice1 * 2) + ($unitPrice3 * 1);
        $shippingFee = 30000;
        $total = $subtotal + $shippingFee;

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

        // Snapshot thông tin sản phẩm và đơn giá tại thời điểm phát sinh đơn hàng
        OrderItem::firstOrCreate(
            [
                'order_id' => $order->id,
                'book_id' => $book1->id,
            ],
            [
                'book_title' => $book1->title,
                'unit_price' => $unitPrice1,
                'quantity' => 2,
            ]
        );

        OrderItem::firstOrCreate(
            [
                'order_id' => $order->id,
                'book_id' => $book3->id,
            ],
            [
                'book_title' => $book3->title,
                'unit_price' => $unitPrice3,
                'quantity' => 1,
            ]
        );

        // Lịch sử biến động kho thỏa mãn quy tắc: books.stock == SUM(quantity_change)
        $movements = [
            // Giai đoạn 1: Nhập kho ban đầu do quản trị viên thực hiện
            [
                'book_id' => $book1->id,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 50,
                'note' => 'Nhập kho lô sách đầu tiên',
                'created_at' => $now->copy()->subDays(5),
            ],
            [
                'book_id' => $book2->id,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 30,
                'note' => 'Nhập sách CNTT mới',
                'created_at' => $now->copy()->subDays(5),
            ],
            [
                'book_id' => $book3->id,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 100,
                'note' => 'Nhập sách kỹ năng sống',
                'created_at' => $now->copy()->subDays(5),
            ],
            [
                'book_id' => $book4->id,
                'order_id' => null,
                'user_id' => $adminId,
                'type' => 'import',
                'quantity_change' => 15,
                'note' => 'Nhập tiểu thuyết',
                'created_at' => $now->copy()->subDays(5),
            ],

            // Giai đoạn 2: Xuất kho phục vụ đơn hàng đã hoàn tất
            [
                'book_id' => $book1->id,
                'order_id' => $order->id,
                'user_id' => $customerId,
                'type' => 'sale',
                'quantity_change' => -2,
                'note' => 'Xuất kho cho đơn hàng #'.$order->id,
                'created_at' => $now,
            ],
            [
                'book_id' => $book3->id,
                'order_id' => $order->id,
                'user_id' => $customerId,
                'type' => 'sale',
                'quantity_change' => -1,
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
