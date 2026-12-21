<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    /**
     * NFR-SEO-01: Tạo sitemap.xml động liệt kê trang chủ, danh mục và sách đang hiển thị.
     */
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('books.index'), 'lastmod' => null],
        ];

        $categories = Category::query()
            ->active()
            ->orderBy('id')
            ->get(['slug', 'updated_at']);

        foreach ($categories as $category) {
            $urls[] = [
                'loc' => route('categories.show', $category->slug),
                'lastmod' => $category->updated_at,
            ];
        }

        $books = Book::query()
            ->visibleToCustomers()
            ->orderBy('id')
            ->get(['slug', 'updated_at']);

        foreach ($books as $book) {
            $urls[] = [
                'loc' => route('books.show', $book->slug),
                'lastmod' => $book->updated_at,
            ];
        }

        $entries = array_map(function (array $entry): string {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lastmodTag = $entry['lastmod'] instanceof Carbon
                ? '<lastmod>'.htmlspecialchars($entry['lastmod']->toAtomString(), ENT_XML1 | ENT_QUOTES, 'UTF-8').'</lastmod>'
                : '';

            return "    <url><loc>{$loc}</loc>{$lastmodTag}</url>";
        }, $urls);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            .implode("\n", $entries)."\n"
            ."</urlset>\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
