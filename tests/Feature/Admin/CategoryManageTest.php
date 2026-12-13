<?php

use App\Livewire\Admin\Categories\Index as CategoryIndex;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Js;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create([
        'name' => 'Quản trị viên',
        'email' => 'admin@bookstore.vn',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Khách hàng',
        'email' => 'customer@bookstore.vn',
        'role' => 'customer',
    ]);
});

test('guests are redirected to the login page when visiting admin categories', function () {
    $response = $this->get(route('admin.categories.index'));

    $response->assertRedirect(route('login'));
});

test('customers cannot access admin categories and receive 403 forbidden', function () {
    $this->actingAs($this->customer);

    $response = $this->get(route('admin.categories.index'));

    $response->assertForbidden();
});

test('admin can view the categories management page', function () {
    $this->actingAs($this->admin);

    Category::factory()->create(['name' => 'Khoa học máy tính', 'slug' => 'khoa-hoc-may-tinh']);

    $response = $this->get(route('admin.categories.index'));

    $response->assertOk();
    $response->assertSee('Quản lý danh mục sản phẩm');
    $response->assertSee('Khoa học máy tính');
});

test('admin category rows show public /books?category=slug text with a copy button for active categories', function () {
    $visible = Category::factory()->create(['slug' => 'khoa-hoc']);
    $hidden = Category::factory()->inactive()->create(['slug' => 'danh-muc-an']);
    $visibleRelative = route('books.index', ['category' => $visible->slug], false);
    $hiddenRelative = route('books.index', ['category' => $hidden->slug], false);
    $visibleFull = route('books.index', ['category' => $visible->slug]);
    $hiddenFull = route('books.index', ['category' => $hidden->slug]);

    $this->actingAs($this->admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee($visibleRelative)
        ->assertSee($hiddenRelative)
        ->assertDontSee('href="'.$visibleRelative.'"', false)
        ->assertSee(Js::from($visibleFull)->toHtml(), false)
        ->assertDontSee(Js::from($hiddenFull)->toHtml(), false)
        ->assertSee('Sao chép đường dẫn danh mục')
        ->assertDontSee(route('categories.show', $visible->slug));
});

test('the public category alias redirects to the catalog filter for a visible category', function () {
    $category = Category::factory()->create(['slug' => 'khoa-hoc']);

    $this->get('/categories/'.$category->slug)
        ->assertRedirect(route('books.index', ['category' => $category->slug]));
});

test('the public category alias returns 404 for hidden and unknown categories', function () {
    $hidden = Category::factory()->inactive()->create(['slug' => 'danh-muc-an']);

    $this->get('/categories/'.$hidden->slug)->assertNotFound();
    $this->get('/categories/khong-ton-tai')->assertNotFound();
});

test('admin can create a new category via Livewire', function () {
    $this->actingAs($this->admin);

    Livewire::test(CategoryIndex::class)
        ->set('name', 'Công nghệ phần mềm')
        ->set('slug', 'cong-nghe-phan-mem')
        ->set('is_active', true)
        ->call('createCategory')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('categories', [
        'name' => 'Công nghệ phần mềm',
        'slug' => 'cong-nghe-phan-mem',
        'is_active' => true,
    ]);
});

test('category name is required and must be unique', function () {
    $this->actingAs($this->admin);

    Category::factory()->create(['name' => 'Lịch sử thế giới', 'slug' => 'lich-su-the-gioi']);

    // Tên rỗng
    Livewire::test(CategoryIndex::class)
        ->set('name', '')
        ->set('slug', '')
        ->call('createCategory')
        ->assertHasErrors(['name']);

    // Tên bị trùng
    Livewire::test(CategoryIndex::class)
        ->set('name', 'Lịch sử thế giới')
        ->set('slug', 'lich-su-the-gioi-2')
        ->call('createCategory')
        ->assertHasErrors(['name']);
});

test('slug is automatically generated when name is updated', function () {
    $this->actingAs($this->admin);

    Livewire::test(CategoryIndex::class)
        ->set('name', 'Toán học cao cấp')
        ->assertSet('slug', 'toan-hoc-cao-cap');
});

test('admin can update an existing category', function () {
    $this->actingAs($this->admin);

    $category = Category::factory()->create([
        'name' => 'Kinh tế học',
        'slug' => 'kinh-te-hoc',
        'is_active' => true,
    ]);

    Livewire::test(CategoryIndex::class)
        ->call('openEditModal', $category->id)
        ->set('name', 'Kinh tế và Quản trị')
        ->set('slug', 'kinh-te-va-quan-tri')
        ->set('is_active', false)
        ->call('updateCategory')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Kinh tế và Quản trị',
        'slug' => 'kinh-te-va-quan-tri',
        'is_active' => false,
    ]);
});

