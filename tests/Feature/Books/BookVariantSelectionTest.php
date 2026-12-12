<?php

use App\Livewire\Books\PurchaseBox;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Support\Facades\Session;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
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
        ->assertSee('Đã thêm sách vào giỏ hàng.')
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

test('thẻ sách nhiều biến thể cùng giá chỉ hiện một mức giá kèm danh sách loại bìa', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $samePriceBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách hai bìa đồng giá',
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $samePriceBook->id,
        'price' => 100000,
        'stock' => 6,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $samePriceBook->id,
        'price' => 100000,
        'stock' => 4,
    ]);

    $this->get(route('books.index'))
        ->assertOk()
        ->assertSee('100.000 đ')
        ->assertSee('Bìa mềm, Bìa cứng')
        ->assertDontSee('100.000 đ - 100.000 đ');
});

test('thẻ sách hiển thị nhãn hết hàng dựa trên tổng tồn kho các biến thể', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $partiallyAvailable = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách còn bìa mềm hết bìa cứng',
        'slug' => 'sach-con-bia-mem',
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $partiallyAvailable->id,
        'price' => 88000,
        'stock' => 5,
    ]);
    BookCover::factory()->hardcover()->outOfStock()->create([
        'book_id' => $partiallyAvailable->id,
        'price' => 145000,
    ]);

    $this->get(route('books.index', ['q' => 'Sách còn bìa mềm']))
        ->assertOk()
        ->assertSee('88.000 đ - 145.000 đ')
        ->assertDontSee('Hết hàng');

    $allOutOfStock = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Sách hết sạch mọi bìa',
        'slug' => 'sach-het-sach-moi-bia',
    ]);
    BookCover::factory()->paperback()->outOfStock()->create([
        'book_id' => $allOutOfStock->id,
        'price' => 88000,
    ]);
    BookCover::factory()->hardcover()->outOfStock()->create([
        'book_id' => $allOutOfStock->id,
        'price' => 145000,
    ]);

    $this->get(route('books.index', ['q' => 'Sách hết sạch mọi bìa']))
        ->assertOk()
        ->assertSee('Hết hàng')
        ->assertSee('88.000 đ - 145.000 đ');
});

test('bảng thông số loại bìa ở trang chi tiết hiển thị đúng và đồng bộ khi chọn biến thể', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $singleCoverBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'slug' => 'sach-mot-bia-cung',
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $singleCoverBook->id,
        'price' => 190000,
        'stock' => 8,
    ]);

    $this->get(route('books.show', $singleCoverBook->slug))
        ->assertOk()
        ->assertSee('data-book-cover-spec', false)
        ->assertSee('>Bìa cứng</dd>', false)
        ->assertDontSee('Bìa mềm, Bìa cứng');

    $multiCoverBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'slug' => 'sach-hai-loai-bia-thong-so',
    ]);
    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $multiCoverBook->id,
        'price' => 90000,
        'stock' => 10,
    ]);
    $hardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $multiCoverBook->id,
        'price' => 160000,
        'stock' => 5,
    ]);

    $this->get(route('books.show', $multiCoverBook->slug))
        ->assertOk()
        ->assertSee('data-book-cover-spec', false)
        ->assertSee('book-cover-selection-changed', false)
        ->assertSee('>Bìa mềm, Bìa cứng</dd>', false);

    $component = Livewire::test(PurchaseBox::class, ['book' => $multiCoverBook->fresh('covers')])
        ->call('selectCover', $hardcover->id)
        ->assertDispatched('book-cover-selection-changed', bookId: $multiCoverBook->id, label: 'Bìa cứng')
        ->call('selectCover', $paperback->id)
        ->assertDispatched('book-cover-selection-changed', bookId: $multiCoverBook->id, label: 'Bìa mềm');

    $paperback->delete();

    $component->call('refreshStock')
        ->assertSet('selectedCoverId', null)
        ->assertDispatched('book-cover-selection-changed', bookId: $multiCoverBook->id, label: null);
});

/**
 * Kiểm tra trạng thái khóa của ô số lượng và nút thêm vào giỏ trong HTML.
 */
function assertPurchaseControlsState(string $html, bool $expectedDisabled): void
{
    preg_match('/<input\b[^>]*\bid="quantity"[^>]*>/s', $html, $quantityTag);
    preg_match('/<button\b[^>]*\bwire:click="addToCart"[^>]*>/s', $html, $buttonTag);

    expect($quantityTag)->toHaveCount(1)
        ->and($buttonTag)->toHaveCount(1);

    if ($expectedDisabled) {
        expect($quantityTag[0])->toMatch('/\sdisabled(?:\s|>|=)/')
            ->and($buttonTag[0])->toMatch('/\sdisabled(?:\s|>|=)/');

        return;
    }

    expect($quantityTag[0])->not->toMatch('/\sdisabled(?:\s|>|=)/')
        ->and($buttonTag[0])->not->toMatch('/\sdisabled(?:\s|>|=)/');
}

