<?php

use App\Models\Book;
use App\Models\Category;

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