test('admin can toggle category active status', function () {
    $this->actingAs($this->admin);

    $category = Category::factory()->create(['is_active' => true]);

    // Bấm ẩn
    Livewire::test(CategoryIndex::class)
        ->call('toggleStatus', $category->id);

    expect($category->fresh()->is_active)->toBeFalse();

    // Bấm hiện lại
    Livewire::test(CategoryIndex::class)
        ->call('toggleStatus', $category->id);

    expect($category->fresh()->is_active)->toBeTrue();
});

test('admin cannot delete a category that has books under rule BR-09', function () {
    $this->actingAs($this->admin);

    $category = Category::factory()->create(['name' => 'Sách Lập Trình']);

    // Gắn một cuốn sách vào danh mục
    Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Clean Code tiếng Việt',
    ]);

    // Thử xóa qua Livewire
    Livewire::test(CategoryIndex::class)
        ->call('confirmDelete', $category->id)
        ->assertSet('showBlockedModal', true)
        ->assertSet('blockedCategoryBooksCount', 1)
        ->set('deletingCategoryId', $category->id)
        ->call('deleteCategory');

    // Kiểm tra danh mục KHÔNG bị xóa
    $this->assertDatabaseHas('categories', ['id' => $category->id]);

    // Thử gửi trực tiếp HTTP DELETE request
    $response = $this->delete(route('admin.categories.destroy', $category));
    $response->assertSessionHas('error');
    $this->assertDatabaseHas('categories', ['id' => $category->id]);

    // Thử gửi trực tiếp JSON DELETE request
    $jsonResponse = $this->deleteJson(route('admin.categories.destroy', $category));
    $jsonResponse->assertStatus(422);
    $jsonResponse->assertJsonFragment(['error' => 'BR-09_RESTRICTION']);
    $this->assertDatabaseHas('categories', ['id' => $category->id]);
});

test('admin can delete an empty category without books', function () {
    $this->actingAs($this->admin);

    $category = Category::factory()->create(['name' => 'Danh mục rỗng']);

    Livewire::test(CategoryIndex::class)
        ->call('confirmDelete', $category->id)
        ->assertSet('showDeleteModal', true)
        ->set('deletingCategoryId', $category->id)
        ->call('deleteCategory');

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
});

test('admin can switch blocked category to inactive from warning modal', function () {
    $this->actingAs($this->admin);

    $category = Category::factory()->create(['name' => 'Sách Văn Học', 'is_active' => true]);
    Book::factory()->create(['category_id' => $category->id]);

    Livewire::test(CategoryIndex::class)
        ->call('confirmDelete', $category->id)
        ->assertSet('showBlockedModal', true)
        ->call('hideBlockedCategory');

    expect($category->fresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'is_active' => false,
    ]);
});

test('hidden category hides its books from customers query under rule BR-09', function () {
    $activeCategory = Category::factory()->create(['is_active' => true]);
    $inactiveCategory = Category::factory()->create(['is_active' => false]);

    $book1 = Book::factory()->create([
        'category_id' => $activeCategory->id,
        'is_active' => true,
    ]);

    $book2 = Book::factory()->create([
        'category_id' => $inactiveCategory->id,
        'is_active' => true,
    ]);

    $visibleBooks = Book::visibleToCustomers()->get();

    expect($visibleBooks->contains($book1))->toBeTrue();
    expect($visibleBooks->contains($book2))->toBeFalse();
});

