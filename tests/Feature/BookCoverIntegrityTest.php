<?php

use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\BookCoverService;
use Database\Seeders\BookSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\OrderSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('tạo sách bằng factory, Eloquent hoặc API luôn tự sinh book_cover mặc định', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $factoryBook = Book::factory()->create([
        'category_id' => $category->id,
        'price' => 110000,
        'stock' => 12,
        'cover_type' => BookCover::COVER_PAPERBACK,
    ]);

    expect($factoryBook->covers)->toHaveCount(1)
        ->and($factoryBook->covers->first()->price)->toBe(110000)
        ->and($factoryBook->covers->first()->stock)->toBe(12)
        ->and($factoryBook->covers->first()->cover_type)->toBe(BookCover::COVER_PAPERBACK);

    $eloquentBook = Book::create([
        'category_id' => $category->id,
        'title' => 'Sách tạo trực tiếp',
        'slug' => 'sach-tao-truc-tiep',
        'author' => 'Tác giả',
        'publisher' => 'NXB Trẻ',
        'publish_year' => 2024,
        'pages' => 200,
        'price' => 95000,
        'stock' => 7,
        'cover_type' => BookCover::COVER_HARDCOVER,
    ]);

    expect($eloquentBook->covers()->count())->toBe(1)
        ->and($eloquentBook->covers()->firstOrFail()->cover_type)->toBe(BookCover::COVER_HARDCOVER);

    $this->actingAs(User::factory()->admin()->create());

    $response = $this->postJson('/admin/books', [
        'category_id' => $category->id,
        'title' => 'Sách qua API mặc định',
        'author' => 'Tác giả API',
        'publisher' => 'NXB Kim Đồng',
        'publish_year' => 2024,
        'pages' => 180,
        'price' => 135000,
        'stock' => 9,
    ]);

    $response->assertCreated();
    $apiBookId = (int) $response->json('data.id');
    $apiBook = Book::with('covers')->findOrFail($apiBookId);

    expect($apiBook->covers)->toHaveCount(1)
        ->and($apiBook->covers->first()->price)->toBe(135000)
        ->and($apiBook->covers->first()->stock)->toBe(9);
});

test('sách có nhiều loại bìa tự đồng bộ giá nhỏ nhất và tổng tồn kho sang books', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'price' => 100000,
        'stock' => 0,
    ]);

    $service = app(BookCoverService::class);
    $service->syncCovers($book, [
        ['cover_type' => BookCover::COVER_PAPERBACK, 'price' => 88000, 'stock' => 20],
        ['cover_type' => BookCover::COVER_HARDCOVER, 'price' => 145000, 'stock' => 3],
    ]);

    $book->refresh();
    expect($book->price)->toBe(88000)
        ->and($book->stock)->toBe(23);

    $hardcover = $book->covers()->where('cover_type', BookCover::COVER_HARDCOVER)->firstOrFail();
    $hardcover->update(['price' => 70000, 'stock' => 5]);

    $book->refresh();
    expect($book->price)->toBe(70000)
        ->and($book->stock)->toBe(25);
});

