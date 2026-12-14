# Deployment Diagram — Website bán sách online README.md

Tài liệu mô tả kiến trúc triển khai môi trường chạy LEMP Stack (`infra/nginx/bookstore.local.conf`, `docs/setup.md`) và quy trình kiểm thử tự động CI trên GitHub Actions (`.github/workflows/tests.yml`).

## 1. DD-01 — Kiến trúc triển khai Runtime (LEMP Stack trên Ubuntu 24.04 / WSL2)

```mermaid
flowchart TB
    Client["Thiết bị người dùng (Chrome / Edge / Safari / Mobile Browser)"]

    subgraph HostNode["Execution Environment: Máy chủ Ubuntu 24.04 LTS / WSL2"]
        subgraph WebTier["Nginx Web Server (:80) / Local Dev (:8000)"]
            Nginx["Nginx (infra/nginx/bookstore.local.conf) -> /var/www/book-store/public"]
        end

        subgraph AppTier["PHP 8.3-FPM + Laravel 13 Application"]
            FPM["PHP-FPM Worker (unix:/run/php/php8.3-fpm.sock)"]
            Laravel["Laravel 13 Core (Controllers, Livewire, Fortify, Services)"]
            ViteAssets["Vite Static Bundle (public/build/manifest.json, Tailwind v4 CSS/JS)"]
            FileCache["File Cache & Storage (storage/app/public, storage/logs/laravel.log)"]
        end

        subgraph DataTier["Database Node (MySQL 8.0 / 8.4)"]
            MySQL[("MySQL Server (127.0.0.1:3306) - Schema bookstore (14 bảng)")]
        end
    end

    Client -->|"HTTP Request (Port 80 / 8000)"| Nginx
    Nginx -->|"Static Assets (.css, .js, .svg, .png)"| ViteAssets
    Nginx -->|"FastCGI (PHP Requests)"| FPM
    FPM --> Laravel
    Laravel -->|"Read / Write Uploads & Logs"| FileCache
    Laravel -->|"PDO MySQL (TCP 3306)"| MySQL
```

## 2. DD-02 — Hạ tầng kiểm thử tự động CI/CD (GitHub Actions)

```mermaid
flowchart LR
    Dev["Lập trình viên (Push nhánh / Mở PR vào main)"] -->|"Git Push / Pull Request"| GHA

    subgraph GHA["CI Runner: GitHub Actions (ubuntu-24.04)"]
        direction TB
        Env["Setup Runtime: PHP 8.3 (pdo_mysql, mysqli), Composer v2, Node.js 24 LTS"]
        Build["composer setup: composer install, npm ci, key:generate, npm run build"]
        Checks["composer ci:check: Pint (--test) -> PHPStan (Level 7) -> Pest (php artisan test)"]
        Env --> Build --> Checks
    end

    subgraph MySQLService["Service Container: mysql:8.0"]
        TestDB[("Database: testing_db (127.0.0.1:3306)")]
    end

    Checks <-->|"RefreshDatabase + TestDatabaseGuard"| TestDB
```

## 3. Thông số hạ tầng & bảo mật triển khai

| Thành phần | Cấu hình thực tế trong repo | Ghi chú |
| --- | --- | --- |
| **Web Server / Local Dev** | Nginx (`infra/nginx/bookstore.local.conf`) hoặc `php artisan serve --port=8000` | Web root trỏ duy nhất vào `public/`, chặn truy cập `.env` và file ẩn. |
| **Runtime** | PHP 8.3 (`mbstring`, `pdo_mysql`, `xml`, `gd`/`curl`), Node.js 24 LTS (`.nvmrc`) | Vite build tĩnh ra `public/build/`. |
| **Database** | MySQL 8 (`bookstore` khi chạy web; `bookstore_test` / `testing_db` khi test) | Bảo vệ bởi `TestDatabaseGuard` trong `tests/TestCase.php` tránh xóa nhầm DB chạy web. |
| **Session & Mail** | `SESSION_DRIVER=database` (bảng `sessions`), `MAIL_MAILER=log` | Lưu log ở `storage/logs/laravel.log`; phiên bản hiện tại chưa triển khai cloud công khai. |