test('trang chi tiết hiển thị nút chọn loại bìa, polling thời gian thực và khóa mua khi chưa chọn hoặc hết sạch bìa', function () {
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'slug' => 'sach-hien-thi-chon-bia',
        'is_active' => true,
    ]);
    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 88000,
        'stock' => 10,
    ]);
    $hardcover = BookCover::factory()->hardcover()->outOfStock()->create([
        'book_id' => $book->id,
        'price' => 145000,
    ]);

    $response = $this->get(route('books.show', $book->slug));

    $response->assertOk()
        ->assertSeeLivewire(PurchaseBox::class)
        ->assertSeeHtml('wire:poll.visible.10s="refreshStock"')
        ->assertSeeHtml('wire:click="selectCover('.$paperback->id.')"')
        ->assertSeeHtml('wire:click="selectCover('.$hardcover->id.')"')
        ->assertSee('(Hết hàng)');

    assertPurchaseControlsState((string) $response->getContent(), true);

    // Kiểm tra sách có nhiều loại bìa nhưng tất cả đều hết hàng
    $soldOutBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'slug' => 'sach-het-sach-bien-the',
        'is_active' => true,
    ]);
    BookCover::factory()->paperback()->outOfStock()->create([
        'book_id' => $soldOutBook->id,
        'price' => 80000,
    ]);
    BookCover::factory()->hardcover()->outOfStock()->create([
        'book_id' => $soldOutBook->id,
        'price' => 140000,
    ]);

    $soldOutResponse = $this->get(route('books.show', $soldOutBook->slug));

    $soldOutResponse->assertOk()
        ->assertSee('Hết hàng')
        ->assertDontSee('Chọn loại bìa để xem giá và tồn kho');

    assertPurchaseControlsState((string) $soldOutResponse->getContent(), true);
});

test('đổi biến thể cập nhật thuộc tính max, trạng thái nút mua và chuẩn hóa số lượng theo BR-04', function () {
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

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->call('selectCover', $paperback->id)
        ->assertSeeHtml('max="15"')
        ->assertSeeHtml('aria-pressed="true"');

    assertPurchaseControlsState($component->html(true), false);

    // Kiểm tra chuẩn hóa khi nhập số lượng không hợp lệ
    $component->set('quantity', 0)
        ->assertSet('quantity', 1)
        ->set('quantity', -5)
        ->assertSet('quantity', 1)
        ->set('quantity', 'abc')
        ->assertSet('quantity', 1);

    // Nhập vượt tồn kho sẽ tự hạ về mức tối đa của biến thể
    $component->set('quantity', 20)
        ->assertSet('quantity', 15)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa này chỉ còn 15 cuốn. Số lượng đã được điều chỉnh.');

    // Chuyển sang bìa cứng tồn ít sẽ cập nhật max và hạ số lượng theo tồn mới
    $component->call('selectCover', $hardcover->id)
        ->assertSeeHtml('max="3"')
        ->assertSet('quantity', 3)
        ->assertSee('Chỉ còn 3 cuốn');

    // Khi biến thể hết hàng trong DB thì khóa ô nhập và nút thêm vào giỏ
    $hardcover->update(['stock' => 0]);

    $component->call('selectCover', $hardcover->id)
        ->assertSet('availability.stock', 0)
        ->assertSet('quantity', 1)
        ->call('addToCart')
        ->assertNotDispatched('book-variant-selected');

    assertPurchaseControlsState($component->html(true), true);
});

