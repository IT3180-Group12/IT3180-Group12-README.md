<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Lấy mọi route GET tên admin.* không cần tham số (= các "trang" admin).
 * Trang admin mới thêm sau này tự được test, không ai phải sửa file này.
 *
 * @return list<string>
 */
function adminPageRouteNames(): array
{
    return collect(Route::getRoutes()->getRoutesByName())
        ->filter(fn ($route, string $name): bool => str_starts_with($name, 'admin.')
            && in_array('GET', $route->methods(), true)
            && $route->parameterNames() === [])
        ->keys()
        ->values()
        ->all();
}

test('mọi trang admin: chưa đăng nhập → /login, khách hàng → 403, admin → 200', function () {
    $routes = adminPageRouteNames();
    expect($routes)->not->toBeEmpty();

    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();

    foreach ($routes as $name) {
        $this->actingAsGuest()->get(route($name))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route($name))->assertForbidden();
        $this->actingAs($admin)->get(route($name))->assertOk();
    }
});

test('sidebar có link tới các trang admin hiện có và đánh dấu trang đang mở', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.index'))
        ->assertOk()
        ->assertSee(route('admin.dashboard'))
        ->assertSee(route('admin.categories.index'))
        ->assertSee(route('logout'))
        ->assertSee('aria-current="page"', false); // false = so khớp nguyên chuỗi HTML, không escape
});

test('sidebar có mục Tồn kho trỏ tới trang quản lý tồn kho và đánh dấu khi đang mở', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.inventory.index'))
        ->assertSee(__('Inventory'));

    $html = $this->actingAs($admin)
        ->get(route('admin.inventory.index'))
        ->assertOk()
        ->assertSee(__('Inventory management'))
        ->getContent();

    // aria-current phải nằm ngay trên link Tồn kho, không phải mục khác
    expect($html)->toMatch('#href="'.preg_quote(route('admin.inventory.index'), '#').'"\s+aria-current="page"#');
});
