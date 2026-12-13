<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\BookCatalogController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CancelOrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Orders\Index as AdminOrdersIndex;
use App\Livewire\Admin\Orders\Show as AdminOrdersShow;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $userId = auth()->id();

    return view('welcome', [
        'title' => 'Trang chủ',
        'books' => Book::query()
            ->visibleToCustomers()
            ->with(['category', 'covers'])
            ->withExists([
                'wishlistItems as is_wishlisted' => fn ($query) => $query->where('user_id', $userId ?? 0),
            ])
            ->latest('id')
            ->take(8)
            ->get(),
    ]);
})->name('home');

// Language switcher: /language/vi, /language/en (other values → 404)
Route::get('language/{locale}', LocaleController::class)
    ->whereIn('locale', SetLocale::SUPPORTED)
    ->name('locale.switch');

// Task 1.4.3 - SP-01..04: trang sách cho khách, không yêu cầu đăng nhập
Route::get('sach', [BookCatalogController::class, 'index'])
    ->name('books.index');

Route::get('sach/{slug}', [BookCatalogController::class, 'show'])
    ->name('books.show');

Route::get('danh-muc/{slug}', function (string $slug) {
    $category = Category::query()->active()->where('slug', $slug)->firstOrFail();

    return to_route('books.index', ['category' => $category->slug]);
});

// Task 2.1.3 - GH-01: trang giỏ hàng tương tác cho khách vãng lai và khách đăng nhập
Route::get('gio-hang', CartController::class)
    ->name('cart.index');

Route::get('yeu-thich/dang-nhap/{book?}', function (Request $request, ?Book $book = null) {
    $previous = url()->previous();
    $origin = $request->getSchemeAndHttpHost();

    if (
        $previous
        && str_starts_with($previous, $origin.'/')
        && ! str_contains($previous, '/login')
        && ! str_contains($previous, '/yeu-thich/dang-nhap')
    ) {
        session()->put('url.intended', $previous);
    }

    if ($book && $book->exists) {
        session()->put('wishlist.pending_book_id', $book->id);
    }

    return redirect()->route('login');
})->name('wishlist.login-redirect');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::patch('dashboard/profile', [DashboardController::class, 'updateProfile'])->name('dashboard.profile.update');
    Route::delete('dashboard/avatar', [DashboardController::class, 'destroyAvatar'])->name('dashboard.avatar.destroy');
    Route::post('dashboard/addresses', [DashboardController::class, 'storeAddress'])->name('dashboard.addresses.store');
    Route::patch('dashboard/addresses/{address}', [DashboardController::class, 'updateAddress'])->name('dashboard.addresses.update');
    Route::patch('dashboard/addresses/{address}/default', [DashboardController::class, 'setDefaultAddress'])->name('dashboard.addresses.default');
    Route::delete('dashboard/addresses/{address}', [DashboardController::class, 'destroyAddress'])->name('dashboard.addresses.destroy');
    Route::put('dashboard/password', [DashboardController::class, 'updatePassword'])->name('dashboard.password.update');
    Route::delete('dashboard/account', [DashboardController::class, 'destroyAccount'])->name('dashboard.account.destroy');
});

// Task 2.2.1 & 2.2.3 - DH-01, DH-02: thanh toán và đặt hàng, yêu cầu đăng nhập
Route::middleware('auth')->group(function () {
    Route::get('thanh-toan', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('dat-hang', [CheckoutController::class, 'store'])->name('orders.store');
    Route::get('don-hang/{order:code}', [DashboardController::class, 'showOrder'])->name('orders.show');
    Route::get('don-hang/{order:code}/thanh-cong', [CheckoutController::class, 'success'])->name('orders.success');
    Route::patch('don-hang/{order:code}/huy', CancelOrderController::class)->name('orders.cancel');

    // Task 3.4.3 - Wishlist
    Route::get('danh-sach-yeu-thich', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('danh-sach-yeu-thich/{book}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

Route::middleware(['auth', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Tổng quan + quản lý đơn hàng (Livewire full-page)
        Route::livewire('/', AdminDashboard::class)->name('dashboard');
        Route::livewire('orders', AdminOrdersIndex::class)->name('orders.index');
        Route::livewire('orders/{order:code}', AdminOrdersShow::class)->name('orders.show');

        // Task 1.4.1 - SP-05 Category Management
        Route::get('categories', function () {
            return view('admin.categories.index', [
                'title' => __('Product category management'),
            ]);
        })->name('categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('categories/{category}', [CategoryController::class, 'update']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::patch('categories/{category}/toggle', [CategoryController::class, 'toggleActive'])->name('categories.toggle');

        // Task 1.4.2 - SP-06 Book Management (Admin)
        Route::prefix('books')->name('books.')->group(function () {
            Route::get('/', [BookController::class, 'index'])->name('index');
            Route::post('/', [BookController::class, 'store'])->name('store');
            Route::get('{id}', [BookController::class, 'show'])->name('show');
            Route::post('{id}', [BookController::class, 'update'])->name('update');
            Route::patch('{id}/status', [BookController::class, 'toggleStatus'])->name('toggle');
        });
    });
