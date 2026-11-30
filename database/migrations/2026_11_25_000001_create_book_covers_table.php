<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_covers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->string('cover_type', 50);
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();

            $table->unique(['book_id', 'cover_type']);
        });

        $books = DB::table('books')
            ->select('id', 'cover_type', 'price', 'stock', 'created_at', 'updated_at')
            ->orderBy('id')
            ->get();

        if ($books->isNotEmpty()) {
            $now = now();
            $rows = $books->map(function (stdClass $book) use ($now): array {
                $coverType = is_string($book->cover_type) && $book->cover_type !== ''
                    ? $book->cover_type
                    : 'paperback';

                return [
                    'book_id' => $book->id,
                    'cover_type' => $coverType,
                    'price' => $book->price,
                    'stock' => $book->stock,
                    'created_at' => $book->created_at ?? $now,
                    'updated_at' => $book->updated_at ?? $now,
                ];
            })->all();

            DB::table('book_covers')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_covers');
    }
};
