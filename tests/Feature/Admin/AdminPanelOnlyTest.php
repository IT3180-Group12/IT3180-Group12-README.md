<?php

use App\Exceptions\OrderPlacementException;
use App\Http\Middleware\ConfineAdminToPanel;
use App\Livewire\Cart\MiniCart;
use App\Models\Book;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// dataset: chạy cùng 1 test với nhiều giá trị, mỗi giá trị là 1 lần chạy riêng
test('admin mở trang của khách bị đưa về trang quản trị', function (string $routeName) {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route($routeName))
        ->assertRedirect(route('admin.dashboard'));
})->with(['home', 'books.index', 'cart.index', 'dashboard', 'checkout.index', 'wishlist.index']);

test('admin gửi thao tác của khách bị chặn 403', function () {
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create();

    $this->actingAs($admin)->post(route('orders.store'))->assertForbidden();
    $this->actingAs($admin)->post(route('wishlist.toggle', $book))->assertForbidden();
    expect(Order::query()->count())->toBe(0);
});

test('admin vẫn dùng được trang quản trị, đổi ngôn ngữ và đăng xuất', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('logout'))                // có nút đăng xuất
        ->assertDontSeeLivewire(MiniCart::class);   // không có giỏ hàng

    $this->actingAs($admin)->get(route('locale.switch', 'en'))->assertSessionHas('locale', 'en');

    $this->actingAs($admin)->post(route('logout'));
    $this->assertGuest(); // đã đăng xuất
});

test('khách vãng lai và khách hàng không bị ảnh hưởng', function () {
    $this->get(route('home'))->assertOk();
    $this->get(route('cart.index'))->assertOk();

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
});

test('CartService từ chối thêm vào giỏ khi là admin', function () {
    $book = Book::factory()->create(['stock' => 5, 'cover_type' => 'paperback']);

    $this->actingAs(User::factory()->admin()->create());
    $result = app(CartService::class)->addItem($book->covers()->firstOrFail()->id, 1);

    expect($result['status'])->toBe(CartService::STATUS_REJECTED)
        ->and(CartItem::query()->count())->toBe(0);
});

test('OrderService từ chối tạo đơn cho admin', function () {
    $data = customerWithCart([[100000, 5, 1]]); // helper có sẵn trong tests/Pest.php
    $data['user']->forceFill(['role' => 'admin'])->save();

    app(OrderService::class)->placeOrder($data['user'], $data['address']->id, 'cod', null, 'token-admin');
})->throws(OrderPlacementException::class);

test('endpoint cập nhật của Livewire nằm trong danh sách cho phép của admin', function () {
    // Tìm route mà Livewire dùng để nhận action (bấm nút, nhập liệu...)
    $updateRoute = collect(Route::getRoutes()->getRoutes())
        ->first(fn ($route) => str_contains($route->getActionName(), 'HandleRequests@handleUpdate'));

    expect($updateRoute)->not->toBeNull()
        ->and(Str::is(ConfineAdminToPanel::ALLOWED_ROUTES, (string) $updateRoute->getName()))->toBeTrue();
});
