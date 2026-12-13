<?php

namespace App\Livewire\Admin\Categories;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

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

    // Delete handling
    public ?int $deletingCategoryId = null;

    public string $deletingCategoryName = '';

    public ?int $blockedCategoryId = null;

    public string $blockedCategoryName = '';

    public int $blockedCategoryBooksCount = 0;

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public bool $showDeleteModal = false;

    public bool $showBlockedModal = false;

    public ?string $feedbackMessage = null;

    public string $feedbackType = 'success';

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

    public function dismissFeedback(): void
    {
        $this->feedbackMessage = null;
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

        $this->normalizeAndValidateCategory();

        Category::create([
            'name' => $this->name,
            'slug' => $this->slug,
            'is_active' => $this->is_active,
        ]);

        $this->showCreateModal = false;
        $this->reset(['name', 'slug', 'is_active']);

        $this->flashFeedback(__('Category created successfully.'));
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

        $this->normalizeAndValidateCategory($category->id);

        $category->update([
            'name' => $this->name,
            'slug' => $this->slug,
            'is_active' => $this->is_active,
        ]);

        $this->showEditModal = false;
        $this->reset(['editingCategoryId', 'name', 'slug', 'is_active']);

        $this->flashFeedback(__('Category updated successfully.'));
    }

    public function toggleStatus(int $categoryId): void
    {
        $category = Category::findOrFail($categoryId);
        $this->authorize('update', $category);

        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        $message = $category->is_active
            ? __('Category ":name" is now visible.', ['name' => $category->name])
            : __('Category ":name" has been hidden. Its books will no longer appear to customers.', ['name' => $category->name]);

        $this->flashFeedback($message, $category->is_active ? 'success' : 'warning');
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

        $this->flashFeedback(__('Category deleted successfully.'));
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

        $this->flashFeedback(
            __('Category ":name" has been hidden. Its books will no longer appear to customers.', ['name' => $category->name]),
            'info'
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

    /**
     * Chuẩn hóa name/slug rồi kiểm tra hợp lệ trước khi lưu.
     */
    private function normalizeAndValidateCategory(?int $ignoreCategoryId = null): void
    {
        $this->name = trim((string) preg_replace('/\s+/', ' ', $this->name));
        $this->slug = $this->slug !== ''
            ? Str::slug($this->slug)
            : Str::slug($this->name);

        $uniqueNameRule = Rule::unique('categories', 'name');
        $uniqueSlugRule = Rule::unique('categories', 'slug');

        if ($ignoreCategoryId !== null) {
            $uniqueNameRule = $uniqueNameRule->ignore($ignoreCategoryId);
            $uniqueSlugRule = $uniqueSlugRule->ignore($ignoreCategoryId);
        }

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', $uniqueNameRule],
            'slug' => ['required', 'string', 'min:2', 'max:255', $uniqueSlugRule],
            'is_active' => ['boolean'],
        ], [
            'name.required' => __('Category name is required.'),
            'name.min' => __('Category name must be at least :min characters.'),
            'name.max' => __('Category name may not exceed :max characters.'),
            'name.unique' => __('This category name already exists.'),
            'slug.required' => __('Slug cannot be empty or contain only special characters.'),
            'slug.min' => __('Slug must be at least :min characters.'),
            'slug.max' => __('Slug may not exceed :max characters.'),
            'slug.unique' => __('This slug already exists.'),
        ]);
    }

    private function flashFeedback(string $message, string $type = 'success'): void
    {
        $this->feedbackMessage = $message;
        $this->feedbackType = $type;
    }
}
