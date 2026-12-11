<?php

use App\Livewire\Books\PurchaseBox;
use App\Livewire\Books\RatingBox;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\BookRating;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('khách vãng lai xem được trang danh sách sách', function () {
    Book::factory()->create();

    $this->get(route('books.index'))->assertOk();
});

test('danh sách phân trang 12 cuốn mỗi trang', function () {
    Book::factory(13)->create();

    expect($this->get(route('books.index'))->viewData('books'))->toHaveCount(12);
    expect($this->get(route('books.index', ['page' => 2]))->viewData('books'))->toHaveCount(1);
});

test('sách bị ẩn không hiện ở danh sách và trang chi tiết trả về 404', function () {
    $hidden = Book::factory()->create(['is_active' => false, 'slug' => 'sach-bi-an']);

    expect($this->get(route('books.index'))->viewData('books'))->toHaveCount(0);
    $this->get(route('books.show', $hidden->slug))->assertNotFound();
});

test('slug không tồn tại trả về 404', function () {
    $this->get(route('books.show', 'khong-co-that'))->assertNotFound();
});

test('sắp xếp theo giá tăng dần và giảm dần đúng thứ tự', function () {
    Book::factory()->create(['price' => 300000]);
    Book::factory()->create(['price' => 100000]);
    Book::factory()->create(['price' => 200000]);

    $asc = $this->get(route('books.index', ['sort' => 'price_asc']))->viewData('books');
    expect($asc->pluck('price')->all())->toBe([100000, 200000, 300000]);

    $desc = $this->get(route('books.index', ['sort' => 'price_desc']))->viewData('books');
    expect($desc->pluck('price')->all())->toBe([300000, 200000, 100000]);
});

test('tìm kiếm theo tên sách', function () {
    Book::factory()->create(['title' => 'Lap trinh huong doi tuong']);
    Book::factory()->create(['title' => 'Giai tich mot bien']);

    $books = $this->get(route('books.index', ['q' => 'Lap trinh']))->viewData('books');

    expect($books)->toHaveCount(1)
        ->and($books->first()->title)->toBe('Lap trinh huong doi tuong');
});

test('tìm kiếm theo tác giả', function () {
    Book::factory()->create(['author' => 'To Hoai']);
    Book::factory()->create(['author' => 'Vu Trong Phung']);

    expect($this->get(route('books.index', ['q' => 'To Hoai']))->viewData('books'))->toHaveCount(1);
});

test('tìm theo ISBN nhập kèm dấu gạch ngang vẫn ra đúng sách', function () {
    Book::factory()->create(['isbn' => '9780132350884']);
    Book::factory()->create(['isbn' => '9781449373320']);

    $books = $this->get(route('books.index', ['q' => '978-0-13-235088-4']))->viewData('books');

    expect($books)->toHaveCount(1)
        ->and($books->first()->isbn)->toBe('9780132350884');
});

test('từ khóa không có kết quả hiện thông báo không tìm thấy', function () {
    Book::factory()->create(['title' => 'Nha Gia Kim']);

    $this->get(route('books.index', ['q' => 'khongtontai']))
        ->assertOk()
        ->assertSee('Không tìm thấy sách phù hợp');
});

test('lọc theo danh mục chỉ trả về sách của danh mục đó', function () {
    $vanHoc = Category::factory()->create(['slug' => 'van-hoc']);
    Book::factory()->create(['category_id' => $vanHoc->id]);
    Book::factory()->create();

    expect($this->get(route('books.index', ['category' => 'van-hoc']))->viewData('books'))->toHaveCount(1);
});

test('lọc theo nhà xuất bản và khoảng giá kết hợp được với nhau', function () {
    Book::factory()->create(['publisher' => 'NXB Tre', 'price' => 100000]);
    Book::factory()->create(['publisher' => 'NXB Tre', 'price' => 900000]);
    Book::factory()->create(['publisher' => 'NXB Kim Dong', 'price' => 100000]);

    $books = $this->get(route('books.index', [
        'publisher' => 'NXB Tre',
        'min_price' => 50000,
        'max_price' => 200000,
    ]))->viewData('books');

    expect($books)->toHaveCount(1);
});

