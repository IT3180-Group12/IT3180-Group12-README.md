<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

test('sau khi migrate đã có sẵn ngưỡng sắp hết hàng mặc định là 5', function (): void {
    expect(Setting::get('low_stock_threshold'))->toBe('5')
        ->and(Setting::query()->where('key', 'low_stock_threshold')->count())->toBe(1);
});

test('đọc key chưa có thì trả giá trị mặc định truyền vào', function (): void {
    expect(Setting::get('khong_ton_tai'))->toBeNull()
        ->and(Setting::get('khong_ton_tai', 'mac-dinh'))->toBe('mac-dinh');
});

test('set thêm mới hoặc cập nhật đúng một bản ghi theo key', function (): void {
    Setting::set('low_stock_threshold', 8);
    Setting::set('cau_hinh_moi', 'abc');

    expect(Setting::query()->where('key', 'low_stock_threshold')->value('value'))->toBe('8')
        ->and(Setting::query()->where('key', 'low_stock_threshold')->count())->toBe(1)
        ->and(Setting::get('cau_hinh_moi'))->toBe('abc');
});

test('đổi giá trị xong đọc lại thấy ngay giá trị mới vì cache đã bị xóa', function (): void {
    // Đọc trước để giá trị cũ nằm trong cache
    expect(Setting::get('low_stock_threshold'))->toBe('5')
        ->and(Cache::has(Setting::cacheKey('low_stock_threshold')))->toBeTrue();

    Setting::set('low_stock_threshold', 12);

    expect(Setting::get('low_stock_threshold'))->toBe('12');
});

test('xóa bản ghi xong đọc lại thì trả giá trị mặc định', function (): void {
    expect(Setting::get('low_stock_threshold'))->toBe('5');

    Setting::query()->where('key', 'low_stock_threshold')->firstOrFail()->delete();

    expect(Setting::get('low_stock_threshold', 'mac-dinh'))->toBe('mac-dinh');
});

test('máy chưa có bảng settings thì trả giá trị mặc định thay vì báo lỗi', function (): void {
    // Giả lập "chưa migrate" bằng một CSDL SQLite rỗng trong bộ nhớ, không đụng tới CSDL test thật
    config(['database.connections.sqlite_rong' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    $defaultConnection = DB::getDefaultConnection();
    DB::setDefaultConnection('sqlite_rong');

    try {
        expect(Setting::get('low_stock_threshold', 'mac-dinh'))->toBe('mac-dinh');
    } finally {
        DB::setDefaultConnection($defaultConnection);
    }
})->skip(! extension_loaded('pdo_sqlite'), 'Cần extension pdo_sqlite để giả lập CSDL chưa migrate');
