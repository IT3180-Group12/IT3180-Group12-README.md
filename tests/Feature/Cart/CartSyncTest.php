<?php

use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\Category;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Facades\Session;

test('gộp giỏ hàng session vào DB khi đăng nhập và xóa khóa giỏ hàng trong session', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 95000,
        'stock' => 10,
    ]);

    $response = $this->withSession([
        CartService::SESSION_KEY => [
            $paperback->id => 3,
        ],
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);

    expect(Session::has(CartService::SESSION_KEY))->toBeFalse()
        ->and($cartService->getTotalQuantity($user))->toBe(3);

    $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $paperback->id,
        'quantity' => 3,
    ]);
});

test('đăng nhập cộng dồn biến thể trùng giữa session và DB nhưng không vượt tồn kho BR-16', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $sharedCover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 100000,
        'stock' => 5,
    ]);
    $dbOnlyCover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 160000,
        'stock' => 8,
    ]);

    $otherBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $sessionOnlyCover = BookCover::factory()->paperback()->create([
        'book_id' => $otherBook->id,
        'price' => 80000,
        'stock' => 6,
    ]);

    $cartService->addItem($sharedCover->id, 3, $user);
    $cartService->addItem($dbOnlyCover->id, 2, $user);

    $this->withSession([
        CartService::SESSION_KEY => [
            $sharedCover->id => 4,
            $sessionOnlyCover->id => 2,
        ],
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();

    // 3 trong DB + 4 trong session bị kẹp tối đa bằng tồn kho 5
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'book_cover_id' => $sharedCover->id,
        'quantity' => 5,
    ]);
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'book_cover_id' => $dbOnlyCover->id,
        'quantity' => 2,
    ]);
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'book_cover_id' => $sessionOnlyCover->id,
        'quantity' => 2,
    ]);

    expect($cartService->getTotalQuantity($user))->toBe(9)
        ->and(Session::has(CartService::SESSION_KEY))->toBeFalse();
});

test('đăng ký tài khoản mới gộp giỏ hàng session đúng một lần', function () {
    $cartService = app(CartService::class);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 115000,
        'stock' => 10,
    ]);

    $response = $this->withSession([
        CartService::SESSION_KEY => [
            $cover->id => 2,
        ],
    ])->post(route('register.store'), [
        'name' => 'Khách Hàng Mới',
        'email' => 'new-buyer@example.com',
        'password' => 'BookStore123!',
        'password_confirmation' => 'BookStore123!',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertAuthenticated();

    $newUser = User::query()->where('email', 'new-buyer@example.com')->firstOrFail();
    $cart = Cart::query()->where('user_id', $newUser->id)->firstOrFail();

    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cart->id,
        'book_cover_id' => $cover->id,
        'quantity' => 2,
    ]);

    expect($cartService->getTotalQuantity($newUser))->toBe(2)
        ->and(Session::has(CartService::SESSION_KEY))->toBeFalse();
});

test('đồng bộ giỏ hàng giữ nguyên url.intended sau khi đăng nhập và đăng ký', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 120000,
        'stock' => 5,
    ]);

    $loginResponse = $this->withSession([
        'url.intended' => '/thanh-toan',
        CartService::SESSION_KEY => [
            $cover->id => 1,
        ],
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $loginResponse->assertRedirect('/thanh-toan');
    expect(app(CartService::class)->getTotalQuantity($user))->toBe(1);

    $this->post(route('logout'));

    $registerResponse = $this->withSession([
        'url.intended' => '/thanh-toan',
        CartService::SESSION_KEY => [
            $cover->id => 2,
        ],
    ])->post(route('register.store'), [
        'name' => 'Khách Quay Lại',
        'email' => 'intended-buyer@example.com',
        'password' => 'BookStore123!',
        'password_confirmation' => 'BookStore123!',
    ]);

    $registerResponse->assertRedirect('/thanh-toan');

    $registeredUser = User::query()->where('email', 'intended-buyer@example.com')->firstOrFail();
    expect(app(CartService::class)->getTotalQuantity($registeredUser))->toBe(2);
});

test('giỏ hàng hai tài khoản khác nhau trên cùng trình duyệt không bị lẫn sau khi đăng xuất', function () {
    $cartService = app(CartService::class);
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $category = Category::factory()->create(['is_active' => true]);
    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $coverA = BookCover::factory()->paperback()->create([
        'book_id' => $bookA->id,
        'price' => 90000,
        'stock' => 10,
    ]);

    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $coverB = BookCover::factory()->hardcover()->create([
        'book_id' => $bookB->id,
        'price' => 175000,
        'stock' => 10,
    ]);

    $cartService->addItem($coverA->id, 2, $userA);
    $cartService->addItem($coverB->id, 1, $userB);

    // User A đăng nhập và đăng xuất
    $this->post(route('login.store'), [
        'email' => $userA->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    expect($cartService->getTotalQuantity())->toBe(2);

    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();

    // Sau đăng xuất giỏ khách vãng lai phải trống
    expect($cartService->getTotalQuantity())->toBe(0)
        ->and(Session::has(CartService::SESSION_KEY))->toBeFalse();

    // User B đăng nhập trên cùng trình duyệt chỉ thấy đúng sản phẩm của User B
    $this->post(route('login.store'), [
        'email' => $userB->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($userB);
    $cartSummaryB = $cartService->getCart();
    expect($cartSummaryB['item_count'])->toBe(1)
        ->and($cartSummaryB['total_quantity'])->toBe(1)
        ->and($cartSummaryB['items'][0]['book_cover_id'])->toBe($coverB->id);
});

test('gộp giỏ hàng bỏ qua an toàn biến thể hết hàng, bị ẩn hoặc đã bị xóa trong session', function () {
    $cartService = app(CartService::class);
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $validBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $validCover = BookCover::factory()->paperback()->create([
        'book_id' => $validBook->id,
        'price' => 105000,
        'stock' => 5,
    ]);

    $outOfStockCover = BookCover::factory()->hardcover()->outOfStock()->create([
        'book_id' => $validBook->id,
        'price' => 170000,
    ]);

    $hiddenBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => false,
    ]);
    $hiddenCover = BookCover::factory()->paperback()->create([
        'book_id' => $hiddenBook->id,
        'price' => 85000,
        'stock' => 5,
    ]);

    $this->withSession([
        CartService::SESSION_KEY => [
            $validCover->id => 2,
            $outOfStockCover->id => 1,
            $hiddenCover->id => 1,
            999999 => 3,
        ],
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $cartSummary = $cartService->getCart($user);
    expect($cartSummary['item_count'])->toBe(1)
        ->and($cartSummary['total_quantity'])->toBe(2)
        ->and($cartSummary['items'][0]['book_cover_id'])->toBe($validCover->id)
        ->and(Session::has(CartService::SESSION_KEY))->toBeFalse();

    // Trường hợp session chỉ toàn sản phẩm không hợp lệ thì không tạo bản ghi carts thừa
    $userWithoutCart = User::factory()->create();
    $this->post(route('logout'));

    $this->withSession([
        CartService::SESSION_KEY => [
            $outOfStockCover->id => 2,
            $hiddenCover->id => 1,
        ],
    ])->post(route('login.store'), [
        'email' => $userWithoutCart->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    expect(Cart::query()->where('user_id', $userWithoutCart->id)->exists())->toBeFalse()
        ->and(Session::has(CartService::SESSION_KEY))->toBeFalse();
});
