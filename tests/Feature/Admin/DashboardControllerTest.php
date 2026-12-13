<?php

use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeAdminUser(): User
{
    return User::factory()->admin()->create();
}

function makeBookWithCover(int $stock = 10, int $price = 100000): BookCover
{
    $category = Category::query()->firstOrCreate(
        ['slug' => 'test-category'],
        ['name' => 'Test Category']
    );

    $book = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Test Book '.uniqid(),
        'slug' => 'test-book-'.uniqid(),
        'price' => $price,
        'stock' => $stock,
    ]);

    return BookCover::query()->firstOrCreate(
        ['book_id' => $book->id, 'cover_type' => 'paperback'],
        ['stock' => $stock, 'price' => $price]
    );
}

test('admin dashboard calculates completed revenue excluding shipping fee (BR-12)', function (): void {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    Order::query()->create([
        'code' => 'BS2612120001',
        'user_id' => $customer->id,
        'recipient_name' => 'Nguyen Van A',
        'phone' => '0900000001',
        'shipping_address' => 'Ha Noi',
        'subtotal' => 200000,
        'shipping_fee' => 30000,
        'total' => 230000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'status' => Order::STATUS_COMPLETED,
    ]);

    Order::query()->create([
        'code' => 'BS2612120002',
        'user_id' => $customer->id,
        'recipient_name' => 'Tran Thi B',
        'phone' => '0900000002',
        'shipping_address' => 'Ha Noi',
        'subtotal' => 500000,
        'shipping_fee' => 25000,
        'total' => 525000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('totalRevenue', 200000);
});

test('admin cancelling pending order restores book_covers stock and records stock movement', function (): void {
    $admin = makeAdminUser();
    $customer = User::factory()->create();
    $cover = makeBookWithCover(stock: 8, price: 120000);

    $order = Order::query()->create([
        'code' => 'BS2612120003',
        'user_id' => $customer->id,
        'recipient_name' => 'Le Van C',
        'phone' => '0900000003',
        'shipping_address' => 'Ha Noi',
        'subtotal' => 360000,
        'shipping_fee' => 20000,
        'total' => 380000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        'status' => Order::STATUS_PENDING,
    ]);

    OrderItem::query()->create([
        'order_id' => $order->id,
        'book_id' => $cover->book_id,
        'book_cover_id' => $cover->id,
        'book_title' => $cover->book->title,
        'cover_type' => $cover->cover_type,
        'unit_price' => 120000,
        'quantity' => 3,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.orders.update-status', $order), [
            'status' => Order::STATUS_CANCELLED,
        ])
        ->assertRedirect()
        ->assertSessionHas('status', __('Order status updated.'));

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($cover->fresh()->stock)->toBe(11);

    $this->assertDatabaseHas(StockMovement::class, [
        'book_cover_id' => $cover->id,
        'order_id' => $order->id,
        'type' => 'cancel_return',
        'quantity_change' => 3,
    ]);
});

test('admin rejects invalid status transition from completed order', function (): void {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    $order = Order::query()->create([
        'code' => 'BS2612120004',
        'user_id' => $customer->id,
        'recipient_name' => 'Pham Thi D',
        'phone' => '0900000004',
        'shipping_address' => 'Ha Noi',
        'subtotal' => 150000,
        'shipping_fee' => 15000,
        'total' => 165000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'status' => Order::STATUS_COMPLETED,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.dashboard'))
        ->patch(route('admin.orders.update-status', $order), [
            'status' => Order::STATUS_PENDING,
        ])
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe(Order::STATUS_COMPLETED);
});

test('admin dashboard formats revenue with dot separator and localized label', function (): void {
    $admin = makeAdminUser();
    $customer = User::factory()->create();

    Order::query()->create([
        'code' => 'BS2612120005',
        'user_id' => $customer->id,
        'recipient_name' => 'Hoang Van E',
        'phone' => '0900000005',
        'shipping_address' => 'Ha Noi',
        'subtotal' => 200000,
        'shipping_fee' => 30000,
        'total' => 230000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => Order::PAYMENT_STATUS_PAID,
        'status' => Order::STATUS_COMPLETED,
    ]);

    $this->actingAs($admin)
        ->withSession(['locale' => 'vi'])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('200.000 ₫')
        ->assertDontSee('200,000 ₫')
        ->assertSee('Doanh thu (chưa phí ship)')
        ->assertDontSee('Doanh thu hoàn thành');

    $this->actingAs($admin)
        ->withSession(['locale' => 'en'])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Revenue (excl. shipping)')
        ->assertDontSee('Completed Revenue (excl. shipping)');
});
