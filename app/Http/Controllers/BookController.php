<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    // Lay danh sach, loc theo the loai, NXB, trang thai
    public function index(Request $request): JsonResponse
    {
        $query = Book::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('publisher')) {
            $query->where('publisher', 'like', '%'.$request->input('publisher').'%');
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->latest()->paginate(15),
        ], 200);
    }

    // Them sach moi
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'publisher' => 'required|string|max:255',
            'isbn' => ['nullable', 'string', 'regex:/\A(?:[0-9]{10}|[0-9]{13})\z/', Rule::unique('books', 'isbn')],
            'publish_year' => 'required|integer|min:1900|max:'.now()->year,
            'pages' => 'required|integer|min:1',
            'price' => 'required|integer|min:1',
            'stock' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'cover_type' => 'nullable|in:paperback,hardcover',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $validated['slug'] = Str::slug($validated['title']).'-'.time();

        if ($request->hasFile('image')) {
            $imageFile = $request->file('image');
            if ($imageFile instanceof UploadedFile) {
                $path = $imageFile->store('books', 'public');
                if ($path !== false) {
                    $validated['image'] = $path;
                }
            }
        }

        $book = Book::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Thêm sách thành công',
            'data' => $book,
        ], 201);
    }

    // Lay thong tin 1 cuon sach
    public function show(int|string $id): JsonResponse
    {
        $book = Book::with('category')->findOrFail($id);

        return response()->json(['status' => 'success', 'data' => $book], 200);
    }

    // Cap nhat thong tin sach
    public function update(Request $request, int|string $id): JsonResponse
    {
        /** @var Book $book */
        $book = Book::findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'sometimes|required|exists:categories,id',
            'title' => 'sometimes|required|string|max:255',
            'author' => 'sometimes|required|string|max:255',
            'publisher' => 'sometimes|required|string|max:255',
            'isbn' => ['sometimes', 'nullable', 'string', 'regex:/\A(?:[0-9]{10}|[0-9]{13})\z/', Rule::unique('books', 'isbn')->ignore($book->id)],
            'publish_year' => 'sometimes|required|integer|min:1900|max:'.now()->year,
            'pages' => 'sometimes|required|integer|min:1',
            'price' => 'sometimes|required|integer|min:1',
            'stock' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'cover_type' => 'nullable|in:paperback,hardcover',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if (isset($validated['title']) && $validated['title'] !== $book->title) {
            $validated['slug'] = Str::slug($validated['title']).'-'.time();
        }

        $oldPath = $book->image;
        $newPath = null;
        unset($validated['image']);
        
        $imageFile = $request->file('image');
        
        if ($imageFile instanceof UploadedFile) {
            $path = $imageFile->store('books', 'public');
        
            abort_if($path === false, 500, 'Could not save the cover image.');
        
            $newPath = $path;
            $validated['image'] = $newPath;
        }
        
        try {
            $book->update($validated);
        } catch (\Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }
        
            throw $exception;
        }
        
        if ($newPath !== null && $oldPath !== null) {
            $oldPath = str_starts_with($oldPath, '/storage/')
                ? substr($oldPath, strlen('/storage/'))
                : $oldPath;
        
            if (str_starts_with($oldPath, 'books/')) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật thành công',
            'data' => $book,
        ], 200);
    }

    // Doi trang thai hien thi
    public function toggleStatus(int|string $id): JsonResponse
    {
        /** @var Book $book */
        $book = Book::findOrFail($id);
        $book->is_active = ! $book->is_active;
        $book->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Đổi trạng thái hiển thị thành công',
            'data' => ['id' => $book->id, 'is_active' => $book->is_active],
        ], 200);
    }
}
