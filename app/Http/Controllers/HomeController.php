<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\OrderItem;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $publishers = Book::query()
            ->visibleToCustomers()
            ->whereNotNull('publisher')
            ->where('publisher', '!=', '')
            ->distinct()
            ->orderBy('publisher')
            ->pluck('publisher');

        $books = Book::query()
            ->visibleToCustomers()
            ->with(['category', 'covers'])
            ->select('books.*')
            ->selectSub(
                OrderItem::query()
                    ->selectRaw('COALESCE(SUM(order_items.quantity), 0)')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->whereColumn('order_items.book_id', 'books.id')
                    ->where('orders.status', '!=', 'cancelled'),
                'sold'
            )
            ->orderByDesc('books.id')
            ->get();

        return view('welcome', [
            'categories' => $categories,
            'publishers' => $publishers,
            'books' => $books,
        ]);
    }
}
