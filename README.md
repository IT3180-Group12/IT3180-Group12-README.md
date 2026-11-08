# Book Store

Website bán sách online của Nhóm 12, học phần IT3180. Khách hàng xem/tìm sách, quản lý giỏ và đặt hàng; quản trị viên quản lý sách, danh mục, đơn và tồn kho. Thanh toán trong phạm vi là COD và QR chuyển khoản tĩnh; QR không tự xác minh đã nhận tiền.

Đây là README nền cho repository. Danh sách dưới đây là **phạm vi kế hoạch**, không phải tuyên bố tất cả chức năng đã hoàn thành. Theo dõi tiến độ thực tế bằng GitHub Issues/Projects và biên bản Sprint.

## Công nghệ

Laravel 13, PHP 8.3, MySQL 8, Nginx/PHP-FPM trên Ubuntu 24.04 hoặc WSL2; Blade, Livewire và Tailwind CSS. Composer 2 và npm quản lý dependencies. Nhóm chọn Node.js 24 LTS cho môi trường phát triển; lưu `.nvmrc` và ghi phiên bản npm thực tế khi bootstrap.

Ứng dụng dùng Session cho giao diện cùng domain, `customer/admin` cho tài khoản. Khách vãng lai là người chưa đăng nhập. Chưa cần tách SPA/REST API hoặc thêm JWT vào luồng web này.

## Cấu trúc

```text
IT3180-Group12-BookStore/
├── app/
│   ├── Models/
│   ├── Http/Controllers/
│   ├── Http/Requests/
│   ├── Http/Middleware/
│   ├── Policies/
│   └── Services/             # Chỉ thêm khi có nghiệp vụ cần dùng
├── bootstrap/
├── config/
├── database/                # migrations, seeders, factories
├── resources/views/         # Blade và UI Livewire theo starter kit
├── resources/css/
├── resources/js/
├── routes/web.php
├── public/                  # Web root duy nhất
├── storage/
├── tests/
├── .github/
├── docs/
├── infra/nginx/
├── Users/                   # Ghi chú của 8 thành viên
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── .env.example
├── .gitignore
├── CONTRIBUTING.md
└── README.md
```

Các thư mục framework do Laravel tạo ngay tại gốc repo. Bộ bổ sung này chỉ chứa tài liệu và cấu hình nhóm. Đọc [hướng dẫn khởi tạo](docs/setup.md) trước khi bootstrap, [quy tắc MVC](docs/architecture.md) để biết nơi đặt từng chức năng.

## Chạy dự án sau khi clone

Nếu đang dùng macOS và chưa cài PHP/Composer/Node/MySQL, đọc [hướng dẫn Mac từ đầu](docs/setup-macos.md). Với người đã có môi trường, dùng các bước clone/cài bên dưới. Không dùng lệnh apt/service trên macOS.

Thay `OWNER/REPO` bằng đường dẫn GitHub private của nhóm. Dùng tài khoản GitHub có quyền truy cập, không đặt token trong URL.

```bash
git clone https://github.com/OWNER/REPO.git book-store
cd book-store
php -v
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Tạo MySQL database/user riêng theo [setup.md](docs/setup.md), sửa `.env` của máy mình:

```dotenv
APP_NAME="Book Store"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=vi
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bookstore
DB_USERNAME=bookstore
DB_PASSWORD="MAT_KHAU_TREN_MAY_BAN"
SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

Giữ `APP_KEY` do `key:generate` tạo. Nếu mật khẩu có khoảng trắng hoặc dấu `#`, cần dấu ngoặc kép trong `.env`. Không commit `.env`.

```bash
php artisan config:clear
php artisan migrate
php artisan storage:link
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Mở `http://localhost:8000`. Đây là bước kiểm tra local; để demo đúng LEMP dùng [cấu hình Nginx](infra/nginx/bookstore.local.conf) và hướng dẫn ở `docs/setup.md`.

Nếu đang sửa CSS/JS, mở terminal thứ hai tại gốc repo và chạy `npm run dev`. Dừng Vite trước khi chuyển sang bản build tĩnh; nếu `public/hot` còn sót, xem mục xử lý lỗi trong setup.

Chỉ chạy `php artisan db:seed` sau khi nhóm đã có seeder dữ liệu giả và mô tả tác dụng. Không mặc định starter kit đã có tài khoản admin. Admin role, phân quyền và seed admin là công việc riêng; không công khai mật khẩu mẫu dùng chung.

`MAIL_MAILER=log` chỉ ghi email vào `storage/logs`, không gửi thư thật. TK-03 chỉ được nghiệm thu gửi email thật khi cấu hình mail và kiểm tra đầy đủ luồng.

## Kiểm tra trước Pull Request

Từ gốc repository:

```bash
composer validate --no-check-publish
php artisan route:list
php artisan test
./vendor/bin/pint --test
npm run build
```

Đọc `phpunit.xml` trước khi chạy test có database: dùng SQLite memory hoặc database `bookstore_test` riêng, không dùng database demo/production. Các test đặt hàng/khóa dòng phải chạy bổ sung trên MySQL 8; SQLite không thay thế kiểm tra tranh chấp tồn kho.

Từ gốc repo:

```bash
git status --short
git diff --check
git diff --cached --name-only
```

PR phải ghi kết quả đã chạy, liên kết Issue, có ít nhất một reviewer. Xem [CONTRIBUTING.md](CONTRIBUTING.md).

## Quy tắc dữ liệu và dependencies

- Commit migrations, seeders dùng dữ liệu giả, `composer.lock`, `package-lock.json`.
- Không commit `.env`, `vendor/`, `node_modules/`, log/cache, database local, upload thật hoặc dump khách hàng.
- `.env.example` giữ các khóa cấu hình cần thiết nhưng giá trị nhạy cảm phải trống.
- Ảnh mẫu có giấy phép lưu riêng dưới `public/images/demo/`, ghi nguồn; ảnh người dùng upload qua disk public nằm ở `storage/app/public/` và được bỏ qua bởi Git.
- Một migration mới cho mỗi thay đổi schema đã được chia sẻ. Không chạy `migrate:fresh` trên database dùng chung.

## Phân công và phạm vi

Theo tài liệu mô tả, các nhóm requirement là TK (tài khoản), SP (sách/danh mục), GH (giỏ), DH (đơn), QT (quản trị). Người phụ trách và reviewer của từng task nằm trong Issue, tránh suy luận quyền sở hữu code từ tên thư mục Users.

Sprint 1 tập trung môi trường, tài khoản và sách; Sprint 2 giỏ và đơn; Sprint 3 quản trị và hoàn thiện. Lịch chính thức cần nhóm đồng bộ với workbook, đặc biệt ngày Sprint 3.

## Tài liệu

- [Khởi tạo, cài đặt và LEMP](docs/setup.md)
- [Kiến trúc MVC và ánh xạ requirement](docs/architecture.md)
- [Quy trình Git và PR](CONTRIBUTING.md)
- [Nơi đặt tài liệu và bằng chứng](docs/README.md)
- [Tài liệu kỹ thuật tham khảo](docs/sources.md)

Repo private phục vụ học phần. Giữ giấy phép của Laravel/starter kit và tài nguyên bên thứ ba. Nhóm quyết định giấy phép cho phần code tự viết; không tự mặc định toàn bộ sản phẩm thuộc MIT.
