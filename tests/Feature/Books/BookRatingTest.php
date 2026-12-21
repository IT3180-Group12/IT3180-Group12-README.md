<?php

use App\Livewire\Books\RatingBox;
use App\Models\Book;
use App\Models\BookRating;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\BookRatingService;
use Database\Seeders\BookRatingSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * Tạo nhanh một đơn hàng có chứa cuốn sách tương ứng cho user để kiểm thử quyền đánh giá.
 */
function createOrderForBook(User $user, Book $book, string $status = Order::STATUS_COMPLETED): Order
{
    $cover = $book->covers()->firstOrFail();

    $order = Order::create([
        'user_id' => $user->id,
        'recipient_name' => $user->name,
        'phone' => '0912345678',
        'shipping_address' => 'Số 1 Đại Cồ Việt, Hà Nội',
        'subtotal' => $cover->price,
        'shipping_fee' => 30000,
        'total' => $cover->price + 30000,
        'payment_method' => Order::PAYMENT_COD,
        'payment_status' => $status === Order::STATUS_COMPLETED ? 'paid' : 'unpaid',
        'status' => $status,
    ]);

    $order->items()->create([
        'book_id' => $book->id,
        'book_cover_id' => $cover->id,
        'book_title' => $book->title,
        'cover_type' => $cover->cover_type,
        'unit_price' => $cover->price,
        'quantity' => 1,
    ]);

    return $order;
}

test('sách chưa có đánh giá hiển thị 0.0 và thông báo chưa có đánh giá', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->assertSee('0.0')
        ->assertSee('Chưa có đánh giá')
        ->assertSee('Cuốn sách này chưa có đánh giá nào.');
});

test('khách vãng lai xem được phần đánh giá nhưng bị chặn khi gửi hoặc xóa đánh giá', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->assertSee('Đăng nhập để đánh giá')
        ->set('selectedRating', 5)
        ->call('submitRating')
        ->assertSet('noticeType', 'error')
        ->assertSee('Vui lòng đăng nhập để đánh giá cuốn sách này.')
        ->call('deleteRating')
        ->assertSet('noticeType', 'error');

    expect(BookRating::query()->count())->toBe(0);
});

test('người dùng chưa mua sách hoặc đơn chưa hoàn thành thì không thể đánh giá', function (string $status) {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $otherBook = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $user = User::factory()->create();

    createOrderForBook($user, $book, $status);
    createOrderForBook($user, $otherBook, Order::STATUS_COMPLETED);

    $this->actingAs($user);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->assertSee('Chỉ khách hàng có đơn hàng đã hoàn thành chứa cuốn sách này mới có thể gửi đánh giá.')
        ->set('selectedRating', 5)
        ->set('comment', 'Không hợp lệ')
        ->call('submitRating')
        ->assertSet('noticeType', 'error')
        ->assertSee('Chỉ khách hàng đã mua và nhận cuốn sách này mới có thể đánh giá.');

    expect(BookRating::query()->where('book_id', $book->id)->count())->toBe(0);
})->with(['pending', 'confirmed', 'shipping', 'cancelled']);

test('người dùng chưa có đơn hàng nào bị chặn khi gọi trực tiếp service hoặc component', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $user = User::factory()->create();

    expect(fn () => app(BookRatingService::class)->submitRating($user, $book, 5, 'Thử vượt quyền'))
        ->toThrow(DomainException::class);

    $this->actingAs($user);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->set('selectedRating', 4)
        ->call('submitRating')
        ->assertSet('noticeType', 'error');

    expect(BookRating::query()->count())->toBe(0);
});

test('khách đã hoàn thành đơn mua sách có thể đánh giá 1 đến 5 sao kèm hoặc không kèm nhận xét', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $buyerWithComment = User::factory()->create(['name' => 'Nguyễn Văn Mua']);
    $buyerWithoutComment = User::factory()->create(['name' => 'Trần Thị Đọc']);

    createOrderForBook($buyerWithComment, $book, Order::STATUS_COMPLETED);
    createOrderForBook($buyerWithoutComment, $book, Order::STATUS_COMPLETED);

    $this->actingAs($buyerWithComment);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->call('selectRating', 5)
        ->set('comment', 'Sách rất đáng đọc, đóng gói cẩn thận.')
        ->call('submitRating')
        ->assertSet('noticeType', 'success')
        ->assertSet('hasExistingRating', true)
        ->assertSee('Cảm ơn bạn đã đánh giá cuốn sách này.')
        ->assertSee('Nguyễn Văn Mua')
        ->assertSee('Đã mua sách')
        ->assertSee('Sách rất đáng đọc, đóng gói cẩn thận.')
        ->assertDispatched('book-rating-updated', bookId: $book->id, average: 5, count: 1);

    $this->actingAs($buyerWithoutComment);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->call('selectRating', 4)
        ->set('comment', '   ')
        ->call('submitRating')
        ->assertSet('noticeType', 'success')
        ->assertDispatched('book-rating-updated', bookId: $book->id, average: 4.5, count: 2);

    $savedWithoutComment = BookRating::query()
        ->where('book_id', $book->id)
        ->where('user_id', $buyerWithoutComment->id)
        ->firstOrFail();

    expect($savedWithoutComment->rating)->toBe(4)
        ->and($savedWithoutComment->comment)->toBeNull();
});

