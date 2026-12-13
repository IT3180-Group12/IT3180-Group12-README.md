<?php

// Đường dẫn tiếng Việt cũ phải chuyển 301 sang đường dẫn tiếng Anh mới (giữ query string)

test('link cũ /sach chuyển 301 sang /books và giữ query string', function () {
    $this->get('/sach?category=khoa-hoc&page=2')
        ->assertStatus(301)
        ->assertRedirect(route('books.index', ['category' => 'khoa-hoc', 'page' => 2]));
});

test('link cũ /sach/{slug} chuyển 301 sang /books/{slug}', function () {
    $this->get('/sach/dac-nhan-tam')
        ->assertStatus(301)
        ->assertRedirect(route('books.show', 'dac-nhan-tam'));
});

test('link cũ /danh-muc/{slug} chuyển 301 sang /categories/{slug}', function () {
    $this->get('/danh-muc/khoa-hoc')
        ->assertStatus(301)
        ->assertRedirect(route('categories.show', 'khoa-hoc'));
});

test('link cũ của giỏ hàng, yêu thích, đơn hàng chuyển 301 sang link mới', function (string $old, string $new) {
    $this->get($old)
        ->assertStatus(301)
        ->assertRedirect($new);
})->with([
    'giỏ hàng' => ['/gio-hang', '/cart'],
    'danh sách yêu thích' => ['/danh-sach-yeu-thich', '/wishlist'],
    'chi tiết đơn hàng' => ['/don-hang/BS-0001', '/orders/BS-0001'],
]);

test('không giữ alias cho thao tác ghi dữ liệu bằng đường dẫn cũ', function () {
    $this->post('/dat-hang')->assertNotFound();
    $this->patch('/don-hang/BS-0001/huy')->assertNotFound();
    $this->post('/danh-sach-yeu-thich/1')->assertNotFound();
});
