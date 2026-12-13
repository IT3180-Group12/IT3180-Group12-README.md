<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createWishlistBook(string $suffix = '1', bool $isActive = true, bool $categoryActive = true): Book
{
    $category = Category::query()->firstOrCreate(
        ['slug' => 'wishlist-cat-'.$suffix],
        ['name' => 'Category '.$suffix, 'is_active' => $categoryActive]
    );

    return Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Wishlist Book '.$suffix,
        'slug' => 'wishlist-book-'.$suffix.'-'.uniqid(),
        'price' => 120000,
        'stock' => 5,
        'is_active' => $isActive,
    ]);
}

test('guest visiting or toggling wishlist is redirected to login', function (): void {
    $book = createWishlistBook('guest');

    $this->get(route('wishlist.index'))
        ->assertRedirect(route('login'));

    $this->post(route('wishlist.toggle', $book))
        ->assertRedirect(route('login'));

    $this->assertDatabaseCount('wishlist_items', 0);
});

test('authenticated user can add book to wishlist, view it, and toggle it off', function (): void {
    $user = User::factory()->create();
    $book = createWishlistBook('user-toggle');

    $this->actingAs($user)
        ->postJson(route('wishlist.toggle', $book))
        ->assertOk()
        ->assertJson([
            'wishlisted' => true,
            'wishlist_count' => 1,
        ]);

    $this->assertDatabaseHas(WishlistItem::class, [
        'user_id' => $user->id,
        'book_id' => $book->id,
    ]);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('data-wishlisted="1"', false);

    $this->actingAs($user)
        ->get(route('wishlist.index'))
        ->assertOk()
        ->assertSee($book->title)
        ->assertSee('data-wishlisted="1"', false);

    $this->actingAs($user)
        ->postJson(route('wishlist.toggle', $book))
        ->assertOk()
        ->assertJson([
            'wishlisted' => false,
            'wishlist_count' => 0,
        ]);

    $this->assertDatabaseMissing(WishlistItem::class, [
        'user_id' => $user->id,
        'book_id' => $book->id,
    ]);
});

test('user cannot toggle wishlist for hidden book', function (): void {
    $user = User::factory()->create();
    $hiddenBook = createWishlistBook('hidden', isActive: false);

    $this->actingAs($user)
        ->post(route('wishlist.toggle', $hiddenBook))
        ->assertNotFound();

    $this->assertDatabaseCount('wishlist_items', 0);
});

test('khách bấm yêu thích khi chưa đăng nhập: đăng nhập xong quay lại trang sách và sách đã vào danh sách yêu thích', function (): void {
    $user = User::factory()->create();
    $book = createWishlistBook('login-redirect');
    $bookUrl = route('books.show', $book->slug);

    $this->from($bookUrl)
        ->get(route('wishlist.login-redirect', $book))
        ->assertRedirect(route('login'))
        ->assertSessionHas('url.intended', $bookUrl)
        ->assertSessionHas('wishlist.pending_book_id', $book->id);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($bookUrl);

    $this->assertDatabaseHas('wishlist_items', ['user_id' => $user->id, 'book_id' => $book->id]);
});

test('trang wishlist/login không tự lưu chính nó làm url.intended', function (): void {
    $book = createWishlistBook('login-loop');

    $this->from(route('wishlist.login-redirect', $book))
        ->get(route('wishlist.login-redirect', $book))
        ->assertRedirect(route('login'))
        ->assertSessionMissing('url.intended');
});