test('giá từ lớn hơn giá đến thì báo lỗi', function () {
    $this->get(route('books.index', ['min_price' => 500000, 'max_price' => 1000]))
        ->assertRedirect(route('books.index'))
        ->assertSessionHasErrors('min_price');
});

test('chuyển trang vẫn giữ tham số sắp xếp', function () {
    Book::factory(13)->create();

    $this->get(route('books.index', ['sort' => 'price_asc']))
        ->assertSee('sort=price_asc', false);
});

test('trang chi tiết hiện đủ thông tin sách', function () {
    $book = Book::factory()->create([
        'slug' => 'nha-gia-kim',
        'title' => 'Nha Gia Kim',
        'author' => 'Paulo Coelho',
        'publisher' => 'NXB Hoi Nha Van',
        'isbn' => '9786045389201',
        'publish_year' => 2020,
        'pages' => 228,
        'stock' => 15,
    ]);

    $this->get(route('books.show', $book->slug))
        ->assertOk()
        ->assertSee('Nha Gia Kim')
        ->assertSee('Paulo Coelho')
        ->assertSee('NXB Hoi Nha Van')
        ->assertSee('9786045389201')
        ->assertSee('228')
        ->assertSee('Còn hàng');
});

test('sách hết hàng hiện nhãn hết hàng ở trang chi tiết', function () {
    $book = Book::factory()->create(['slug' => 'het-hang', 'stock' => 0]);

    $this->get(route('books.show', $book->slug))->assertSee('Hết hàng');
});

test('sách sắp hết hiện số lượng còn lại', function () {
    $book = Book::factory()->create(['slug' => 'sap-het', 'stock' => 3]);

    $this->get(route('books.show', $book->slug))->assertSee('Chỉ còn 3 cuốn');
});

test('tên sách chứa mã HTML được hiển thị dạng chữ, không chạy được', function () {
    Book::factory()->create(['title' => '<script>alert(1)</script>']);

    $this->get(route('books.index'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

test('sách thuộc danh mục bị ẩn không được khách truy cập', function () {
    $hiddenCategory = Category::factory()->create([
        'is_active' => false,
    ]);

    $hiddenBook = Book::factory()->create([
        'category_id' => $hiddenCategory->id,
        'title' => 'Sach an theo danh muc',
        'publisher' => 'NXB Chi Co Trong Danh Muc An',
        'is_active' => true,
    ]);

    $visibleCategory = Category::factory()->create([
        'is_active' => true,
    ]);

    $visibleBook = Book::factory()->create([
        'category_id' => $visibleCategory->id,
        'publisher' => 'NXB Dang Hien',
        'is_active' => true,
    ]);

    $response = $this->get(route('books.index'));

    $response->assertOk();

    $books = $response->viewData('books');

    expect($books->pluck('id')->all())
        ->toContain($visibleBook->id)
        ->not->toContain($hiddenBook->id);

    expect($response->viewData('categories')->pluck('id')->all())
        ->not->toContain($hiddenCategory->id);

    expect($response->viewData('publishers')->all())
        ->not->toContain($hiddenBook->publisher);

    foreach ([
        ['q' => $hiddenBook->title],
        ['category' => $hiddenCategory->slug],
    ] as $filters) {
        $filtered = $this->get(route('books.index', $filters));

        $filtered->assertOk();

        expect($filtered->viewData('books')->total())->toBe(0);
    }

    $this->get(route('books.show', $hiddenBook->slug))
        ->assertNotFound();

    $this->get(route('books.show', $visibleBook->slug))
        ->assertOk();
});

test('catalog hiển thị ảnh bìa từ disk public', function () {
    Storage::fake('public');

    $path = UploadedFile::fake()
        ->image('cover.jpg')
        ->store('books', 'public');

    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'image' => $path,
    ]);

    $url = Storage::disk('public')->url($path);

    $this->get(route('books.index'))
        ->assertOk()
        ->assertSee($url);

    $this->get(route('books.show', $book->slug))
        ->assertOk()
        ->assertSee($url);
});

test('catalog dùng ảnh mặc định khi file ảnh bìa bị thiếu', function () {
    Storage::fake('public');

    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'slug' => 'sach-kiem-thu-khong-co-anh-demo',
        'image' => 'books/missing-cover.jpg',
    ]);

    $this->get(route('books.show', $book->slug))
        ->assertOk()
        ->assertSee(asset('images/book-placeholder.svg'));
});