test('admin API tạo và cập nhật sách với nhiều loại bìa đồng thời chặn dữ liệu sai', function () {
    $this->actingAs(User::factory()->admin()->create());
    $category = Category::factory()->create(['is_active' => true]);

    $invalidResponse = $this->postJson('/admin/books', [
        'category_id' => $category->id,
        'title' => 'Sách lỗi loại bìa',
        'author' => 'Tác giả',
        'publisher' => 'NXB',
        'publish_year' => 2024,
        'pages' => 200,
        'covers' => [
            ['cover_type' => 'limited', 'price' => 100000, 'stock' => 5],
        ],
    ]);
    $invalidResponse->assertUnprocessable()->assertJsonValidationErrors(['covers.0.cover_type']);

    $duplicateResponse = $this->postJson('/admin/books', [
        'category_id' => $category->id,
        'title' => 'Sách trùng loại bìa',
        'author' => 'Tác giả',
        'publisher' => 'NXB',
        'publish_year' => 2024,
        'pages' => 200,
        'covers' => [
            ['cover_type' => 'paperback', 'price' => 100000, 'stock' => 5],
            ['cover_type' => 'paperback', 'price' => 120000, 'stock' => 2],
        ],
    ]);
    $duplicateResponse->assertUnprocessable()->assertJsonValidationErrors(['covers.0.cover_type', 'covers.1.cover_type']);

    $createResponse = $this->postJson('/admin/books', [
        'category_id' => $category->id,
        'title' => 'Sách hai biến thể',
        'author' => 'Tác giả',
        'publisher' => 'NXB',
        'publish_year' => 2024,
        'pages' => 250,
        'covers' => [
            ['cover_type' => 'paperback', 'price' => 90000, 'stock' => 10],
            ['cover_type' => 'hardcover', 'price' => 160000, 'stock' => 4],
        ],
    ]);

    $createResponse->assertCreated();
    $bookId = (int) $createResponse->json('data.id');
    $book = Book::findOrFail($bookId);

    expect($book->price)->toBe(90000)
        ->and($book->stock)->toBe(14)
        ->and($book->covers()->count())->toBe(2);

    // Cập nhật kiểu legacy trên 1 loại bìa phải đồng bộ vào book_covers lẫn books
    $updateLegacy = $this->postJson("/admin/books/{$book->id}", [
        'cover_type' => 'hardcover',
        'price' => 150000,
        'stock' => 6,
    ]);
    $updateLegacy->assertOk();

    $book->refresh();
    $hardcover = $book->covers()->where('cover_type', 'hardcover')->firstOrFail();
    expect($hardcover->price)->toBe(150000)
        ->and($hardcover->stock)->toBe(6)
        ->and($book->price)->toBe(90000)
        ->and($book->stock)->toBe(16);
});

test('cart_items cho phép mua đồng thời hai loại bìa nhưng chặn trùng biến thể hoặc sai sách', function () {
    $user = User::factory()->create();
    $cart = Cart::create(['user_id' => $user->id]);

    $book = Book::factory()->withoutDefaultCover()->create();
    $otherBook = Book::factory()->create();

    $paperback = BookCover::factory()->paperback()->create(['book_id' => $book->id, 'price' => 80000, 'stock' => 10]);
    $hardcover = BookCover::factory()->hardcover()->create(['book_id' => $book->id, 'price' => 140000, 'stock' => 5]);
    $otherCover = $otherBook->covers()->firstOrFail();

    CartItem::create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $paperback->id,
        'quantity' => 1,
    ]);

    CartItem::create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $hardcover->id,
        'quantity' => 2,
    ]);

    expect($cart->items()->count())->toBe(2);

    expect(fn () => CartItem::create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $paperback->id,
        'quantity' => 1,
    ]))->toThrow(QueryException::class);

    expect(fn () => CartItem::create([
        'cart_id' => $cart->id,
        'book_id' => $book->id,
        'book_cover_id' => $otherCover->id,
        'quantity' => 1,
    ]))->toThrow(InvalidArgumentException::class);
});

test('order_items hỗ trợ nhiều loại bìa trong cùng đơn, lưu snapshot và chặn sai biến thể', function () {
    $user = User::factory()->create();
    $book = Book::factory()->withoutDefaultCover()->create();
    $otherBook = Book::factory()->create();

    $paperback = BookCover::factory()->paperback()->create(['book_id' => $book->id, 'price' => 88000, 'stock' => 20]);
    $hardcover = BookCover::factory()->hardcover()->create(['book_id' => $book->id, 'price' => 145000, 'stock' => 10]);
    $otherCover = $otherBook->covers()->firstOrFail();

    $order = Order::create([
        'user_id' => $user->id,
        'recipient_name' => 'Khách hàng',
        'phone' => '0912345678',
        'shipping_address' => 'Hà Nội',
        'subtotal' => 233000,
        'shipping_fee' => 30000,
        'total' => 263000,
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'status' => 'pending',
    ]);

    $item1 = OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'book_cover_id' => $paperback->id,
        'book_title' => $book->title,
        'unit_price' => $paperback->price,
        'quantity' => 1,
    ]);

    $item2 = OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'book_cover_id' => $hardcover->id,
        'book_title' => $book->title,
        'unit_price' => $hardcover->price,
        'quantity' => 1,
    ]);

    expect($order->items()->count())->toBe(2)
        ->and($item1->cover_type)->toBe(BookCover::COVER_PAPERBACK)
        ->and($item2->cover_type)->toBe(BookCover::COVER_HARDCOVER);

    expect(fn () => OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'book_cover_id' => $paperback->id,
        'book_title' => $book->title,
        'unit_price' => $paperback->price,
        'quantity' => 1,
    ]))->toThrow(QueryException::class);

    expect(fn () => OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'book_cover_id' => $otherCover->id,
        'book_title' => $book->title,
        'unit_price' => $otherCover->price,
        'quantity' => 1,
    ]))->toThrow(InvalidArgumentException::class);
});

