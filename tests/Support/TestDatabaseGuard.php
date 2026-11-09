<?php

namespace Tests\Support;

use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Application;
use RuntimeException;

/**
 * Chốt an toàn: chỉ cho chạy test trên database dành riêng cho test,
 * tránh RefreshDatabase xóa bảng của database web (`bookstore`).
 */
final class TestDatabaseGuard
{
    public const ALLOWED = ['bookstore_test', 'testing_db', ':memory:'];

    public static function ensureSafe(Application $app, ?string $connection = null): void
    {
        /** @var DatabaseManager $db */
        $db = $app->make('db');

        $conn = $db->connection($connection);
        $dbName = (string) $conn->getDatabaseName();

        if (! in_array($dbName, self::ALLOWED, true)) {
            throw new RuntimeException(
                "Từ chối chạy test trên database [{$dbName}]. Kiểm tra DB_URL/DB_DATABASE rồi chạy `php artisan config:clear`."
            );
        }
    }
}
