<?php

use App\Livewire\Books\PurchaseBox;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use Livewire\Livewire;

test('sách một loại bìa tự chọn sẵn và hiển thị đúng giá cùng trạng thái tồn kho', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $inStockBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'slug' => 'sach-mot-bia-con-hang',
        'is_active' => true,
    ]);
    $inStockCover = BookCover::factory()->paperback()->create([
        'book_id' => $inStockBook->id,
        'price' => 120000,
        'stock' => 12,
    ]);

    Livewire::test(PurchaseBox::class, ['book' => $inStockBook->fresh('covers')])
        ->assertSet('selectedCoverId', $inStockCover->id)
        ->assertSet('availability.price', 120000)
        ->assertSet('availability.status', 'in_stock')
        ->assertSee('120.000 đ')
        ->assertSee('Còn hàng');

    $lowStockBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'slug' => 'sach-mot-bia-sap-het',
        'is_active' => true,
    ]);
    BookCover::factory()->hardcover()->lowStock(4)->create([
        'book_id' => $lowStockBook->id,
        'price' => 210000,
    ]);

    Livewire::test(PurchaseBox::class, ['book' => $lowStockBook->fresh('covers')])
        ->assertSet('availability.status', 'low_stock')
        ->assertSee('210.000 đ')
        ->assertSee('Chỉ còn 4 cuốn');

    $outOfStockBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'slug' => 'sach-mot-bia-het-hang',
        'is_active' => true,
    ]);
    BookCover::factory()->paperback()->outOfStock()->create([
        'book_id' => $outOfStockBook->id,
        'price' => 95000,
    ]);

    Livewire::test(PurchaseBox::class, ['book' => $outOfStockBook->fresh('covers')])
        ->assertSet('availability.status', 'out_of_stock')
        ->assertSet('notice', null)
        ->assertSee('95.000 đ')
        ->assertSee('Hết hàng');
});

test('sách nhiều loại bìa hiển thị khoảng giá, không chọn sẵn và chặn thêm giỏ khi chưa chọn', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'slug' => 'sach-nhieu-loai-bia',
        'is_active' => true,
    ]);

    BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 88000,
        'stock' => 20,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 145000,
        'stock' => 0,
    ]);

    $this->get(route('books.show', $book->slug))
        ->assertOk()
        ->assertSeeLivewire(PurchaseBox::class)
        ->assertSee('88.000 đ - 145.000 đ')
        ->assertSee('Bìa mềm')
        ->assertSee('Bìa cứng')
        ->assertSee('Chọn loại bìa để xem giá và tồn kho');

    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->assertSet('selectedCoverId', null)
        ->call('addToCart')
        ->assertSet('noticeType', 'warning')
        ->assertSee('Vui lòng chọn loại bìa trước khi thêm vào giỏ.')
        ->assertNotDispatched('book-variant-selected');
});

test('chuyển đổi loại bìa cập nhật đúng giá, tồn kho và hạ số lượng khi tồn kho thấp hơn', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 100000,
        'stock' => 15,
    ]);
    $hardcover = BookCover::factory()->hardcover()->lowStock(3)->create([
        'book_id' => $book->id,
        'price' => 180000,
    ]);

    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->call('selectCover', $paperback->id)
        ->assertSet('selectedCoverId', $paperback->id)
        ->assertSet('availability.price', 100000)
        ->assertSet('availability.max_quantity', 15)
        ->assertSee('100.000 đ')
        ->assertSee('Còn hàng')
        ->set('quantity', 10)
        ->assertSet('quantity', 10)
        ->call('selectCover', $hardcover->id)
        ->assertSet('selectedCoverId', $hardcover->id)
        ->assertSet('availability.price', 180000)
        ->assertSet('availability.max_quantity', 3)
        ->assertSet('quantity', 3)
        ->assertSet('noticeType', 'warning')
        ->assertSee('180.000 đ')
        ->assertSee('Chỉ còn 3 cuốn')
        ->assertSee('Loại bìa này chỉ còn 3 cuốn. Số lượng đã được điều chỉnh.');

    // Kiểm tra khi chuyển sang loại bìa đã hết hàng
    $hardcover->update(['stock' => 0]);

    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->call('selectCover', $hardcover->id)
        ->assertSet('availability.stock', 0)
        ->assertSet('quantity', 1)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa này hiện đã hết hàng.');
});