test('direct HTTP store and update endpoints work for admin', function () {
    $this->actingAs($this->admin);

    // Store via HTTP POST
    $response = $this->post(route('admin.categories.store'), [
        'name' => 'Sách Tâm Lý Học',
        'slug' => 'sach-tam-ly-hoc',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('admin.categories.index'));
    $this->assertDatabaseHas('categories', [
        'name' => 'Sách Tâm Lý Học',
        'slug' => 'sach-tam-ly-hoc',
        'is_active' => true,
    ]);

    $category = Category::where('slug', 'sach-tam-ly-hoc')->firstOrFail();

    // Update via HTTP PUT
    $updateResponse = $this->put(route('admin.categories.update', $category), [
        'name' => 'Tâm Lý Học Ứng Dụng',
        'slug' => 'tam-ly-hoc-ung-dung',
        'is_active' => 0,
    ]);

    $updateResponse->assertRedirect(route('admin.categories.index'));
    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Tâm Lý Học Ứng Dụng',
        'slug' => 'tam-ly-hoc-ung-dung',
        'is_active' => false,
    ]);
});

test('slug normalization rejects duplicate slug after normalization without database error', function () {
    $this->actingAs($this->admin);

    Category::factory()->create([
        'name' => 'Khoa Học Tự Nhiên',
        'slug' => 'khoa-hoc-tu-nhien',
    ]);

    // Người dùng nhập slug chưa chuẩn hóa dạng "khoa hoc tu nhien", sau khi chuẩn hóa sẽ trùng "khoa-hoc-tu-nhien"
    Livewire::test(CategoryIndex::class)
        ->set('name', 'Khoa Học Đời Sống')
        ->set('slug', 'khoa hoc tu nhien')
        ->call('createCategory')
        ->assertHasErrors(['slug']);

    $this->assertDatabaseMissing('categories', [
        'name' => 'Khoa Học Đời Sống',
    ]);
});

test('slug normalization rejects special characters only slug without database error', function () {
    $this->actingAs($this->admin);

    // Người dùng nhập slug chỉ gồm ký tự đặc biệt -> chuẩn hóa thành chuỗi rỗng
    Livewire::test(CategoryIndex::class)
        ->set('name', 'Sách Mới')
        ->set('slug', '!#$%^&*()')
        ->call('createCategory')
        ->assertHasErrors(['slug']);

    $this->assertDatabaseMissing('categories', [
        'name' => 'Sách Mới',
    ]);
});

test('update rejects normalized duplicate or empty slug without database error', function () {
    $this->actingAs($this->admin);

    $cat1 = Category::factory()->create(['name' => 'Danh Mục 1', 'slug' => 'danh-muc-1']);
    $cat2 = Category::factory()->create(['name' => 'Danh Mục 2', 'slug' => 'danh-muc-2']);

    // Cập nhật cat2 thành slug trùng cat1 sau chuẩn hóa
    Livewire::test(CategoryIndex::class)
        ->call('openEditModal', $cat2->id)
        ->set('name', 'Danh Mục 2 Sửa')
        ->set('slug', 'danh muc 1')
        ->call('updateCategory')
        ->assertHasErrors(['slug']);

    // Cập nhật cat2 với slug toàn ký tự đặc biệt
    Livewire::test(CategoryIndex::class)
        ->call('openEditModal', $cat2->id)
        ->set('name', 'Danh Mục 2 Sửa')
        ->set('slug', '$$$%%%^^^')
        ->call('updateCategory')
        ->assertHasErrors(['slug']);

    expect($cat2->fresh()->slug)->toBe('danh-muc-2');
});

test('customer is blocked from accessing livewire component or executing actions', function () {
    $this->actingAs($this->customer);

    Livewire::test(CategoryIndex::class)
        ->assertForbidden();
});

