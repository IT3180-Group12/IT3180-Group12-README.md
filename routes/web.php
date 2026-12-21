<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\BookCatalogController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CancelOrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin\Account as AdminAccount;
use App\Livewire\Admin\Customers\Index as AdminCustomersIndex;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Inventory\Index as AdminInventoryIndex;
use App\Livewire\Admin\Orders\Index as AdminOrdersIndex;
use App\Livewire\Admin\Orders\Show as AdminOrdersShow;
use App\Livewire\Admin\Revenue as AdminRevenue;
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
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->latest('id')
            ->take(8)
            ->get(),
    ]);
})->name('home');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

// Language switcher: /language/vi, /language/en (other values → 404)
Route::get('language/{locale}', LocaleController::class)
    ->whereIn('locale', SetLocale::SUPPORTED)
    ->name('locale.switch');

// Task 1.4.3 - SP-01..04: trang sách cho khách, không yêu cầu đăng nhập
Route::get('books', [BookCatalogController::class, 'index'])
    ->name('books.index');

Route::get('books/{slug}', [BookCatalogController::class, 'show'])
    ->name('books.show');

Route::get('categories/{slug}', function (string $slug) {
    $category = Category::query()->active()->where('slug', $slug)->firstOrFail();

    return to_route('books.index', ['category' => $category->slug]);
})->name('categories.show');

// Task 2.1.3 - GH-01: trang giỏ hàng tương tác cho khách vãng lai và khách đăng nhập
Route::get('cart', CartController::class)
    ->name('cart.index');

Route::get('wishlist/login/{book?}', function (Request $request, ?Book $book = null) {
    $previous = url()->previous();
    $origin = $request->getSchemeAndHttpHost();

    if (
        $previous
        && str_starts_with($previous, $origin.'/')
        && ! str_contains($previous, '/login')
        && ! str_starts_with($previous, route('wishlist.login-redirect'))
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
    Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::get('orders', fn () => to_route('dashboard')->with('dashboard_tab', 'don-mua'))->name('orders.index');
    Route::post('orders', [CheckoutController::class, 'store'])->name('orders.store');
    Route::get('orders/{order:code}', [DashboardController::class, 'showOrder'])->name('orders.show');
    Route::get('orders/{order:code}/success', [CheckoutController::class, 'success'])->name('orders.success');
    Route::patch('orders/{order:code}/cancel', CancelOrderController::class)->name('orders.cancel');

    // Task 3.4.3 - Wishlist
    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('wishlist/{book}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

// Link cũ dùng đường dẫn tiếng Việt: chuyển hẳn (301) sang đường dẫn tiếng Anh, giữ nguyên query string
// để bookmark / link đã chia sẻ vẫn mở được. Chỉ áp dụng cho trang GET, không tạo alias cho POST/PATCH.
Route::get('sach', fn (Request $request) => redirect(route('books.index', $request->query()), 301));
Route::get('sach/{slug}', fn (Request $request, string $slug) => redirect(route('books.show', [...$request->query(), 'slug' => $slug]), 301));
Route::get('danh-muc/{slug}', fn (string $slug) => redirect(route('categories.show', $slug), 301));
Route::get('gio-hang', fn (Request $request) => redirect(route('cart.index', $request->query()), 301));
Route::get('danh-sach-yeu-thich', fn () => redirect(route('wishlist.index'), 301));
Route::get('don-hang/{code}', fn (string $code) => redirect(route('orders.show', $code), 301));

Route::middleware(['auth', 'can:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Tổng quan + quản lý đơn hàng (Livewire full-page)
        Route::livewire('/', AdminDashboard::class)->name('dashboard');
        Route::livewire('orders', AdminOrdersIndex::class)->name('orders.index');
        Route::livewire('orders/{order:code}', AdminOrdersShow::class)->name('orders.show');

        // Quản lý doanh thu (theo ngày, theo tháng từ mùng 1, tổng hợp tháng, khoảng ngày)
        Route::livewire('revenue', AdminRevenue::class)->name('revenue.index');

        // Tài khoản admin: sửa tên, đổi mật khẩu
        Route::livewire('account', AdminAccount::class)->name('account');

        // QT-02 / M16 - Quản lý tồn kho: ngưỡng sắp hết (BR-17), nhập kho nhanh, lịch sử biến động kho
        Route::livewire('inventory', AdminInventoryIndex::class)->name('inventory.index');

        // QT-04 / M17 - Quản lý khách hàng (chỉ đọc)
        Route::livewire('customers', AdminCustomersIndex::class)->name('customers.index');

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