test('bán chạy cộng số lượng và không tính đơn đã hủy', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $attributes = [
        'category_id' => $category->id,
        'is_active' => true,
        'price' => 100000,
        'stock' => 200,
    ];

    $bestSeller = Book::factory()->create($attributes);
    $secondBook = Book::factory()->create($attributes);
    $unsoldBook = Book::factory()->create($attributes);

    $purchases = [
        [$bestSeller, 'completed', 4],
        [$bestSeller, 'pending', 3],
        [$secondBook, 'completed', 5],
        [$secondBook, 'cancelled', 100],
    ];

    foreach ($purchases as [$book, $status, $quantity]) {
        $subtotal = $book->price * $quantity;

        $order = Order::create([
            'user_id' => $user->id,
            'recipient_name' => 'Khách kiểm thử',
            'phone' => '0912345678',
            'shipping_address' => 'Địa chỉ kiểm thử',
            'subtotal' => $subtotal,
            'shipping_fee' => 0,
            'total' => $subtotal,
            'payment_method' => 'cod',
            'payment_status' => $status === 'completed' ? 'paid' : 'unpaid',
            'status' => $status,
        ]);

        $cover = $book->covers()->firstOrFail();

        $order->items()->create([
            'book_id' => $book->id,
            'book_cover_id' => $cover->id,
            'book_title' => $book->title,
            'cover_type' => $cover->cover_type,
            'unit_price' => $cover->price,
            'quantity' => $quantity,
        ]);
    }

    $response = $this->get(route('books.index', [
        'sort' => 'bestseller',
    ]));

    $response->assertOk();

    $books = $response->viewData('books');

    expect($books->pluck('id')->all())->toBe([
        $bestSeller->id,
        $secondBook->id,
        $unsoldBook->id,
    ]);

    expect($books->pluck('sold')->map(
        fn ($quantity) => (int) $quantity
    )->all())->toBe([7, 5, 0]);
});

test('danh sách sách nạp sẵn biến thể và sắp xếp giá theo biến thể thấp nhất', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách giá thấp nhất 90k',
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $bookA->id,
        'price' => 90000,
        'stock' => 10,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $bookA->id,
        'price' => 250000,
        'stock' => 5,
    ]);

    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách giá thấp nhất 120k',
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $bookB->id,
        'price' => 120000,
        'stock' => 10,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $bookB->id,
        'price' => 180000,
        'stock' => 5,
    ]);

    $ascBooks = $this->get(route('books.index', ['sort' => 'price_asc']))->viewData('books');

    expect($ascBooks->pluck('id')->all())->toBe([$bookA->id, $bookB->id])
        ->and($ascBooks->every(fn (Book $item): bool => $item->relationLoaded('covers')))->toBeTrue();

    $descBooks = $this->get(route('books.index', ['sort' => 'price_desc']))->viewData('books');

    expect($descBooks->pluck('id')->all())->toBe([$bookB->id, $bookA->id]);
});

test('trang chi tiết hiển thị đầy đủ danh sách loại bìa và khoảng giá cho sách nhiều biến thể', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'slug' => 'sach-nhieu-bien-the-chi-tiet',
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 85000,
        'stock' => 10,
    ]);
    BookCover::factory()->hardcover()->outOfStock()->create([
        'book_id' => $book->id,
        'price' => 140000,
    ]);

    $response = $this->get(route('books.show', $book->slug));

    $response->assertOk()
        ->assertSeeLivewire(PurchaseBox::class)
        ->assertSee('85.000 đ - 140.000 đ')
        ->assertSee('Bìa mềm')
        ->assertSee('Bìa cứng')
        ->assertSee('(Hết hàng)');

    expect($response->viewData('book')->relationLoaded('covers'))->toBeTrue();
});