test('kiểm tra tồn kho thời gian thực tự đồng bộ khi tồn kho thay đổi trong cơ sở dữ liệu', function () {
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

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->set('quantity', 6)
        ->assertSet('quantity', 6);

    // Tồn kho trong DB giảm xuống thấp hơn số lượng khách đang chọn
    $cover->update(['stock' => 4]);

    $component->call('refreshStock')
        ->assertSet('availability.stock', 4)
        ->assertSet('availability.status', 'low_stock')
        ->assertSet('quantity', 4)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Chỉ còn 4 cuốn')
        ->assertSee('Loại bìa này chỉ còn 4 cuốn. Số lượng đã được điều chỉnh.');

    // Tồn kho trong DB về 0 trong lúc khách đang xem trang
    $cover->update(['stock' => 0]);

    $component->call('refreshStock')
        ->assertSet('availability.stock', 0)
        ->assertSet('availability.status', 'out_of_stock')
        ->assertSet('quantity', 1)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Hết hàng')
        ->assertSee('Loại bìa này hiện đã hết hàng.');

    // Khi nhập thêm kho, trạng thái mua hàng được khôi phục
    $cover->update(['stock' => 8]);

    $component->call('refreshStock')
        ->assertSet('availability.stock', 8)
        ->assertSet('availability.available', true)
        ->assertSet('notice', null)
        ->assertSee('Còn hàng');
});

test('kiểm tra lại cơ sở dữ liệu ngay khi bấm thêm vào giỏ và chặn nếu không đủ tồn kho', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 90000,
        'stock' => 10,
    ]);

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->set('quantity', 5);

    // Tồn kho giảm xuống 2 ngay trước khi khách bấm thêm vào giỏ
    $cover->update(['stock' => 2]);

    $component->call('addToCart')
        ->assertNotDispatched('book-variant-selected')
        ->assertSet('quantity', 2)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa này chỉ còn 2 cuốn. Số lượng đã được điều chỉnh.');

    // Tồn kho hết hẳn ngay trước khi khách bấm thêm vào giỏ
    $cover->update(['stock' => 0]);

    $component->call('addToCart')
        ->assertNotDispatched('book-variant-selected')
        ->assertSet('quantity', 1)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa này hiện đã hết hàng.');
});

test('sách hoặc danh mục bị ẩn khiến component đánh dấu không khả dụng và chặn thêm vào giỏ', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 110000,
        'stock' => 10,
    ]);

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')]);

    // Admin ẩn sách khi khách đang mở trang
    $book->update(['is_active' => false]);

    $component->call('refreshStock')
        ->assertSet('isBookVisible', false)
        ->assertSet('availability.is_visible', false)
        ->assertSet('noticeType', 'error')
        ->assertSee('Sản phẩm hiện không khả dụng');

    $component->call('addToCart')
        ->assertNotDispatched('book-variant-selected');

    // Khôi phục sách nhưng ẩn danh mục khi khách chưa chọn loại bìa (sách 2 biến thể)
    $book->update(['is_active' => true]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 170000,
        'stock' => 5,
    ]);

    $multiCoverComponent = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')]);
    $category->update(['is_active' => false]);

    $multiCoverComponent->call('addToCart')
        ->assertSet('isBookVisible', false)
        ->assertSet('noticeType', 'error')
        ->assertSee('Sản phẩm hiện không khả dụng.')
        ->assertNotDispatched('book-variant-selected');
});

test('biến thể đang chọn bị xóa khỏi cơ sở dữ liệu được xử lý an toàn khi làm mới tồn kho', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 100000,
        'stock' => 10,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 150000,
        'stock' => 5,
    ]);

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->call('selectCover', $paperback->id)
        ->assertSet('selectedCoverId', $paperback->id);

    $paperback->delete();

    $component->call('refreshStock')
        ->assertSet('selectedCoverId', null)
        ->assertSet('availability', null)
        ->assertSet('quantity', 1)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa đã chọn không còn tồn tại. Vui lòng chọn lại.');
});

test('từ chối biến thể của sách khác và phát sự kiện khi dữ liệu hợp lệ', function () {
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
    BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 155000,
        'stock' => 5,
    ]);

    $otherBook = Book::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $otherCover = $otherBook->covers()->firstOrFail();

    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->call('selectCover', $otherCover->id)
        ->assertSet('selectedCoverId', null)
        ->assertSet('noticeType', 'error')
        ->assertSee('Biến thể loại bìa không hợp lệ.')
        ->call('selectCover', $paperback->id)
        ->set('quantity', 2)
        ->call('addToCart')
        ->assertSet('noticeType', 'success')
        ->assertSee('Đã xác nhận loại bìa và tồn kho hợp lệ.')
        ->assertDispatched('book-variant-selected', bookId: $book->id, bookCoverId: $paperback->id, quantity: 2);
});

test('thẻ sách ở danh sách hiển thị khoảng giá cho sách nhiều biến thể khác giá', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $multiPriceBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách có hai mức giá',
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $multiPriceBook->id,
        'price' => 88000,
        'stock' => 10,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $multiPriceBook->id,
        'price' => 145000,
        'stock' => 5,
    ]);

    $singlePriceBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách một mức giá',
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $singlePriceBook->id,
        'price' => 120000,
        'stock' => 10,
    ]);

    $this->get(route('books.index'))
        ->assertOk()
        ->assertSee('88.000 đ - 145.000 đ')
        ->assertSee('120.000 đ')
        ->assertDontSee('120.000 đ - 120.000 đ');
});
