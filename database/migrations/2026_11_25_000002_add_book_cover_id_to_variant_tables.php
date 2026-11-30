<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. cart_items: thêm book_cover_id và chuyển UNIQUE sang (cart_id, book_cover_id)
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('book_cover_id')->nullable()->after('book_id');
        });

        DB::statement('
            UPDATE cart_items ci
            INNER JOIN (
                SELECT book_id, MIN(id) AS default_cover_id
                FROM book_covers
                GROUP BY book_id
            ) bc ON bc.book_id = ci.book_id
            SET ci.book_cover_id = bc.default_cover_id
            WHERE ci.book_cover_id IS NULL
        ');

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('book_cover_id')->nullable(false)->change();
            $table->foreign('book_cover_id')->references('id')->on('book_covers')->cascadeOnDelete();
            $table->unique(['cart_id', 'book_cover_id']);
        });

        // Tạo unique mới trước rồi mới xóa unique cũ để giữ index cho FK cart_id trên MySQL 8
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropUnique(['cart_id', 'book_id']);
        });

        // 2. order_items: thêm book_cover_id, snapshot cover_type và chuyển UNIQUE sang (order_id, book_cover_id)
        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('book_cover_id')->nullable()->after('book_id');
            $table->string('cover_type', 50)->nullable()->after('book_title');
        });

        DB::statement('
            UPDATE order_items oi
            INNER JOIN (
                SELECT bc1.book_id, bc1.id AS default_cover_id, bc1.cover_type
                FROM book_covers bc1
                INNER JOIN (
                    SELECT book_id, MIN(id) AS min_id
                    FROM book_covers
                    GROUP BY book_id
                ) bc2 ON bc2.min_id = bc1.id
            ) bc ON bc.book_id = oi.book_id
            SET oi.book_cover_id = COALESCE(oi.book_cover_id, bc.default_cover_id),
                oi.cover_type = COALESCE(oi.cover_type, bc.cover_type)
            WHERE oi.book_cover_id IS NULL OR oi.cover_type IS NULL
        ');

        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('book_cover_id')->nullable(false)->change();
            $table->string('cover_type', 50)->nullable(false)->change();
            $table->foreign('book_cover_id')->references('id')->on('book_covers')->restrictOnDelete();
            $table->unique(['order_id', 'book_cover_id']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropUnique(['order_id', 'book_id']);
        });

        // 3. stock_movements: thêm book_cover_id để đối soát kho theo từng biến thể
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->unsignedBigInteger('book_cover_id')->nullable()->after('book_id');
        });

        DB::statement('
            UPDATE stock_movements sm
            INNER JOIN (
                SELECT book_id, MIN(id) AS default_cover_id
                FROM book_covers
                GROUP BY book_id
            ) bc ON bc.book_id = sm.book_id
            SET sm.book_cover_id = bc.default_cover_id
            WHERE sm.book_cover_id IS NULL
        ');

        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->unsignedBigInteger('book_cover_id')->nullable(false)->change();
            $table->foreign('book_cover_id')->references('id')->on('book_covers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropForeign(['book_cover_id']);
            $table->dropColumn('book_cover_id');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->unique(['order_id', 'book_id']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropForeign(['book_cover_id']);
            $table->dropUnique(['order_id', 'book_cover_id']);
            $table->dropColumn(['book_cover_id', 'cover_type']);
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unique(['cart_id', 'book_id']);
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropForeign(['book_cover_id']);
            $table->dropUnique(['cart_id', 'book_cover_id']);
            $table->dropColumn('book_cover_id');
        });
    }
};