test('kịch bản thời gian thực đa biến thể cập nhật giá, điều chỉnh số lượng và cho phép mua biến thể còn hàng', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);

    $paperback = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 90000,
        'stock' => 10,
    ]);
    $hardcover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 150000,
        'stock' => 5,
    ]);

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->call('selectCover', $hardcover->id)
        ->set('quantity', 4);

    // Cập nhật trực tiếp giá và tồn kho trong DB trước khi khách bấm thêm vào giỏ
    $hardcover->update([
        'price' => 165000,
        'stock' => 2,
    ]);

    $component->call('addToCart')
        ->assertNotDispatched('book-variant-selected')
        ->assertSet('availability.price', 165000)
        ->assertSee('165.000 đ')
        ->assertSet('quantity', 2)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa này chỉ còn 2 cuốn. Số lượng đã được điều chỉnh.');

    // Bấm thêm vào giỏ lại với số lượng đã điều chỉnh theo tồn kho thực tế
    $component->call('addToCart')
        ->assertSet('noticeType', 'success')
        ->assertDispatched('book-variant-selected', bookId: $book->id, bookCoverId: $hardcover->id, quantity: 2);

    // Bìa cứng hết hàng ngay sau đó nhưng khách vẫn mua được bìa mềm còn hàng
    $hardcover->update(['stock' => 0]);

    $component->call('refreshStock')
        ->assertSet('availability.status', 'out_of_stock')
        ->assertSee('Loại bìa này hiện đã hết hàng.')
        ->call('selectCover', $paperback->id)
        ->set('quantity', 3)
        ->call('addToCart')
        ->assertSet('noticeType', 'success')
        ->assertDispatched('book-variant-selected', bookId: $book->id, bookCoverId: $paperback->id, quantity: 3);
});

test('chặn biến thể không tồn tại, bảo vệ thuộc tính khóa và đồng bộ khi ẩn hoặc khôi phục sách và danh mục', function () {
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

    $otherBook = Book::factory()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $otherCover = $otherBook->covers()->firstOrFail();

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->call('selectCover', 999999)
        ->assertSet('selectedCoverId', null)
        ->assertSet('noticeType', 'error')
        ->assertSee('Biến thể loại bìa không hợp lệ.');

    // Không cho phép gán trực tiếp các thuộc tính đã khóa từ phía client
    expect(fn () => $component->set('selectedCoverId', $otherCover->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    expect(fn () => $component->set('bookId', $otherBook->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    // Ẩn danh mục khi đã chọn biến thể rồi khôi phục lại
    $component->call('selectCover', $paperback->id)
        ->assertSet('isBookVisible', true);

    $category->update(['is_active' => false]);

    $component->call('refreshStock')
        ->assertSet('isBookVisible', false)
        ->assertSet('noticeType', 'error')
        ->call('addToCart')
        ->assertNotDispatched('book-variant-selected');

    $category->update(['is_active' => true]);

    $component->call('refreshStock')
        ->assertSet('isBookVisible', true)
        ->assertSet('notice', null);

    // Ẩn sách khi khách chưa chọn biến thể rồi khôi phục lại
    $unselectedComponent = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')]);

    $book->update(['is_active' => false]);

    $unselectedComponent->call('refreshStock')
        ->assertSet('isBookVisible', false)
        ->assertSet('noticeType', 'error')
        ->assertSee('Sản phẩm hiện không khả dụng.');

    $book->update(['is_active' => true]);

    $unselectedComponent->call('refreshStock')
        ->assertSet('isBookVisible', true)
        ->assertSet('notice', null);

    // Ẩn sách ngay trước thời điểm khách bấm chọn một biến thể
    $book->update(['is_active' => false]);

    $unselectedComponent->call('selectCover', $paperback->id)
        ->assertSet('isBookVisible', false)
        ->assertSet('noticeType', 'error')
        ->assertSee('Sản phẩm hiện không khả dụng.');

    assertPurchaseControlsState($unselectedComponent->html(true), true);
});

test('nút tăng giảm số lượng hoạt động đúng, dừng ở 1 và giới hạn theo tồn kho thực tế', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $cover = BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 100000,
        'stock' => 4,
    ]);

    $component = Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->assertSeeHtml('wire:click="decrementQuantity"')
        ->assertSeeHtml('wire:click="incrementQuantity"')
        ->assertSet('quantity', 1);

    // Giảm khi đang là 1 vẫn giữ nguyên 1
    $component->call('decrementQuantity')
        ->assertSet('quantity', 1);

    // Tăng dần rồi giảm lại
    $component->call('incrementQuantity')
        ->assertSet('quantity', 2)
        ->call('incrementQuantity')
        ->assertSet('quantity', 3)
        ->call('decrementQuantity')
        ->assertSet('quantity', 2);

    // Tồn kho thực tế giảm xuống 2 ngay trước khi bấm tăng
    $cover->update(['stock' => 2]);

    $component->call('incrementQuantity')
        ->assertSet('quantity', 2)
        ->assertSet('noticeType', 'warning')
        ->assertSee('Loại bìa này chỉ còn 2 cuốn. Số lượng đã được điều chỉnh.');
});

test('cho phép xóa trống ô số lượng khi đang nhập và tự chuẩn hóa về 1 khi rời khỏi ô', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $book->id,
        'price' => 100000,
        'stock' => 5,
    ]);

    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->assertSeeHtml('wire:blur="normalizeQuantityInput"')
        ->set('quantity', '')
        ->assertSet('quantity', '')
        ->call('normalizeQuantityInput')
        ->assertSet('quantity', 1);
});