test('revoked admin cannot execute livewire actions and database is unchanged', function () {
    $this->actingAs($this->admin);

    $category = Category::factory()->create([
        'name' => 'Sách Tài Chính',
        'slug' => 'sach-tai-chinh',
        'is_active' => true,
    ]);

    // Admin mount thành công khi còn quyền
    $component = Livewire::test(CategoryIndex::class);

    // Thu hồi quyền admin (chuyển thành customer) - dùng forceFill vì role bị loại khỏi $fillable để chống mass-assignment
    $this->admin->forceFill(['role' => 'customer'])->save();

    // Gọi action khi đã mất quyền admin
    $component->call('createCategory')
        ->assertForbidden();

    $this->assertDatabaseMissing('categories', ['name' => 'Sách Mới']);
});

test('delete-blocked modal displays clean user-friendly copy in Vietnamese and English without internal rule jargon', function () {
    $this->actingAs($this->admin);

    $category = Category::factory()->create(['name' => 'Kỹ năng sống', 'is_active' => true]);
    Book::factory()->create(['category_id' => $category->id]);

    app()->setLocale('vi');

    Livewire::test(CategoryIndex::class)
        ->call('confirmDelete', $category->id)
        ->assertSet('showBlockedModal', true)
        ->assertSee('Không thể xóa danh mục này')
        ->assertSee('Kỹ năng sống')
        ->assertSee('1 cuốn')
        ->assertSee('Chuyển sang Ẩn danh mục')
        ->assertDontSee('Ràng buộc nghiệp vụ BR-09')
        ->assertDontSee('ràng buộc khóa ngoại (RESTRICT)')
        ->assertDontSee('💡');

    app()->setLocale('en');

    Livewire::test(CategoryIndex::class)
        ->call('confirmDelete', $category->id)
        ->assertSet('showBlockedModal', true)
        ->assertSee('Cannot delete this category')
        ->assertSee('1 book')
        ->assertSee('Hide category')
        ->assertSee('Close')
        ->call('hideBlockedCategory')
        ->assertSet('showBlockedModal', false);

    expect($category->fresh()->is_active)->toBeFalse();
});

test('admin categories page uses the admin layout with sidebar', function () {
    $this->actingAs($this->admin);

    $response = $this->get(route('admin.categories.index'));

    $response->assertOk()
        ->assertSee(route('admin.dashboard'), false)
        ->assertSee('README')
        ->assertDontSee('Admin Playground')
        ->assertDontSee('Platform');
});

test('admin categories page supports switching between Vietnamese and English locales', function () {
    $this->actingAs($this->admin);

    $this->withSession(['locale' => 'en'])
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Product category management')
        ->assertSee('Add new category')
        ->assertSee('Category name & URL');

    $this->withSession(['locale' => 'vi'])
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Quản lý danh mục sản phẩm')
        ->assertSee('Thêm danh mục mới')
        ->assertSee('Tên danh mục & Đường dẫn')
        ->assertDontSee('Tên danh mục & Đường dẫn (Slug)')
        ->assertDontSee('Bảng điều khiển quản trị');
});

test('admin categories link to admin books filtered by category slug or id via URL', function () {
    $catA = Category::factory()->create(['name' => 'Danh mục Alpha', 'slug' => 'danh-muc-alpha']);
    $catB = Category::factory()->create(['name' => 'Danh mục Beta', 'slug' => 'danh-muc-beta']);

    Book::factory()->create([
        'category_id' => $catA->id,
        'title' => 'Alpha Unique Book Title',
    ]);
    Book::factory()->create([
        'category_id' => $catB->id,
        'title' => 'Beta Unique Book Title',
    ]);

    $slugFilterUrl = route('admin.books.index', ['category' => $catA->slug]);
    $idFilterUrl = route('admin.books.index', ['category' => $catA->id]);

    $this->actingAs($this->admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('href="'.$slugFilterUrl.'"', false);

    $this->actingAs($this->admin)
        ->get($slugFilterUrl)
        ->assertOk()
        ->assertSee('Alpha Unique Book Title')
        ->assertDontSee('Beta Unique Book Title');

    $this->actingAs($this->admin)
        ->get($idFilterUrl)
        ->assertOk()
        ->assertSee('Alpha Unique Book Title')
        ->assertDontSee('Beta Unique Book Title');
});
