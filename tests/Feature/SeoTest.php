<?php

use App\Models\Book;
use App\Models\Category;

test('sitemap xml liệt kê trang chủ, danh mục và sách đang hiển thị, bỏ qua mục bị ẩn', function (): void {
    $visibleCategory = Category::factory()->create([
        'name' => 'Kỹ năng sống',
        'slug' => 'ky-nang-song',
        'is_active' => true,
    ]);
    $hiddenCategory = Category::factory()->create([
        'name' => 'Danh mục ẩn',
        'slug' => 'danh-muc-an',
        'is_active' => false,
    ]);

    $visibleBook = Book::factory()->create([
        'category_id' => $visibleCategory->id,
        'slug' => 'sach-dang-hien',
        'is_active' => true,
    ]);
    $hiddenBook = Book::factory()->create([
        'category_id' => $visibleCategory->id,
        'slug' => 'sach-bi-an',
        'is_active' => false,
    ]);
    $bookInHiddenCategory = Book::factory()->create([
        'category_id' => $hiddenCategory->id,
        'slug' => 'sach-trong-danh-muc-an',
        'is_active' => true,
    ]);

    $response = $this->get(route('sitemap'));

    $response->assertOk();
    expect((string) $response->headers->get('Content-Type'))->toContain('application/xml');

    $xml = simplexml_load_string((string) $response->getContent());
    expect($xml)->not->toBeFalse();

    $locs = [];
    if ($xml instanceof SimpleXMLElement) {
        foreach ($xml->url as $urlNode) {
            $locs[] = (string) $urlNode->loc;
        }
    }

    expect($locs)->toContain(route('home'))
        ->toContain(route('books.index'))
        ->toContain(route('categories.show', $visibleCategory->slug))
        ->toContain(route('books.show', $visibleBook->slug))
        ->not->toContain(route('categories.show', $hiddenCategory->slug))
        ->not->toContain(route('books.show', $hiddenBook->slug))
        ->not->toContain(route('books.show', $bookInHiddenCategory->slug));
});

test('robots txt chặn khu vực riêng tư và tạm comment chỉ thị Sitemap cho tới khi deploy', function (): void {
    $robotsPath = public_path('robots.txt');

    expect(is_file($robotsPath))->toBeTrue();

    $content = (string) file_get_contents($robotsPath);

    expect($content)
        ->toContain('User-agent: *')
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /dashboard')
        ->toContain('Disallow: /checkout')
        ->toContain('Disallow: /cart')
        ->toContain('Disallow: /orders')
        ->toContain('Disallow: /wishlist')
        ->toContain('# Sitemap: https://')
        ->not->toMatch('/^Sitemap:\s*\//m');
});