test('nút mua ngay thêm đúng số lượng bìa đã chọn vào giỏ và chuyển thẳng tới trang giỏ hàng cho khách và thành viên', function (): void {
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
        'title' => 'Đắc Nhân Tâm Mua Ngay',
        'slug' => 'dac-nhan-tam-mua-ngay',
    ]);

    $cover = BookCover::factory()->hardcover()->create([
        'book_id' => $book->id,
        'price' => 145000,
        'stock' => 6,
    ]);

    $this->get(route('books.show', $book->slug))
        ->assertOk()
        ->assertSee('Mua ngay')
        ->assertSee('wire:click="buyNow"', false);

    // Khách vãng lai
    Livewire::test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->set('quantity', 2)
        ->call('buyNow')
        ->assertDispatched('book-variant-selected', bookId: $book->id, bookCoverId: $cover->id, quantity: 2)
        ->assertDispatched('cart-updated', totalQuantity: 2)
        ->assertRedirect(route('checkout.index'));

    $guestCart = app(CartService::class)->getCart();
    expect($guestCart['items'])->toHaveCount(1)
        ->and($guestCart['items'][0]['book_cover_id'])->toBe($cover->id)
        ->and($guestCart['items'][0]['quantity'])->toBe(2);

    // Tài khoản đã đăng nhập
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(PurchaseBox::class, ['book' => $book->fresh('covers')])
        ->set('quantity', 3)
        ->call('buyNow')
        ->assertDispatched('book-variant-selected', bookId: $book->id, bookCoverId: $cover->id, quantity: 3)
        ->assertDispatched('cart-updated', totalQuantity: 3)
        ->assertRedirect(route('checkout.index'));

    $userCart = app(CartService::class)->getCart($user);
    expect($userCart['items'])->toHaveCount(1)
        ->and($userCart['items'][0]['book_cover_id'])->toBe($cover->id)
        ->and($userCart['items'][0]['quantity'])->toBe(3);
});

test('nút mua ngay chặn chuyển hướng và giữ nguyên giỏ khi chưa chọn bìa, hết hàng hoặc sách bị ẩn', function (): void {
    $category = Category::factory()->create(['is_active' => true]);

    $multiCoverBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    BookCover::factory()->paperback()->create([
        'book_id' => $multiCoverBook->id,
        'price' => 90000,
        'stock' => 5,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $multiCoverBook->id,
        'price' => 120000,
        'stock' => 4,
    ]);

    Livewire::test(PurchaseBox::class, ['book' => $multiCoverBook->fresh('covers')])
        ->call('buyNow')
        ->assertNoRedirect()
        ->assertSet('noticeType', 'warning')
        ->assertSet('notice', __('Please choose a cover type before adding to cart.'));

    expect(app(CartService::class)->getCart()['items'])->toHaveCount(0);

    $outOfStockBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $emptyCover = BookCover::factory()->paperback()->create([
        'book_id' => $outOfStockBook->id,
        'price' => 85000,
        'stock' => 2,
    ]);

    $component = Livewire::test(PurchaseBox::class, ['book' => $outOfStockBook->fresh('covers')]);
    $emptyCover->update(['stock' => 0]);

    $component
        ->call('buyNow')
        ->assertNoRedirect()
        ->assertSet('noticeType', 'warning');

    expect(app(CartService::class)->getCart()['items'])->toHaveCount(0);

    $hiddenBook = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    BookCover::factory()->hardcover()->create([
        'book_id' => $hiddenBook->id,
        'price' => 110000,
        'stock' => 3,
    ]);

    $hiddenComponent = Livewire::test(PurchaseBox::class, ['book' => $hiddenBook->fresh('covers')]);
    $hiddenBook->update(['is_active' => false]);

    $hiddenComponent
        ->call('buyNow')
        ->assertNoRedirect()
        ->assertSet('noticeType', 'error')
        ->assertSet('notice', __('This product is currently unavailable.'));

    expect(app(CartService::class)->getCart()['items'])->toHaveCount(0);
});