test('bán chạy cộng dồn số lượng qua nhiều loại bìa của cùng một sách và bỏ qua đơn đã hủy', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);

    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $bookAPaperback = BookCover::factory()->paperback()->create([
        'book_id' => $bookA->id,
        'price' => 90000,
        'stock' => 30,
    ]);
    $bookAHardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $bookA->id,
        'price' => 150000,
        'stock' => 30,
    ]);

    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $bookBPaperback = BookCover::factory()->paperback()->create([
        'book_id' => $bookB->id,
        'price' => 100000,
        'stock' => 30,
    ]);
    $bookBHardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $bookB->id,
        'price' => 170000,
        'stock' => 80,
    ]);

    $purchases = [
        [$bookA, $bookAPaperback, 'completed', 2],
        [$bookA, $bookAHardcover, 'pending', 4],
        [$bookB, $bookBPaperback, 'completed', 5],
        [$bookB, $bookBHardcover, 'cancelled', 50],
    ];

    foreach ($purchases as [$book, $cover, $status, $quantity]) {
        $subtotal = $cover->price * $quantity;

        $order = Order::create([
            'user_id' => $user->id,
            'recipient_name' => 'Khách kiểm thử',
            'phone' => '0912345678',
            'shipping_address' => 'Địa chỉ kiểm thử',
            'subtotal' => $subtotal,
            'shipping_fee' => 0,
            'total' => $subtotal,
            'payment_method' => 'cod',
            'payment_status' => $status === 'completed' ? 'paid' : 'unpaid',
            'status' => $status,
        ]);

        $order->items()->create([
            'book_id' => $book->id,
            'book_cover_id' => $cover->id,
            'book_title' => $book->title,
            'cover_type' => $cover->cover_type,
            'unit_price' => $cover->price,
            'quantity' => $quantity,
        ]);
    }

    $response = $this->get(route('books.index', ['sort' => 'bestseller']));

    $response->assertOk();

    $books = $response->viewData('books');

    expect($books->pluck('id')->all())->toBe([$bookA->id, $bookB->id])
        ->and($books->pluck('sold')->map(fn ($quantity) => (int) $quantity)->all())->toBe([6, 5]);
});

test('thẻ sách trên trang danh sách hiển thị điểm đánh giá trung bình và số lượt', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $ratedBook = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Sách Có Đánh Giá',
        'is_active' => true,
    ]);
    $unratedBook = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Sách Chưa Đánh Giá',
        'is_active' => true,
    ]);

    BookRating::factory()->create(['book_id' => $ratedBook->id, 'rating' => 5]);
    BookRating::factory()->create(['book_id' => $ratedBook->id, 'rating' => 4]);

    $response = $this->get(route('books.index'));

    $response->assertOk()
        ->assertSee('4.5')
        ->assertSee('(2)')
        ->assertSee('Chưa có đánh giá');

    $books = $response->viewData('books');
    expect($books->firstWhere('id', $ratedBook->id)->averageRating())->toBe(4.5)
        ->and($books->firstWhere('id', $unratedBook->id)->ratingsCount())->toBe(0);
});

test('sắp xếp theo đánh giá cao nhất ưu tiên điểm trung bình rồi tới số lượt đánh giá', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $topSingle = Book::factory()->create(['category_id' => $category->id, 'title' => 'Sách 5 sao 1 lượt']);
    $topPopular = Book::factory()->create(['category_id' => $category->id, 'title' => 'Sách 5 sao 2 lượt']);
    $midRated = Book::factory()->create(['category_id' => $category->id, 'title' => 'Sách 3 sao']);
    $unrated = Book::factory()->create(['category_id' => $category->id, 'title' => 'Sách chưa đánh giá']);

    BookRating::factory()->create(['book_id' => $topSingle->id, 'rating' => 5]);
    BookRating::factory()->count(2)->create(['book_id' => $topPopular->id, 'rating' => 5]);
    BookRating::factory()->create(['book_id' => $midRated->id, 'rating' => 3]);

    $books = $this->get(route('books.index', ['sort' => 'rating_desc']))->viewData('books');

    expect($books->pluck('id')->all())->toBe([
        $topPopular->id,
        $topSingle->id,
        $midRated->id,
        $unrated->id,
    ]);
});