test('stock_movements và BookCoverService cập nhật tồn kho nguyên tử và chặn tồn kho âm', function () {
    $user = User::factory()->admin()->create();
    $book = Book::factory()->withoutDefaultCover()->create();
    $otherBook = Book::factory()->create();

    $paperback = BookCover::factory()->paperback()->create(['book_id' => $book->id, 'price' => 100000, 'stock' => 10]);
    $hardcover = BookCover::factory()->hardcover()->create(['book_id' => $book->id, 'price' => 160000, 'stock' => 4]);
    $otherCover = $otherBook->covers()->firstOrFail();

    expect(fn () => StockMovement::create([
        'book_id' => $book->id,
        'book_cover_id' => $otherCover->id,
        'user_id' => $user->id,
        'type' => 'adjust',
        'quantity_change' => 1,
    ]))->toThrow(InvalidArgumentException::class);

    $service = app(BookCoverService::class);
    $service->adjustStock($hardcover->id, -2, 'sale', null, $user->id, 'Trừ kho test');

    $hardcover->refresh();
    $book->refresh();

    expect($hardcover->stock)->toBe(2)
        ->and($book->stock)->toBe(12)
        ->and((int) StockMovement::where('book_cover_id', $hardcover->id)->sum('quantity_change'))->toBe(-2);

    expect(fn () => $service->adjustStock($hardcover->id, -5, 'sale', null, $user->id))
        ->toThrow(RuntimeException::class);

    $hardcover->refresh();
    expect($hardcover->stock)->toBe(2)
        ->and(StockMovement::where('book_cover_id', $hardcover->id)->count())->toBe(1);

    expect(fn () => $service->assertValidCoverType('limited'))
        ->toThrow(InvalidArgumentException::class);

    $availability = $service->checkStockAvailability($hardcover->id, 2, $book->id);
    expect($availability['available'])->toBeTrue()
        ->and($availability['stock'])->toBe(2)
        ->and($availability['status'])->toBe('low_stock')
        ->and($availability['label'])->toBe('Chỉ còn 2 cuốn');

    $overRequest = $service->checkStockAvailability($hardcover->id, 3, $book->id);
    expect($overRequest['available'])->toBeFalse()
        ->and($overRequest['max_quantity'])->toBe(2);

    expect(fn () => $service->checkStockAvailability($hardcover->id, 1, $otherBook->id))
        ->toThrow(InvalidArgumentException::class);
});

test('lọc khoảng giá hoạt động chính xác theo từng biến thể book_covers', function () {
    $category = Category::factory()->create(['is_active' => true]);

    // Sách A: bìa mềm 80k, bìa cứng 150k (books.price = 80k)
    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách đa biến thể A',
    ]);
    BookCover::factory()->paperback()->create(['book_id' => $bookA->id, 'price' => 80000, 'stock' => 10]);
    BookCover::factory()->hardcover()->create(['book_id' => $bookA->id, 'price' => 150000, 'stock' => 5]);

    // Sách B không có biến thể nào nằm trong khoảng 90k đến 120k
    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách đa biến thể B',
    ]);
    BookCover::factory()->paperback()->create(['book_id' => $bookB->id, 'price' => 50000, 'stock' => 10]);
    BookCover::factory()->hardcover()->create(['book_id' => $bookB->id, 'price' => 300000, 'stock' => 5]);

    $matchedHardcoverRange = $this->get(route('books.index', [
        'min_price' => 120000,
        'max_price' => 200000,
    ]))->viewData('books');

    expect($matchedHardcoverRange->pluck('id')->all())->toBe([$bookA->id]);

    $noFalseMatch = $this->get(route('books.index', [
        'min_price' => 90000,
        'max_price' => 120000,
    ]))->viewData('books');

    expect($noFalseMatch)->toHaveCount(0);
});

