<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use Tests\Support\TestDatabaseGuard;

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

        TestDatabaseGuard::ensureSafe($app);

        return $app;
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
