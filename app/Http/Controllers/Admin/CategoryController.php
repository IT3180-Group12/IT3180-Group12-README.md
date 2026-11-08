<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View|JsonResponse
    {
        $categories = Category::withCount('books')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->input('search').'%')
                    ->orWhere('slug', 'like', '%'.$request->input('search').'%');
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                if ($request->input('status') === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->input('status') === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderByDesc('id')
            ->paginate(15);

        if ($request->wantsJson()) {
            return response()->json($categories);
        }

        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse|JsonResponse
    {
        $category = Category::create([
            'name' => (string) $request->input('name'),
            'slug' => (string) $request->input('slug'),
            'is_active' => (bool) $request->input('is_active', true),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Tạo danh mục mới thành công.',
                'category' => $category,
            ], 201);
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Tạo danh mục mới thành công.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse|JsonResponse
    {
        $category->update([
            'name' => (string) $request->input('name'),
            'slug' => (string) $request->input('slug'),
            'is_active' => (bool) $request->input('is_active', $category->is_active),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Cập nhật danh mục thành công.',
                'category' => $category,
            ]);
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Cập nhật danh mục thành công.');
    }

    /**
     * Remove the specified resource from storage.
     * Quy tắc BR-09: Kiểm tra ràng buộc khóa ngoại trước khi xóa danh mục.
     */
    public function destroy(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        if (! $category->canBeDeleted()) {
            $booksCount = $category->books()->count();
            $errorMessage = "Không thể xóa danh mục '{$category->name}' vì đang có {$booksCount} cuốn sách thuộc danh mục. Theo quy tắc hệ thống (BR-09), bạn chỉ có thể chuyển sang trạng thái Ẩn.";

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => $errorMessage,
                    'error' => 'BR-09_RESTRICTION',
                    'books_count' => $booksCount,
                ], 422);
            }

            return redirect()->back()
                ->with('error', $errorMessage);
        }

        $category->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Đã xóa danh mục thành công.',
            ]);
        }

        return redirect()->route('admin.categories.index')
            ->with('success', 'Đã xóa danh mục thành công.');
    }

    /**
     * Toggle active status (Ẩn / Hiện danh mục)
     */
    public function toggleActive(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        $message = $category->is_active
            ? "Đã hiển thị danh mục '{$category->name}'."
            : "Đã ẩn danh mục '{$category->name}'. Các sách thuộc danh mục này sẽ tạm ẩn với khách hàng (BR-09).";

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'is_active' => $category->is_active,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
