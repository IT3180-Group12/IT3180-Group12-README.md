<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Thêm mã đơn theo BR-10 (BS + yyMMdd + 4 số thứ tự trong ngày) và token chống đặt trùng.
     */
    public function up(): void
    {
        // 1. Thêm cột, tạm cho phép NULL vì các đơn cũ chưa có mã
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('code', 12)->nullable()->after('id');
            $table->string('checkout_token', 64)->nullable()->after('code');
        });

        // 2. Cấp mã cho đơn đã có: đánh số theo ngày đặt (giờ Việt Nam), đơn cũ hơn nhận số nhỏ hơn
        $sequenceByDay = [];

        DB::table('orders')
            ->select(['id', 'created_at'])
            ->orderBy('id')
            ->each(function (stdClass $order) use (&$sequenceByDay): void {
                $day = $order->created_at !== null
                    ? Carbon::parse($order->created_at, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('ymd')
                    : now('Asia/Ho_Chi_Minh')->format('ymd');

                $sequenceByDay[$day] = ($sequenceByDay[$day] ?? 0) + 1;

                DB::table('orders')
                    ->where('id', $order->id)
                    ->update(['code' => 'BS'.$day.str_pad((string) $sequenceByDay[$day], 4, '0', STR_PAD_LEFT)]);
            });

        // 3. Mọi đơn đã có mã: bắt buộc NOT NULL và duy nhất
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('code', 12)->nullable(false)->change();
            $table->unique('code');
            $table->unique('checkout_token');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropUnique(['checkout_token']);
            $table->dropColumn(['code', 'checkout_token']);
        });
    }
};
