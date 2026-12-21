<?php

use App\Livewire\Admin\Books\Index as AdminBooksIndex;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Category;
use App\Models\User;
use App\Services\BookCoverImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('service thu nhỏ ảnh lớn về cạnh dài tối đa 800px và dung lượng tối đa 300KB', function (): void {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('large-cover.jpg', 1600, 1200);
    $path = app(BookCoverImageService::class)->store($file, 'public');

    Storage::disk('public')->assertExists($path);
    expect($path)->toStartWith('books/');

    $bytes = Storage::disk('public')->get($path);
    expect($bytes)->not->toBeNull()
        ->and(strlen((string) $bytes))->toBeLessThanOrEqual(BookCoverImageService::TARGET_MAX_BYTES);

    $info = getimagesizefromstring((string) $bytes);
    expect($info)->not->toBeFalse()
        ->and($info[0])->toBe(800)
        ->and($info[1])->toBe(600);
})->skip(! function_exists('imagecreatefromstring'), 'Cần PHP GD extension để nén ảnh bìa.');

test('service giữ nguyên kích thước đối với ảnh vốn nhỏ hơn hoặc bằng 800px', function (): void {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('small-cover.png', 400, 300);
    $path = app(BookCoverImageService::class)->store($file, 'public');

    Storage::disk('public')->assertExists($path);
    $bytes = Storage::disk('public')->get($path);
    $info = getimagesizefromstring((string) $bytes);

    expect($info)->not->toBeFalse()
        ->and($info[0])->toBe(400)
        ->and($info[1])->toBe(300)
        ->and(strlen((string) $bytes))->toBeLessThanOrEqual(BookCoverImageService::TARGET_MAX_BYTES);
})->skip(! function_exists('imagecreatefromstring'), 'Cần PHP GD extension để nén ảnh bìa.');

test('tạo sách qua giao diện admin và controller đều tự nén và thu nhỏ ảnh bìa upload', function (): void {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['is_active' => true]);

    Livewire::actingAs($admin)
        ->test(AdminBooksIndex::class)
        ->call('openCreateModal')
        ->set('title', 'Sách có ảnh bìa lớn')
        ->set('author', 'Tác giả A')
        ->set('category_id', (string) $category->id)
        ->set('publisher', 'NXB Trẻ')
        ->set('publish_year', 2025)
        ->set('pages', 200)
        ->set('covers', [[
            'id' => null,
            'cover_type' => BookCover::COVER_PAPERBACK,
            'price' => 120000,
            'stock' => 10,
            'can_delete' => true,
        ]])
        ->set('coverImage', UploadedFile::fake()->image('ui-large.jpg', 1400, 1000))
        ->call('saveBook')
        ->assertHasNoErrors();

    $livewireBook = Book::query()->where('title', 'Sách có ảnh bìa lớn')->firstOrFail();
    expect($livewireBook->image)->not->toBeNull();
    Storage::disk('public')->assertExists((string) $livewireBook->image);

    $uiInfo = getimagesizefromstring((string) Storage::disk('public')->get((string) $livewireBook->image));
    expect($uiInfo)->not->toBeFalse()
        ->and(max($uiInfo[0], $uiInfo[1]))->toBeLessThanOrEqual(800);

    $response = $this->actingAs($admin)->postJson(route('admin.books.store'), [
        'category_id' => $category->id,
        'title' => 'Sách tạo qua API có ảnh lớn',
        'author' => 'Tác giả B',
        'publisher' => 'NXB Kim Đồng',
        'publish_year' => 2025,
        'pages' => 180,
        'price' => 95000,
        'stock' => 5,
        'image' => UploadedFile::fake()->image('api-large.jpg', 1200, 1600),
    ]);

    $response->assertCreated();

    $apiBook = Book::query()->where('title', 'Sách tạo qua API có ảnh lớn')->firstOrFail();
    expect($apiBook->image)->not->toBeNull();
    Storage::disk('public')->assertExists((string) $apiBook->image);

    $apiInfo = getimagesizefromstring((string) Storage::disk('public')->get((string) $apiBook->image));
    expect($apiInfo)->not->toBeFalse()
        ->and($apiInfo[0])->toBe(600)
        ->and($apiInfo[1])->toBe(800);
})->skip(! function_exists('imagecreatefromstring'), 'Cần PHP GD extension để nén ảnh bìa.');