test('cảnh báo sắp hết BR-17 kiểm tra theo từng biến thể kể cả khi tổng tồn kho sách lớn', function () {
    $book = Book::factory()->withoutDefaultCover()->create();

    $inStockCover = BookCover::factory()->paperback()->create(['book_id' => $book->id, 'price' => 90000, 'stock' => 50]);
    $lowStockCover = BookCover::factory()->hardcover()->lowStock(2)->create(['book_id' => $book->id, 'price' => 150000]);

    $otherBook = Book::factory()->withoutDefaultCover()->create();
    $outOfStockCover = BookCover::factory()->paperback()->outOfStock()->create(['book_id' => $otherBook->id, 'price' => 70000]);

    $book->refresh();

    expect($book->stock)->toBe(52)
        ->and($inStockCover->isLowStock())->toBeFalse()
        ->and($lowStockCover->isLowStock())->toBeTrue()
        ->and($lowStockCover->stockStatusLabel())->toBe('Chỉ còn 2 cuốn')
        ->and($outOfStockCover->isOutOfStock())->toBeTrue()
        ->and($outOfStockCover->stockStatusLabel())->toBe('Hết hàng')
        ->and(BookCover::query()->lowStock()->pluck('id')->all())->toBe([$lowStockCover->id])
        ->and(BookCover::query()->outOfStock()->pluck('id')->all())->toBe([$outOfStockCover->id]);
});

test('full seeder giữ toàn vẹn tồn kho theo từng book_cover và theo sách cha', function () {
    $this->seed([
        UserSeeder::class,
        CategorySeeder::class,
        BookSeeder::class,
        OrderSeeder::class,
    ]);

    // Chạy lại lần 2 để kiểm tra idempotency
    $this->seed([
        BookSeeder::class,
        OrderSeeder::class,
    ]);

    $covers = BookCover::query()->get();
    expect($covers->count())->toBeGreaterThanOrEqual(Book::query()->count());

    foreach ($covers as $cover) {
        $movementSum = (int) StockMovement::query()
            ->where('book_cover_id', $cover->id)
            ->sum('quantity_change');

        expect($movementSum)->toBe($cover->stock);
    }

    foreach (Book::with('covers')->get() as $book) {
        expect($book->stock)->toBe((int) $book->covers->sum('stock'))
            ->and($book->price)->toBe((int) $book->covers->min('price'));
    }
});

test('checkStockAvailability chặn mua khi sách hoặc danh mục bị ẩn theo BR-08 và BR-09', function () {
    $service = app(BookCoverService::class);

    $activeCategory = Category::factory()->create(['is_active' => true]);
    $visibleBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $activeCategory->id,
        'is_active' => true,
    ]);
    $visibleCover = BookCover::factory()->paperback()->create([
        'book_id' => $visibleBook->id,
        'price' => 115000,
        'stock' => 10,
    ]);

    $visibleResult = $service->checkStockAvailability($visibleCover->id, 1, $visibleBook->id);
    expect($visibleResult['available'])->toBeTrue()
        ->and($visibleResult['is_visible'])->toBeTrue()
        ->and($visibleResult['stock'])->toBe(10);

    // Ca 1: Sách bị ẩn dù còn hàng (BR-08)
    $hiddenBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $activeCategory->id,
        'is_active' => false,
    ]);
    $hiddenBookCover = BookCover::factory()->paperback()->create([
        'book_id' => $hiddenBook->id,
        'price' => 100000,
        'stock' => 10,
    ]);

    $hiddenBookResult = $service->checkStockAvailability($hiddenBookCover->id, 1, $hiddenBook->id);
    expect($hiddenBookResult['available'])->toBeFalse()
        ->and($hiddenBookResult['is_visible'])->toBeFalse()
        ->and($hiddenBookResult['stock'])->toBe(0)
        ->and($hiddenBookResult['max_quantity'])->toBe(0)
        ->and($hiddenBookResult['status'])->toBe('unavailable')
        ->and($hiddenBookResult['label'])->toBe('Sản phẩm hiện không khả dụng');

    // Ca 2: Danh mục bị ẩn dù sách vẫn bật hiển thị và còn hàng (BR-09)
    $inactiveCategory = Category::factory()->inactive()->create();
    $bookInHiddenCategory = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $inactiveCategory->id,
        'is_active' => true,
    ]);
    $coverInHiddenCategory = BookCover::factory()->hardcover()->create([
        'book_id' => $bookInHiddenCategory->id,
        'price' => 160000,
        'stock' => 8,
    ]);

    $hiddenCategoryResult = $service->checkStockAvailability($coverInHiddenCategory->id, 1, $bookInHiddenCategory->id);
    expect($hiddenCategoryResult['available'])->toBeFalse()
        ->and($hiddenCategoryResult['is_visible'])->toBeFalse()
        ->and($hiddenCategoryResult['stock'])->toBe(0)
        ->and($hiddenCategoryResult['max_quantity'])->toBe(0)
        ->and($hiddenCategoryResult['status'])->toBe('unavailable');
});

