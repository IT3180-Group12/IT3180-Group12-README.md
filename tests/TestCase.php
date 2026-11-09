<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * Chốt an toàn: kiểm tra ngay sau khi Laravel khởi động, TRƯỚC khi
     * RefreshDatabase xóa và tạo lại bảng. Nếu DB không phải DB test (ví dụ do
     * `php artisan config:cache` làm bỏ qua phpunit.xml) thì dừng ngay.
     *
     * @return Application
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $config = $app['config'];
        $database = (string) $config->get('database.connections.'.$config->get('database.default').'.database');

        if (! in_array($database, ['bookstore_test', 'testing_db', ':memory:'], true)) {
            throw new \RuntimeException(
                "Từ chối chạy test trên database [{$database}]. Chạy `php artisan config:clear` rồi thử lại."
            );
        }

        return $app;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
