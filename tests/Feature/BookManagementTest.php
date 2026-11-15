<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    private function getOrCreateCategory(): Category
    {
        return Category::firstOrCreate(
            ['slug' => 'tieu-thuyet'],
            ['name' => 'Tiểu thuyết', 'is_active' => true]
        );
    }

    /** 1. Test xem danh sach */
    public function test_can_get_book_list(): void
    {
        $response = $this->getJson('/admin/books');

        $response->assertStatus(200)
            ->assertJsonStructure(['status', 'data']);
    }

    /** 2. Test xem chi tiet mot cuon sach */
    public function test_can_show_book(): void
    {
        $category = $this->getOrCreateCategory();

        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Nhung nguoi khon kho - Tap 1',
            'slug' => 'nhung-nguoi-khon-kho-tap-1-'.time(),
            'author' => 'Victor Hugo',
            'publisher' => 'NXB Van hoc',
            'publish_year' => 2024,
            'pages' => 350,
            'price' => 125000,
        ]);

        $response = $this->getJson("/admin/books/{$book->id}");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $book->id);
    }

    /** 3. Test them sach moi kem upload anh */
    public function test_can_create_book_with_valid_data(): void
    {
        Storage::fake('public');
        $category = $this->getOrCreateCategory();

        $payload = [
            'category_id' => $category->id,
            'title' => 'Những người khốn khổ',
            'author' => 'Victor Hugo',
            'publisher' => 'NXB Văn học',
            'publish_year' => 2024,
            'pages' => 350,
            'price' => 125000,
            'stock' => 20,
            'description' => 'Câu chuyện về cuộc sống và hi vọng',
            'image' => UploadedFile::fake()->create('cover.jpg', 1500, 'image/jpeg'),
        ];

        $response = $this->postJson('/admin/books', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('books', [
            'title' => 'Những người khốn khổ',
            'publisher' => 'NXB Văn học',
        ]);
    }

    /** 4. Test cap nhat thong tin sach */
    public function test_can_update_book(): void
    {
        $category = $this->getOrCreateCategory();

        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Giao trinh cu',
            'slug' => 'giao-trinh-cu-'.time(),
            'author' => 'Tac gia Cu',
            'publisher' => 'NXB Bach Khoa',
            'publish_year' => 2020,
            'pages' => 150,
            'price' => 50000,
        ]);

        $updatePayload = [
            'title' => 'Giao trinh moi tai ban',
            'price' => 75000,
            'pages' => 180,
        ];

        $response = $this->postJson("/admin/books/{$book->id}", $updatePayload);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Giao trinh moi tai ban',
            'price' => 75000,
        ]);
    }

    /** 5. Test yeu cau bat buoc nhap du truong khi tao */
    public function test_create_book_requires_mandatory_fields(): void
    {
        $response = $this->postJson('/admin/books', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'category_id', 'author', 'publisher', 'price', 'pages']);
    }

    /** 6. Test loc san pham theo nha xuat ban */
    public function test_can_filter_books_by_publisher(): void
    {
        $category = $this->getOrCreateCategory();

        Book::create([
            'category_id' => $category->id,
            'title' => 'Những kẻ tủi nhục',
            'slug' => 'nhung-ke-tui-nhuc-'.time(),
            'author' => 'Fyodor Dostoyevsky',
            'publisher' => 'NXB Văn hóa Thông tin',
            'publish_year' => 2023,
            'pages' => 200,
            'price' => 90000,
        ]);

        $response = $this->getJson(route('admin.books.index', [
            'publisher' => 'Văn hóa',
        ]));

        $response->assertStatus(200);
        $this->assertTrue(collect($response->json('data.data'))->pluck('publisher')->contains('NXB Văn hóa Thông tin'));
    }

    /** 7. Test doi trang thai hien thi (BR-08) */
    public function test_can_toggle_book_active_status(): void
    {
        $category = $this->getOrCreateCategory();

        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Sherlock Holmes',
            'slug' => 'sherlock-holmes-'.time(),
            'author' => 'Arthur Conan Doyle',
            'publisher' => 'NXB Văn học',
            'publish_year' => 2022,
            'pages' => 280,
            'price' => 110000,
            'is_active' => true,
        ]);

        $response = $this->patchJson("/admin/books/{$book->id}/status");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'is_active' => false,
        ]);
    }
}