test('chỉ chấp nhận số sao từ 1 đến 5 và nhận xét tối đa 500 ký tự', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $user = User::factory()->create();

    createOrderForBook($user, $book, Order::STATUS_COMPLETED);
    $this->actingAs($user);

    foreach ([0, -1, 6, null] as $invalidStars) {
        Livewire::test(RatingBox::class, ['book' => $book])
            ->set('selectedRating', $invalidStars)
            ->call('submitRating')
            ->assertHasErrors(['selectedRating']);
    }

    Livewire::test(RatingBox::class, ['book' => $book])
        ->set('selectedRating', 5)
        ->set('comment', str_repeat('a', 501))
        ->call('submitRating')
        ->assertHasErrors(['comment']);

    expect(BookRating::query()->count())->toBe(0);
});

test('cập nhật lại đánh giá không tạo bản ghi trùng và tính lại điểm trung bình', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $user = User::factory()->create();

    createOrderForBook($user, $book, Order::STATUS_COMPLETED);
    $this->actingAs($user);

    $component = Livewire::test(RatingBox::class, ['book' => $book])
        ->call('selectRating', 2)
        ->set('comment', 'Ban đầu hơi khó hiểu.')
        ->call('submitRating')
        ->assertSet('hasExistingRating', true)
        ->assertDispatched('book-rating-updated', bookId: $book->id, average: 2, count: 1);

    $component->call('selectRating', 5)
        ->set('comment', 'Đọc kỹ lại thấy rất hay.')
        ->call('submitRating')
        ->assertSee('Đã cập nhật đánh giá của bạn.')
        ->assertDispatched('book-rating-updated', bookId: $book->id, average: 5, count: 1);

    $records = BookRating::query()
        ->where('book_id', $book->id)
        ->where('user_id', $user->id)
        ->get();

    expect($records)->toHaveCount(1)
        ->and($records->first()->rating)->toBe(5)
        ->and($records->first()->comment)->toBe('Đọc kỹ lại thấy rất hay.');
});

test('khách hàng có thể xóa đánh giá của chính mình và không ảnh hưởng đánh giá người khác', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $owner = User::factory()->create();
    $otherBuyer = User::factory()->create(['name' => 'Người Mua Khác']);

    createOrderForBook($owner, $book, Order::STATUS_COMPLETED);
    createOrderForBook($otherBuyer, $book, Order::STATUS_COMPLETED);

    $service = app(BookRatingService::class);
    $service->submitRating($otherBuyer, $book, 4, 'Đánh giá của người khác');
    $service->submitRating($owner, $book, 2, 'Đánh giá sẽ xóa');

    $this->actingAs($owner);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->call('deleteRating')
        ->assertSet('hasExistingRating', false)
        ->assertSet('selectedRating', null)
        ->assertSet('comment', '')
        ->assertSee('Đã xóa đánh giá của bạn.')
        ->assertDispatched('book-rating-updated', bookId: $book->id, average: 4, count: 1);

    // Gọi xóa lần nữa khi không còn đánh giá của mình cũng không làm mất đánh giá người khác
    Livewire::test(RatingBox::class, ['book' => $book])
        ->call('deleteRating')
        ->assertSee('Không tìm thấy đánh giá để xóa.');

    expect(BookRating::query()->where('book_id', $book->id)->count())->toBe(1)
        ->and(BookRating::query()->where('book_id', $book->id)->where('user_id', $otherBuyer->id)->exists())->toBeTrue();
});

