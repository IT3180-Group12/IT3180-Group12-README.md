<?php

use App\Models\Address;
use App\Models\Book;
use App\Models\BookCover;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Tạo khách có địa chỉ và giỏ hàng; $lines = [[giá, tồn kho, số lượng trong giỏ], ...].
 *
 * @param  list<array{int, int, int}>  $lines
 * @return array{user: User, address: Address, covers: list<BookCover>}
 */
function customerWithCart(array $lines): array
{
    $user = User::factory()->create();
    $address = Address::factory()->create(['user_id' => $user->id, 'is_default' => true]);
    $category = Category::factory()->create(['is_active' => true]);
    $cart = Cart::query()->create(['user_id' => $user->id]);

    $covers = [];
    foreach ($lines as [$price, $stock, $quantity]) {
        $book = Book::factory()->create([
            'category_id' => $category->id,
            'price' => $price,
            'stock' => $stock,
            'cover_type' => 'paperback',
        ]);
        $cover = $book->covers()->firstOrFail();

        CartItem::query()->create([
            'cart_id' => $cart->id,
            'book_id' => $book->id,
            'book_cover_id' => $cover->id,
            'quantity' => $quantity,
        ]);

        $covers[] = $cover;
    }

    return ['user' => $user, 'address' => $address, 'covers' => $covers];
}