test('admin API trả 422 và rollback khi bỏ loại bìa đã có đơn hàng hoặc nhật ký kho', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $this->actingAs($admin);

    // 1. Bị chặn khi biến thể đã phát sinh order_items (kèm rollback title và xóa ảnh vừa upload)
    $bookWithOrder = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Tên sách ban đầu',
    ]);
    $paperback1 = BookCover::factory()->paperback()->create([
        'book_id' => $bookWithOrder->id,
        'price' => 80000,
        'stock' => 20,
    ]);
    $hardcoverWithOrder = BookCover::factory()->hardcover()->create([
        'book_id' => $bookWithOrder->id,
        'price' => 140000,
        'stock' => 5,
    ]);

    $order = Order::create([
        'user_id' => $customer->id,
        'recipient_name' => 'Khách hàng',
        'phone' => '0912345678',
        'shipping_address' => 'Hà Nội',
        'subtotal' => 140000,
        'shipping_fee' => 30000,
        'total' => 170000,
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'status' => 'pending',
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $bookWithOrder->id,
        'book_cover_id' => $hardcoverWithOrder->id,
        'book_title' => $bookWithOrder->title,
        'unit_price' => $hardcoverWithOrder->price,
        'quantity' => 1,
    ]);

    expect($hardcoverWithOrder->canBeDeleted())->toBeFalse();

    $orderBlockedResponse = $this->postJson("/admin/books/{$bookWithOrder->id}", [
        'title' => 'Tên mới không được lưu',
        'image' => UploadedFile::fake()->image('new-cover.jpg'),
        'covers' => [
            ['cover_type' => BookCover::COVER_PAPERBACK, 'price' => 90000, 'stock' => 10],
        ],
    ]);

    $orderBlockedResponse->assertUnprocessable()
        ->assertJsonPath('status', 'error')
        ->assertJsonValidationErrors(['covers']);

    $this->assertDatabaseHas('book_covers', ['id' => $hardcoverWithOrder->id]);

    $bookWithOrder->refresh();
    $paperback1->refresh();
    expect($bookWithOrder->title)->toBe('Tên sách ban đầu')
        ->and($paperback1->price)->toBe(80000)
        ->and(Storage::disk('public')->allFiles('books'))->toBe([]);

    // 2. Bị chặn khi biến thể đã phát sinh stock_movements
    $bookWithMovement = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $bookWithMovement->id,
        'price' => 85000,
        'stock' => 15,
    ]);
    $hardcoverWithMovement = BookCover::factory()->hardcover()->create([
        'book_id' => $bookWithMovement->id,
        'price' => 150000,
        'stock' => 10,
    ]);

    StockMovement::create([
        'book_id' => $bookWithMovement->id,
        'book_cover_id' => $hardcoverWithMovement->id,
        'user_id' => $admin->id,
        'type' => 'import',
        'quantity_change' => 10,
        'note' => 'Nhập kho ban đầu',
    ]);

    expect($hardcoverWithMovement->canBeDeleted())->toBeFalse();

    $movementBlockedResponse = $this->postJson("/admin/books/{$bookWithMovement->id}", [
        'covers' => [
            ['cover_type' => BookCover::COVER_PAPERBACK, 'price' => 85000, 'stock' => 15],
        ],
    ]);

    $movementBlockedResponse->assertUnprocessable()
        ->assertJsonPath('status', 'error')
        ->assertJsonValidationErrors(['covers']);

    $this->assertDatabaseHas('book_covers', ['id' => $hardcoverWithMovement->id]);

    // 3. Cho phép xóa loại bìa chưa phát sinh đơn hàng lẫn nhật ký kho
    $bookFree = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $bookFree->id,
        'price' => 85000,
        'stock' => 12,
    ]);
    $deletableCover = BookCover::factory()->hardcover()->create([
        'book_id' => $bookFree->id,
        'price' => 150000,
        'stock' => 5,
    ]);

    expect($deletableCover->canBeDeleted())->toBeTrue();

    $allowedResponse = $this->postJson("/admin/books/{$bookFree->id}", [
        'covers' => [
            ['cover_type' => BookCover::COVER_PAPERBACK, 'price' => 95000, 'stock' => 8],
        ],
    ]);

    $allowedResponse->assertOk();
    $this->assertDatabaseMissing('book_covers', ['id' => $deletableCover->id]);

    $bookFree->refresh();
    expect($bookFree->price)->toBe(95000)
        ->and($bookFree->stock)->toBe(8);
});

