@extends('layouts.shop')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Tất cả sách</h1>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-700
                    dark:border-red-800 dark:bg-red-950 dark:text-red-300">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('books.index') }}"
          class="mb-6 grid gap-3 rounded-lg border border-zinc-200 p-4 sm:grid-cols-2 lg:grid-cols-5 dark:border-zinc-800">
        <input type="hidden" name="q" value="{{ request('q') }}">

        <div>
            <label for="category" class="mb-1 block text-xs font-medium">Danh mục</label>
            <select id="category" name="category"
                    class="w-full rounded-md border border-zinc-300 px-2 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                <option value="">Tất cả</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="publisher" class="mb-1 block text-xs font-medium">Nhà xuất bản</label>
            <select id="publisher" name="publisher"
                    class="w-full rounded-md border border-zinc-300 px-2 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                <option value="">Tất cả</option>
                @foreach ($publishers as $publisher)
                    <option value="{{ $publisher }}" @selected(request('publisher') === $publisher)>
                        {{ $publisher }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="min_price" class="mb-1 block text-xs font-medium">Giá từ (đ)</label>
            <input id="min_price" type="number" name="min_price" min="0" step="1000"
                   value="{{ request('min_price') }}"
                   class="w-full rounded-md border border-zinc-300 px-2 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
        </div>

        <div>
            <label for="max_price" class="mb-1 block text-xs font-medium">Giá đến (đ)</label>
            <input id="max_price" type="number" name="max_price" min="0" step="1000"
                   value="{{ request('max_price') }}"
                   class="w-full rounded-md border border-zinc-300 px-2 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
        </div>

        <div>
            <label for="sort" class="mb-1 block text-xs font-medium">Sắp xếp</label>
            <select id="sort" name="sort"
                    class="w-full rounded-md border border-zinc-300 px-2 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                <option value="newest" @selected(request('sort', 'newest') === 'newest')>Mới nhất</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Giá tăng dần</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Giá giảm dần</option>
                <option value="bestseller" @selected(request('sort') === 'bestseller')>Bán chạy</option>
            </select>
        </div>

        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit"
                    class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700
                           dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                Lọc
            </button>
            <a href="{{ route('books.index') }}"
               class="rounded-md border border-zinc-300 px-4 py-2 text-sm hover:bg-zinc-50
                      dark:border-zinc-700 dark:hover:bg-zinc-800">
                Xóa bộ lọc
            </a>
        </div>
    </form>

    @if ($books->isEmpty())
        <p class="rounded-lg border border-dashed border-zinc-300 p-10 text-center text-zinc-500 dark:border-zinc-700">
            @if (filled(request('q')))
                Không tìm thấy sách phù hợp với “{{ request('q') }}”. Thử từ khóa khác hoặc xóa bộ lọc nhé.
            @else
                Chưa có sách nào phù hợp. Thử xóa bộ lọc để xem toàn bộ.
            @endif
        </p>
    @else
        <p class="mb-4 text-sm text-zinc-500">Tìm thấy {{ $books->total() }} cuốn sách</p>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($books as $book)
                <x-book-card :book="$book" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $books->links('pagination::tailwind') }}
        </div>
    @endif
@endsection