test('lọc theo mức đánh giá tối thiểu kết hợp bộ lọc khác và hiển thị chip bộ lọc', function () {
    $category = Category::factory()->create(['is_active' => true, 'slug' => 'ky-nang']);
    $highRated = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Sách 4.5 sao',
        'is_active' => true,
    ]);
    $lowRated = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Sách 2 sao',
        'is_active' => true,
    ]);
    $unrated = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Sách không sao',
        'is_active' => true,
    ]);

    BookRating::factory()->create(['book_id' => $highRated->id, 'rating' => 5]);
    BookRating::factory()->create(['book_id' => $highRated->id, 'rating' => 4]);
    BookRating::factory()->create(['book_id' => $lowRated->id, 'rating' => 2]);

    $response = $this->get(route('books.index', [
        'category' => 'ky-nang',
        'min_rating' => 4,
    ]));

    $response->assertOk()
        ->assertSee('Đang lọc:')
        ->assertSee('Từ 4 sao');

    $books = $response->viewData('books');
    expect($books->pluck('id')->all())->toBe([$highRated->id])
        ->and($books->pluck('id')->all())->not->toContain($lowRated->id, $unrated->id);

    $this->get(route('books.index', ['min_rating' => 6]))
        ->assertRedirect(route('books.index'))
        ->assertSessionHasErrors('min_rating');
});

test('trang chi tiết sách hiển thị RatingBox, thẻ canonical và sách cùng danh mục đang hoạt động', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $otherCategory = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->create([
        'category_id' => $category->id,
        'slug' => 'sach-chinh-chi-tiet',
        'title' => 'Sách Chính Chi Tiết',
        'is_active' => true,
    ]);
    $relatedVisible = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Sách Liên Quan Hợp Lệ',
        'is_active' => true,
    ]);
    $relatedHidden = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Sách Liên Quan Bị Ẩn',
        'is_active' => false,
    ]);
    $otherCategoryBook = Book::factory()->create([
        'category_id' => $otherCategory->id,
        'title' => 'Sách Danh Mục Khác',
        'is_active' => true,
    ]);

    BookRating::factory()->create(['book_id' => $book->id, 'rating' => 5, 'comment' => 'Rất tốt']);

    $response = $this->get(route('books.show', $book->slug));

    $response->assertOk()
        ->assertSeeLivewire(RatingBox::class)
        ->assertSee('<link rel="canonical" href="'.route('books.show', $book->slug).'">', false)
        ->assertSee('Xem đánh giá')
        ->assertSee('Sách cùng danh mục')
        ->assertSee($relatedVisible->title)
        ->assertDontSee($relatedHidden->title)
        ->assertDontSee($otherCategoryBook->title);

    expect($response->viewData('relatedBooks')->pluck('id')->all())->toBe([$relatedVisible->id]);
});

test('chuyển sang tiếng Anh hiển thị đầy đủ bản dịch trên trang danh sách và chi tiết sách', function () {
    $category = Category::factory()->create(['is_active' => true, 'name' => 'Software Engineering']);
    $book = Book::factory()->create([
        'category_id' => $category->id,
        'slug' => 'english-locale-book',
        'title' => 'Clean Architecture',
        'is_active' => true,
    ]);
    Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Domain Driven Design',
        'is_active' => true,
    ]);

    $this->get(route('locale.switch', 'en'));

    $this->get(route('books.index'))
        ->assertOk()
        ->assertSee('All books')
        ->assertSee('Highest rated')
        ->assertSee('Clear filters');

    $this->get(route('books.show', $book->slug))
        ->assertOk()
        ->assertSee('Customer ratings')
        ->assertSee('Related books')
        ->assertSee('Add to cart');
});