test('admin API chặn mảng covers rỗng, giá không dương hoặc tồn kho âm và giữ nguyên dữ liệu cũ', function () {
    $this->actingAs(User::factory()->admin()->create());
    $category = Category::factory()->create(['is_active' => true]);

    $invalidCreateResponse = $this->postJson('/admin/books', [
        'category_id' => $category->id,
        'title' => 'Sách lỗi giá và tồn kho biến thể',
        'author' => 'Tác giả',
        'publisher' => 'NXB Trẻ',
        'publish_year' => 2024,
        'pages' => 200,
        'covers' => [
            ['cover_type' => BookCover::COVER_PAPERBACK, 'price' => 0, 'stock' => -1],
        ],
    ]);

    $invalidCreateResponse->assertUnprocessable()
        ->assertJsonValidationErrors(['covers.0.price', 'covers.0.stock']);

    // Tạo sách hợp lệ để kiểm tra các ca cập nhật sai dữ liệu
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 100000,
        'stock' => 10,
    ]);

    $emptyCoversResponse = $this->postJson("/admin/books/{$book->id}", [
        'covers' => [],
    ]);

    $emptyCoversResponse->assertUnprocessable()
        ->assertJsonValidationErrors(['covers']);

    $this->assertDatabaseHas('book_covers', ['id' => $cover->id]);

    $invalidUpdateResponse = $this->postJson("/admin/books/{$book->id}", [
        'covers' => [
            ['cover_type' => BookCover::COVER_PAPERBACK, 'price' => 0, 'stock' => -5],
        ],
    ]);

    $invalidUpdateResponse->assertUnprocessable()
        ->assertJsonValidationErrors(['covers.0.price', 'covers.0.stock']);

    $cover->refresh();
    expect($cover->price)->toBe(100000)
        ->and($cover->stock)->toBe(10);
});

test('admin API chặn cập nhật price/stock kiểu cũ trên sách nhiều bìa khi không chỉ rõ cover_type', function () {
    $this->actingAs(User::factory()->admin()->create());

    $book = Book::factory()->create(['price' => 350000, 'stock' => 48, 'cover_type' => 'paperback']);
    app(BookCoverService::class)->upsertCover($book, 'hardcover', 480000, 4);
    $book->refresh();
    expect($book->stock)->toBe(52);

    // Gửi lại đúng giá trị tổng đang hiển thị, không kèm cover_type
    $this->postJson("/admin/books/{$book->id}", ['price' => $book->price, 'stock' => $book->stock])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['covers']);

    $book->refresh();
    expect($book->covers()->where('cover_type', 'paperback')->value('stock'))->toBe(48)
        ->and($book->covers()->where('cover_type', 'hardcover')->value('stock'))->toBe(4)
        ->and($book->stock)->toBe(52);
});
