<?php

use App\Livewire\Books\PurchaseBox;
use App\Livewire\Cart\CartPage;
use App\Livewire\Cart\MiniCart;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\User;
use App\Services\CartService;
use Livewire\Livewire;

test('MiniCart hiển thị trên toàn bộ trang storefront với đúng tổng số cuốn', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Designing Data-Intensive Applications',
        'slug' => 'ddia-mini-cart',
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 320000,
        'stock' => 10,
    ]);

    $cartService->addItem($cover->id, 3);

    foreach ([
        route('home'),
        route('books.index'),
        route('books.show', $book->slug),
        route('cart.index'),
    ] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSeeLivewire(MiniCart::class)
            ->assertSee('data-cart-count="3"', false);
    }
});

test('MiniCart cập nhật khi nhận sự kiện cart-updated từ PurchaseBox và CartPage', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Sách Đồng Bộ MiniCart',
        'slug' => 'sach-dong-bo-minicart',
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 110000,
        'stock' => 10,
    ]);

    $miniCart = Livewire::test(MiniCart::class)
        ->assertSet('totalQuantity', 0)
        ->assertSee('Giỏ hàng của bạn đang trống.');

    // Khách bấm thêm vào giỏ trên PurchaseBox phát sự kiện cart-updated
    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->set('quantity', 2)
        ->call('addToCart')
        ->assertDispatched('cart-updated', totalQuantity: 2);

    $miniCart->dispatch('cart-updated', totalQuantity: 2)
        ->assertSet('totalQuantity', 2)
        ->assertSee('2 cuốn')
        ->assertSee('Sách Đồng Bộ MiniCart')
        ->assertSee('220.000 đ');

    // Khách tăng số lượng trên CartPage -> MiniCart đồng bộ theo
    Livewire::test(CartPage::class)
        ->call('increment', $cover->id)
        ->assertDispatched('cart-updated', totalQuantity: 3);

    $miniCart->dispatch('cart-updated', totalQuantity: 3)
        ->assertSet('totalQuantity', 3)
        ->assertSee('3 cuốn')
        ->assertSee('330.000 đ');

    expect($cartService->getTotalQuantity())->toBe(3);
});

test('MiniCart giới hạn hiển thị 5 sản phẩm rút gọn và hỗ trợ xóa nhanh đồng bộ sang CartPage', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $coverIds = [];
    for ($i = 1; $i <= 6; $i++) {
        $book = Book::factory()->withoutDefaultCover()->create([
            'category_id' => $category->id,
            'title' => "Đầu sách rút gọn {$i}",
            'slug' => "dau-sach-rut-gon-{$i}",
            'is_active' => true,
        ]);
        $cover = BookCover::factory()->paperback()->create([
            'book_id' => $book->id,
            'price' => 50000,
            'stock' => 10,
        ]);

        $coverIds[] = $cover->id;
        $cartService->addItem($cover->id, 1);
    }

    $miniCart = Livewire::test(MiniCart::class)
        ->assertSet('totalQuantity', 6)
        ->assertSee('Và 1 sản phẩm khác trong giỏ hàng');

    $cartPage = Livewire::test(CartPage::class)
        ->assertSet("quantities.{$coverIds[0]}", 1);

    // Xóa nhanh phần tử đầu tiên ngay trong MiniCart
    $miniCart->call('removeItem', $coverIds[0])
        ->assertSet('totalQuantity', 5)
        ->assertDispatched('cart-updated', totalQuantity: 5)
        ->assertDontSee('Và 1 sản phẩm khác trong giỏ hàng');

    // CartPage nhận sự kiện cart-updated sẽ đồng bộ bỏ phần tử đã xóa
    $cartPage->dispatch('cart-updated', totalQuantity: 5)
        ->assertDontSee('Đầu sách rút gọn 1')
        ->assertSee('5 cuốn (5 sản phẩm)');
});

test('sau khi đăng nhập gộp giỏ session sang DB thì MiniCart và CartPage hiển thị đúng dữ liệu gộp', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Sách Gộp Khi Đăng Nhập',
        'slug' => 'sach-gop-dang-nhap',
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 125000,
        'stock' => 10,
    ]);

    // User đã có sẵn 2 cuốn trong DB
    $cartService->addItem($cover->id, 2, $user);

    // Trên trình duyệt khách vãng lai thêm 3 cuốn vào session rồi đăng nhập
    $this->withSession([
        CartService::SESSION_KEY => [
            $cover->id => 3,
        ],
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);

    $this->get(route('books.index'))
        ->assertOk()
        ->assertSee('data-cart-count="5"', false);

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('Sách Gộp Khi Đăng Nhập')
        ->assertSee('5 cuốn (1 sản phẩm)')
        ->assertSee('625.000 đ');
});
