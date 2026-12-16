<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Cấu hình nhẹ dạng key / value mà Admin chỉnh được (QT-02 / M16), ví dụ low_stock_threshold.
 *
 * Giá trị được cache theo từng key và tự xóa cache khi bản ghi được lưu hoặc xóa,
 * nên đọc nhiều lần trong một request (vòng lặp Blade) không tốn thêm truy vấn.
 */
class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            Cache::forget(self::cacheKey($setting->key));
        });

        static::deleted(function (self $setting): void {
            Cache::forget(self::cacheKey($setting->key));
        });
    }

    /**
     * Đọc giá trị theo key; không có key (hoặc chưa có bảng settings) thì trả $default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $value = Cache::rememberForever(
                self::cacheKey($key),
                fn (): ?string => static::query()->where('key', $key)->value('value'),
            );
        } catch (QueryException) {
            // Máy chưa chạy migration tạo bảng settings: dùng giá trị mặc định thay vì làm sập trang
            return $default;
        }

        return $value ?? $default;
    }

    /**
     * Ghi (thêm mới hoặc cập nhật) giá trị cho key.
     */
    public static function set(string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value],
        );
    }

    public static function cacheKey(string $key): string
    {
        return 'settings.'.$key;
    }
}