test('không thể đánh giá sách bị ẩn hoặc thuộc danh mục bị ẩn', function () {
    $hiddenCategory = Category::factory()->create(['is_active' => false]);
    $bookInHiddenCategory = Book::factory()->create(['category_id' => $hiddenCategory->id, 'is_active' => true]);

    $visibleCategory = Category::factory()->create(['is_active' => true]);
    $hiddenBook = Book::factory()->create(['category_id' => $visibleCategory->id, 'is_active' => false]);

    $user = User::factory()->create();
    createOrderForBook($user, $bookInHiddenCategory, Order::STATUS_COMPLETED);
    createOrderForBook($user, $hiddenBook, Order::STATUS_COMPLETED);

    $this->actingAs($user);

    foreach ([$bookInHiddenCategory, $hiddenBook] as $unavailableBook) {
        Livewire::test(RatingBox::class, ['book' => $unavailableBook])
            ->set('selectedRating', 5)
            ->call('submitRating')
            ->assertSet('noticeType', 'error')
            ->assertSee('Cuốn sách này hiện không khả dụng.');
    }

    expect(BookRating::query()->count())->toBe(0);
});

test('không thể giả mạo bookId đã khóa từ phía client', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $otherBook = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);

    expect(fn () => Livewire::test(RatingBox::class, ['book' => $book])->set('bookId', $otherBook->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('nhận xét chứa mã HTML độc hại được thoát mã an toàn chống XSS', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $user = User::factory()->create();

    createOrderForBook($user, $book, Order::STATUS_COMPLETED);
    $this->actingAs($user);

    Livewire::test(RatingBox::class, ['book' => $book])
        ->call('selectRating', 5)
        ->set('comment', '<script>alert(1)</script>')
        ->call('submitRating')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

test('tổng hợp phân bố sao, phần trăm và phân trang đánh giá hoạt động chính xác', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $service = app(BookRatingService::class);

    foreach ([5, 5, 4, 3, 2, 1] as $index => $stars) {
        $buyer = User::factory()->create(['name' => 'Buyer '.$index]);
        createOrderForBook($buyer, $book, Order::STATUS_COMPLETED);
        $service->submitRating($buyer, $book, $stars, 'Review '.$index);
    }

    $summary = $service->getSummaryForBook($book->id);

    expect($summary['count'])->toBe(6)
        ->and($summary['average'])->toBe(3.3)
        ->and($summary['distribution'])->toBe([
            5 => 2,
            4 => 1,
            3 => 1,
            2 => 1,
            1 => 1,
        ])
        ->and($summary['percentages'])->toBe([
            5 => 33,
            4 => 17,
            3 => 17,
            2 => 17,
            1 => 17,
        ]);

    $firstPage = $service->getRatingsForBook($book->id, 5);
    expect($firstPage->total())->toBe(6)
        ->and($firstPage->count())->toBe(5);
});

test('book rating seeder chạy nhiều lần vẫn idempotent', function () {
    $category = Category::factory()->create(['is_active' => true]);
    User::factory()->create(['email' => 'vana@gmail.com', 'role' => 'customer']);
    Book::factory()->create(['id' => 1, 'category_id' => $category->id]);
    Book::factory()->create(['id' => 3, 'category_id' => $category->id]);

    $this->seed(BookRatingSeeder::class);
    $firstCount = BookRating::query()->count();

    $this->seed(BookRatingSeeder::class);

    expect($firstCount)->toBe(2)
        ->and(BookRating::query()->count())->toBe(2);
});

test('averageRating và ratingsCount không tự chạy truy vấn gây N+1 khi chưa eager load', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $buyer = User::factory()->create();
    createOrderForBook($buyer, $book, Order::STATUS_COMPLETED);
    app(BookRatingService::class)->submitRating($buyer, $book, 5, 'Rất hay');

    $plainBook = Book::query()->findOrFail($book->id);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $avg = $plainBook->averageRating();
    $count = $plainBook->ratingsCount();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toBeEmpty()
        ->and($avg)->toBe(0.0)
        ->and($count)->toBe(0);

    $eagerBook = Book::query()
        ->withAvg('ratings', 'rating')
        ->withCount('ratings')
        ->findOrFail($book->id);

    expect($eagerBook->averageRating())->toBe(5.0)
        ->and($eagerBook->ratingsCount())->toBe(1);
});

test('trang chủ nạp sẵn đánh giá cho thẻ sách mà không phát sinh truy vấn N+1', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $buyer = User::factory()->create();
    createOrderForBook($buyer, $book, Order::STATUS_COMPLETED);
    app(BookRatingService::class)->submitRating($buyer, $book, 4, 'Tốt');

    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->get(route('home'));
    $firstLoadQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $response->assertOk()
        ->assertSee('4.0')
        ->assertSee('(1)');

    Book::factory()->count(5)->create(['category_id' => $category->id, 'is_active' => true]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('home'))->assertOk();
    $moreBooksQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($moreBooksQueries)->toBeLessThanOrEqual($firstLoadQueries);
});