test('nút mua ngay khi đã đăng nhập chỉ chọn sách vừa bấm để thanh toán và giữ nguyên sách khác trong giỏ', function (): void {
    $category = Category::factory()->create(['is_active' => true]);

    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Clean Code Old Cart',
        'is_active' => true,
    ]);
    $coverA = BookCover::factory()->paperback()->create([
        'book_id' => $bookA->id,
        'price' => 110000,
        'stock' => 5,
    ]);

    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Domain Driven Design Buy Now',
        'is_active' => true,
    ]);
    $coverB = BookCover::factory()->hardcover()->create([
        'book_id' => $bookB->id,
        'price' => 220000,
        'stock' => 6,
    ]);

    $user = User::factory()->create();
    $cartService = app(CartService::class);

    $this->actingAs($user);
    $cartService->addItem($coverA->id, 1, $user);

    Livewire::actingAs($user)
        ->test(PurchaseBox::class, ['book' => $bookB->fresh('covers')])
        ->set('quantity', 2)
        ->call('buyNow')
        ->assertRedirect(route('checkout.index'));

    expect($cartService->getSelectedCoverIds($user))->toBe([$coverB->id])
        ->and($cartService->getUnselectedCoverIds())->toContain($coverA->id)
        ->and($cartService->getCart($user)['items'])->toHaveCount(2);

    $this->actingAs($user)
        ->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('Domain Driven Design Buy Now')
        ->assertSee('name="selected_cover_ids[]" value="'.$coverB->id.'"', false)
        ->assertDontSee('name="selected_cover_ids[]" value="'.$coverA->id.'"', false);
});

test('khách vãng lai bấm mua ngay sau khi đăng nhập chỉ thanh toán đúng sách vừa chọn dù tài khoản đã có sẵn sách khác', function (): void {
    $category = Category::factory()->create(['is_active' => true]);

    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Existing DB Cart Book',
        'is_active' => true,
    ]);
    $coverA = BookCover::factory()->paperback()->create([
        'book_id' => $bookA->id,
        'price' => 95000,
        'stock' => 5,
    ]);

    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Guest Instant Buy Book',
        'is_active' => true,
    ]);
    $coverB = BookCover::factory()->hardcover()->create([
        'book_id' => $bookB->id,
        'price' => 180000,
        'stock' => 5,
    ]);

    $user = User::factory()->create();
    $cartService = app(CartService::class);
    $cartService->addItem($coverA->id, 1, $user);

    Livewire::test(PurchaseBox::class, ['book' => $bookB->fresh('covers')])
        ->set('quantity', 1)
        ->call('buyNow')
        ->assertRedirect(route('checkout.index'));

    expect(Session::get(CartService::BUY_NOW_COVER_SESSION_KEY))->toBe($coverB->id);

    $this->get(route('checkout.index'))
        ->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('checkout.index'));

    expect(Session::has(CartService::BUY_NOW_COVER_SESSION_KEY))->toBeFalse()
        ->and($cartService->getSelectedCoverIds($user))->toBe([$coverB->id])
        ->and($cartService->getCart($user)['items'])->toHaveCount(2);

    $this->get(route('checkout.index'))
        ->assertOk()
        ->assertSee('Guest Instant Buy Book')
        ->assertSee('name="selected_cover_ids[]" value="'.$coverB->id.'"', false)
        ->assertDontSee('name="selected_cover_ids[]" value="'.$coverA->id.'"', false);
});

test('thêm giỏ thường hoặc đổi lựa chọn giỏ hàng sẽ xóa cờ mua ngay tạm của khách vãng lai', function (): void {
    $category = Category::factory()->create(['is_active' => true]);

    $bookA = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $coverA = BookCover::factory()->paperback()->create([
        'book_id' => $bookA->id,
        'price' => 100000,
        'stock' => 5,
    ]);

    $bookB = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $coverB = BookCover::factory()->paperback()->create([
        'book_id' => $bookB->id,
        'price' => 120000,
        'stock' => 5,
    ]);

    $bookC = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'is_active' => true,
    ]);
    $coverC = BookCover::factory()->paperback()->create([
        'book_id' => $bookC->id,
        'price' => 140000,
        'stock' => 5,
    ]);

    $user = User::factory()->create();
    $cartService = app(CartService::class);
    $cartService->addItem($coverA->id, 1, $user);

    Livewire::test(PurchaseBox::class, ['book' => $bookB->fresh('covers')])
        ->call('buyNow')
        ->assertRedirect(route('checkout.index'));

    expect(Session::get(CartService::BUY_NOW_COVER_SESSION_KEY))->toBe($coverB->id);

    Livewire::test(PurchaseBox::class, ['book' => $bookC->fresh('covers')])
        ->call('addToCart');

    expect(Session::has(CartService::BUY_NOW_COVER_SESSION_KEY))->toBeFalse();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    expect($cartService->getSelectedCoverIds($user))->toContain($coverA->id, $coverB->id, $coverC->id);
});
