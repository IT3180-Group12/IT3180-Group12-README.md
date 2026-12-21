<?php

use App\Livewire\Admin\Books\Index as AdminBooksIndex;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create([
        'name' => 'Quản trị viên',
        'email' => 'admin-books@bookstore.vn',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Khách hàng',
        'email' => 'customer-books@bookstore.vn',
        'role' => 'customer',
    ]);
});

test('guests and customers cannot access admin books page or Livewire component', function (): void {
    $this->get(route('admin.books.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($this->customer)
        ->get(route('admin.books.index'))
        ->assertForbidden();

    Livewire::actingAs($this->customer)
        ->test(AdminBooksIndex::class)
        ->assertForbidden();
});

test('admin sees books management UI without delete button and JSON endpoint remains backward-compatible', function (): void {
    $category = Category::factory()->create(['name' => 'Văn học', 'is_active' => true]);
    $book = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Dế Mèn Phiêu Lưu Ký',
        'author' => 'Tô Hoài',
        'publisher' => 'NXB Kim Đồng',
        'price' => 65000,
        'stock' => 12,
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.books.index'))
        ->assertOk()
        ->assertSee('Quản lý sách')
        ->assertSeeLivewire('admin.books.index')
        ->assertSee($book->title)
        ->assertDontSee('Xóa sách');

    $this->actingAs($this->admin)
        ->getJson(route('admin.books.index'))
        ->assertOk()
        ->assertJsonStructure(['status', 'data'])
        ->assertJsonPath('status', 'success');
});

test('admin can create a book with cover image and multiple cover variants', function (): void {
    Storage::fake('public');

    $category = Category::factory()->create(['name' => 'Kỹ năng sống', 'is_active' => true]);
    $image = UploadedFile::fake()->image('clean-code.jpg', 400, 600);

    Livewire::actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->call('openCreateModal')
        ->set('title', 'Clean Code Bản Việt')
        ->set('author', 'Robert C. Martin')
        ->set('category_id', (string) $category->id)
        ->set('publisher', 'NXB Dân Trí')
        ->set('publish_year', '2024')
        ->set('pages', '464')
        ->set('isbn', '978-0-13-235088-4')
        ->set('description', 'Sách kinh điển về lập trình sạch.')
        ->set('is_active', true)
        ->set('coverImage', $image)
        ->set('covers', [
            [
                'id' => null,
                'cover_type' => BookCover::COVER_PAPERBACK,
                'price' => 95000,
                'stock' => 12,
                'can_delete' => true,
            ],
            [
                'id' => null,
                'cover_type' => BookCover::COVER_HARDCOVER,
                'price' => 145000,
                'stock' => 4,
                'can_delete' => true,
            ],
        ])
        ->call('saveBook')
        ->assertHasNoErrors();

    /** @var Book $book */
    $book = Book::query()->where('title', 'Clean Code Bản Việt')->firstOrFail();

    expect($book->price)->toBe(95000)
        ->and($book->stock)->toBe(16)
        ->and($book->isbn)->toBe('9780132350884')
        ->and($book->image)->not->toBeNull()
        ->and($book->covers()->count())->toBe(2);

    Storage::disk('public')->assertExists((string) $book->image);
    $this->actingAsGuest();
    $this->get(route('books.show', $book->slug))
        ->assertOk()
        ->assertSee('Clean Code Bản Việt');
});

test('create book validates mandatory fields, image size, ISBN, and cover variants', function (): void {
    Storage::fake('public');
    $category = Category::factory()->create(['is_active' => true]);

    Livewire::actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->call('openCreateModal')
        ->set('title', '')
        ->set('author', '')
        ->set('category_id', '')
        ->set('publisher', '')
        ->set('pages', '0')
        ->set('isbn', 'abc-123')
        ->set('coverImage', UploadedFile::fake()->image('huge.jpg')->size(2500))
        ->set('covers', [
            [
                'id' => null,
                'cover_type' => BookCover::COVER_PAPERBACK,
                'price' => 0,
                'stock' => -1,
                'can_delete' => true,
            ],
            [
                'id' => null,
                'cover_type' => BookCover::COVER_PAPERBACK,
                'price' => 50000,
                'stock' => 5,
                'can_delete' => true,
            ],
        ])
        ->call('saveBook')
        ->assertHasErrors([
            'title',
            'author',
            'category_id',
            'publisher',
            'pages',
            'isbn',
            'coverImage',
            'covers.0.price',
            'covers.0.stock',
            'covers.1.cover_type',
        ]);

    expect(Book::query()->count())->toBe(0);
});

test('admin can edit book, toggle visibility, and cannot remove cover variant with stock history', function (): void {
    $category = Category::factory()->create(['is_active' => true]);

    /** @var Book $book */
    $book = Book::factory()->withoutDefaultCover()->create([
        'category_id' => $category->id,
        'title' => 'Nhà Giả Kim',
        'slug' => 'nha-gia-kim-admin-test',
        'price' => 80000,
        'stock' => 15,
        'cover_type' => BookCover::COVER_PAPERBACK,
        'is_active' => true,
    ]);

    $paperback = BookCover::query()->create([
        'book_id' => $book->id,
        'cover_type' => BookCover::COVER_PAPERBACK,
        'price' => 80000,
        'stock' => 10,
    ]);

    $hardcover = BookCover::query()->create([
        'book_id' => $book->id,
        'cover_type' => BookCover::COVER_HARDCOVER,
        'price' => 120000,
        'stock' => 5,
    ]);

    StockMovement::query()->create([
        'book_id' => $book->id,
        'book_cover_id' => $paperback->id,
        'user_id' => $this->admin->id,
        'type' => 'import',
        'quantity_change' => 10,
        'note' => 'Nhập đợt đầu',
    ]);

    Livewire::actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->call('openEditModal', $book->id)
        ->call('removeCoverRow', 0)
        ->assertHasErrors(['covers'])
        ->set('title', 'Nhà Giả Kim (Tái bản)')
        ->set('covers.0.price', 85000)
        ->set('covers.1.price', 135000)
        ->call('saveBook')
        ->assertHasNoErrors();

    $book->refresh();
    $paperback->refresh();
    $hardcover->refresh();

    expect($book->title)->toBe('Nhà Giả Kim (Tái bản)')
        ->and($book->price)->toBe(85000)
        ->and($paperback->price)->toBe(85000)
        ->and($hardcover->price)->toBe(135000);

    // Toggle visibility off -> 404 on storefront
    Livewire::actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->call('toggleBookStatus', $book->id);

    expect($book->fresh()->is_active)->toBeFalse();
    $this->actingAsGuest();
    $this->get(route('books.show', $book->slug))->assertNotFound();

    // Toggle visibility back on -> 200 on storefront
    Livewire::actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->call('toggleBookStatus', $book->id);

    expect($book->fresh()->is_active)->toBeTrue();
    $this->actingAsGuest();
    $this->get(route('books.show', $book->slug))->assertOk();
});

test('admin can filter books by search, category, publisher, inventory status and import stock atomically', function (): void {
    $catA = Category::factory()->create(['name' => 'Công nghệ', 'is_active' => true]);
    $catB = Category::factory()->create(['name' => 'Kinh tế', 'is_active' => true]);

    $lowBook = Book::factory()->create([
        'category_id' => $catA->id,
        'title' => 'Lập trình Laravel',
        'publisher' => 'NXB Trẻ',
        'isbn' => '9786041111111',
        'price' => 150000,
        'stock' => 3,
        'is_active' => true,
    ]);

    $outBook = Book::factory()->create([
        'category_id' => $catB->id,
        'title' => 'Tư duy nhanh và chậm',
        'publisher' => 'NXB Thế Giới',
        'isbn' => '9786042222222',
        'price' => 190000,
        'stock' => 0,
        'is_active' => true,
    ]);

    $healthyBook = Book::factory()->create([
        'category_id' => $catA->id,
        'title' => 'Kiến trúc hệ thống',
        'publisher' => 'NXB Trẻ',
        'isbn' => '9786043333333',
        'price' => 210000,
        'stock' => 20,
        'is_active' => true,
    ]);

    $lowCover = $lowBook->covers()->firstOrFail();

    $component = Livewire::actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->assertSee('Cảnh báo tồn kho')
        ->assertSee($lowBook->title)
        ->assertSee($outBook->title)
        ->assertSee($healthyBook->title);

    // Filter low stock
    $component->call('setStockFilter', 'low_stock')
        ->assertSee($lowBook->title)
        ->assertDontSee($outBook->title)
        ->assertDontSee($healthyBook->title);

    // Filter out of stock
    $component->call('setStockFilter', 'out_of_stock')
        ->assertSee($outBook->title)
        ->assertDontSee($lowBook->title);

    // Filter by category, publisher & hyphenated ISBN search
    $component->call('clearFilters')
        ->set('categoryFilter', (string) $catA->id)
        ->set('publisherFilter', 'NXB Trẻ')
        ->set('search', '978-604-111111-1')
        ->assertSee($lowBook->title)
        ->assertDontSee($outBook->title)
        ->assertDontSee($healthyBook->title);

    $outCover = $outBook->covers()->firstOrFail();

    // Reject invalid import quantity and mismatched cover variant
    $component->call('openImportModal', $lowBook->id, $lowCover->id)
        ->set('importCoverId', $outCover->id)
        ->set('importQuantity', 5)
        ->call('importStock')
        ->assertHasErrors(['importCoverId']);

    $component->call('openImportModal', $lowBook->id, $lowCover->id)
        ->set('importQuantity', 0)
        ->call('importStock')
        ->assertHasErrors(['importQuantity']);

    // Atomic import +10
    $component->set('importQuantity', 10)
        ->set('importNote', 'Nhập bổ sung lô tháng 12')
        ->call('importStock')
        ->assertHasNoErrors();

    $lowCover->refresh();
    $lowBook->refresh();

    expect($lowCover->stock)->toBe(13)
        ->and($lowBook->stock)->toBe(13);

    $this->assertDatabaseHas('stock_movements', [
        'book_id' => $lowBook->id,
        'book_cover_id' => $lowCover->id,
        'user_id' => $this->admin->id,
        'type' => 'import',
        'quantity_change' => 10,
        'note' => 'Nhập bổ sung lô tháng 12',
    ]);

    // After restocking above threshold, low-stock count drops to 0
    $component->call('dismissFeedback')
        ->call('setStockFilter', 'low_stock')
        ->assertDontSee($lowBook->title)
        ->assertViewHas('lowStockVariantsCount', 0);

    // Restocking the out-of-stock book above threshold makes the warning banner disappear completely
    $component->call('clearFilters')
        ->call('openImportModal', $outBook->id, $outCover->id)
        ->set('importQuantity', 8)
        ->call('importStock')
        ->assertHasNoErrors()
        ->assertDontSee('Cảnh báo tồn kho')
        ->assertViewHas('outOfStockVariantsCount', 0);
});

test('lọc admin books theo query category ưu tiên slug trước cả khi slug toàn chữ số', function (): void {
    $catOther = Category::factory()->create([
        'id' => 2024,
        'name' => 'Danh mục ID 2024',
        'slug' => 'danh-muc-id-2024',
        'is_active' => true,
    ]);
    $catNumericSlug = Category::factory()->create([
        'id' => 2025,
        'name' => 'Sách năm 2024',
        'slug' => '2024',
        'is_active' => true,
    ]);

    $bookInOther = Book::factory()->create([
        'category_id' => $catOther->id,
        'title' => 'Cuốn thuộc danh mục ID',
        'is_active' => true,
    ]);
    $bookInSlug = Book::factory()->create([
        'category_id' => $catNumericSlug->id,
        'title' => 'Cuốn thuộc slug 2024',
        'is_active' => true,
    ]);

    Livewire::withQueryParams(['category' => '2024'])
        ->actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->assertSet('categoryFilter', (string) $catNumericSlug->id)
        ->assertSee($bookInSlug->title)
        ->assertDontSee($bookInOther->title);

    // Khi không có slug khớp, vẫn fallback nhận lọc theo ID; còn giá trị không tồn tại thì đặt rỗng
    $catFallbackId = Category::factory()->create([
        'id' => 2026,
        'name' => 'Danh mục fallback ID',
        'slug' => 'danh-muc-fallback-id',
        'is_active' => true,
    ]);

    Livewire::withQueryParams(['category' => (string) $catFallbackId->id])
        ->actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->assertSet('categoryFilter', (string) $catFallbackId->id);

    Livewire::withQueryParams(['category' => 'khong-ton-tai'])
        ->actingAs($this->admin)
        ->test(AdminBooksIndex::class)
        ->assertSet('categoryFilter', '');
});
