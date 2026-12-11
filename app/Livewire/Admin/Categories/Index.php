<?php

namespace App\Livewire\Admin\Categories;

use App\Models\Category;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Quản lý danh mục sản phẩm')]
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    // Form fields for Create / Edit
    public ?int $editingCategoryId = null;

    public string $name = '';

    public string $slug = '';

    public bool $is_active = true;

    // Delete handling (BR-09)
    public ?int $deletingCategoryId = null;

    public string $deletingCategoryName = '';

    public ?int $blockedCategoryId = null;

    public string $blockedCategoryName = '';

    public int $blockedCategoryBooksCount = 0;

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public bool $showDeleteModal = false;

    public bool $showBlockedModal = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Category::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedName(): void
    {
        $this->slug = Str::slug($this->name);
    }

    public function openCreateModal(): void
    {
        $this->authorize('create', Category::class);

        $this->resetValidation();
        $this->reset(['editingCategoryId', 'name', 'slug']);
        $this->is_active = true;
        $this->showCreateModal = true;
    }

    public function createCategory(): void
    {
        $this->authorize('create', Category::class);

        // 1. Chuẩn hóa name và slug TRƯỚC KHI validate
        $this->name = trim((string) preg_replace('/\s+/', ' ', $this->name));
        $this->slug = $this->slug !== ''
            ? Str::slug($this->slug)
            : Str::slug($this->name);

        // 2. Validate trên dữ liệu đã chuẩn hóa
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'unique:categories,name'],
            'slug' => ['required', 'string', 'min:2', 'max:255', 'unique:categories,slug'],
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Tên danh mục là bắt buộc.',
            'name.min' => 'Tên danh mục phải có ít nhất :min ký tự.',
            'name.max' => 'Tên danh mục không được vượt quá :max ký tự.',
            'name.unique' => 'Tên danh mục này đã tồn tại trong hệ thống.',
            'slug.required' => 'Đường dẫn (slug) không được để trống hoặc chỉ chứa ký tự đặc biệt.',
            'slug.min' => 'Đường dẫn (slug) phải có ít nhất :min ký tự.',
            'slug.max' => 'Đường dẫn (slug) không được vượt quá :max ký tự.',
            'slug.unique' => 'Đường dẫn (slug) này đã tồn tại trong hệ thống.',
        ]);

        // 3. Lưu chính xác giá trị đã validate
        Category::create([
            'name' => $this->name,
            'slug' => $this->slug,
            'is_active' => $this->is_active,
        ]);

        $this->showCreateModal = false;
        $this->reset(['name', 'slug', 'is_active']);

        Flux::toast(
            heading: 'Thành công',
            text: 'Đã tạo danh mục mới thành công.',
            variant: 'success'
        );
    }

    public function openEditModal(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $this->authorize('update', $category);

        $this->resetValidation();

        $this->editingCategoryId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->is_active = $category->is_active;

        $this->showEditModal = true;
    }

    public function updateCategory(): void
    {
        if (! $this->editingCategoryId) {
            return;
        }

        $category = Category::findOrFail($this->editingCategoryId);
        $this->authorize('update', $category);

        // 1. Chuẩn hóa name và slug TRƯỚC KHI validate
        $this->name = trim((string) preg_replace('/\s+/', ' ', $this->name));
        $this->slug = $this->slug !== ''
            ? Str::slug($this->slug)
            : Str::slug($this->name);

        // 2. Validate trên dữ liệu đã chuẩn hóa
        $this->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'slug' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('categories', 'slug')->ignore($category->id),
            ],
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Tên danh mục là bắt buộc.',
            'name.min' => 'Tên danh mục phải có ít nhất :min ký tự.',
            'name.max' => 'Tên danh mục không được vượt quá :max ký tự.',
            'name.unique' => 'Tên danh mục này đã tồn tại trong hệ thống.',
            'slug.required' => 'Đường dẫn (slug) không được để trống hoặc chỉ chứa ký tự đặc biệt.',
            'slug.min' => 'Đường dẫn (slug) phải có ít nhất :min ký tự.',
            'slug.max' => 'Đường dẫn (slug) không được vượt quá :max ký tự.',
            'slug.unique' => 'Đường dẫn (slug) này đã tồn tại trong hệ thống.',
        ]);

        // 3. Cập nhật chính xác giá trị đã validate
        $category->update([
            'name' => $this->name,
            'slug' => $this->slug,
            'is_active' => $this->is_active,
        ]);

        $this->showEditModal = false;
        $this->reset(['editingCategoryId', 'name', 'slug', 'is_active']);

        Flux::toast(
            heading: 'Thành công',
            text: 'Cập nhật danh mục thành công.',
            variant: 'success'
        );
    }

    public function toggleStatus(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $this->authorize('update', $category);

        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        $message = $category->is_active
            ? "Đã hiển thị danh mục '{$category->name}'."
            : "Đã ẩn danh mục '{$category->name}'. Sách thuộc danh mục sẽ tạm ẩn với khách (BR-09).";

        Flux::toast(
            heading: 'Trạng thái danh mục',
            text: $message,
            variant: $category->is_active ? 'success' : 'warning'
        );
    }

    public function confirmDelete(int $categoryId): void
    {
        $category = Category::withCount('books')->findOrFail($categoryId);
        $this->authorize('update', $category);

        if (! $category->canBeDeleted()) {
            // Chặn xóa theo BR-09 vì đang có sách
            $this->blockedCategoryId = $category->id;
            $this->blockedCategoryName = $category->name;
            $this->blockedCategoryBooksCount = $category->books_count ?? $category->books()->count();
            $this->showBlockedModal = true;

            return;
        }

        // Cho phép xác nhận xóa nếu không có sách
        $this->deletingCategoryId = $category->id;
        $this->deletingCategoryName = $category->name;
        $this->showDeleteModal = true;
    }

    public function deleteCategory(): void
    {
        if (! $this->deletingCategoryId) {
            return;
        }

        $category = Category::findOrFail($this->deletingCategoryId);
        $this->authorize('delete', $category);

        $category->delete();
        $this->showDeleteModal = false;
        $this->reset(['deletingCategoryId', 'deletingCategoryName']);

        Flux::toast(
            heading: 'Thành công',
            text: 'Đã xóa danh mục thành công.',
            variant: 'success'
        );
    }

    public function hideBlockedCategory(): void
    {
        if (! $this->blockedCategoryId) {
            return;
        }

        $category = Category::findOrFail($this->blockedCategoryId);
        $this->authorize('update', $category);

        $category->update(['is_active' => false]);

        $this->showBlockedModal = false;
        $this->reset(['blockedCategoryId', 'blockedCategoryName', 'blockedCategoryBooksCount']);

        Flux::toast(
            heading: __('Category hidden'),
            text: __('Category ":name" has been hidden. Its books will no longer appear to customers.', ['name' => $category->name]),
            variant: 'info'
        );
    }

    public function render(): View
    {
        $this->authorize('viewAny', Category::class);

        $categoriesQuery = Category::withCount('books')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('slug', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->statusFilter === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($this->statusFilter === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->orderByDesc('id');

        /** @var LengthAwarePaginator<int, Category> $categories */
        $categories = $categoriesQuery->paginate(10);

        $totalCategories = Category::count();
        $activeCategories = Category::where('is_active', true)->count();
        $inactiveCategories = Category::where('is_active', false)->count();

        return view('livewire.admin.categories.index', [
            'categories' => $categories,
            'totalCategories' => $totalCategories,
            'activeCategories' => $activeCategories,
            'inactiveCategories' => $inactiveCategories,
        ]);
    }
}
