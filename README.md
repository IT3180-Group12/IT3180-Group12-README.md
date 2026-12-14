# README.md

Website bán sách online của Nhóm 12.

Đây là README nền cho repository. Danh sách dưới đây là **phạm vi kế hoạch**, không phải tuyên bố tất cả chức năng đã hoàn thành.

## Công nghệ

Laravel 13, PHP 8.3, MySQL 8, Nginx/PHP-FPM trên Ubuntu 24.04 hoặc WSL2; Blade, Livewire và Tailwind CSS. Composer 2 và npm quản lý dependencies. Nhóm chọn Node.js 24 LTS cho môi trường phát triển; lưu `.nvmrc` và ghi phiên bản npm thực tế khi bootstrap.

Ứng dụng dùng Session cho giao diện cùng domain, `customer/admin` cho tài khoản. Khách vãng lai là người chưa đăng nhập.

## Cấu trúc

```text
IT3180-Group12-BookStore/
├── app/
│   ├── Actions/Fortify/          # Hành động của Fortify: tạo tài khoản khi đăng ký, đặt lại mật khẩu
│   ├── Concerns/                 # Luật validate dùng chung (mật khẩu, hồ sơ, số điện thoại)
│   ├── Exceptions/               # Lỗi nghiệp vụ: đặt hàng, hủy đơn, chuyển trạng thái đơn sai
│   ├── Http/
│   │   ├── Controllers/          # Trang phía khách: trang chủ, danh mục sách, giỏ, thanh toán, hủy đơn, wishlist, tài khoản
│   │   │   └── Admin/            # Controller của khu quản trị (sách, loại bìa)
│   │   ├── Middleware/           # SetLocale (đổi VI/EN), ConfineAdminToPanel (admin chỉ dùng trang quản trị)
│   │   ├── Requests/             # Form Request validate dữ liệu gửi lên (lọc sách, đặt hàng, admin)
│   │   └── Responses/            # LoginResponse: đăng nhập xong khách về trang chủ, admin vào /admin
│   ├── Listeners/                # MergeSessionCartOnLogin: gộp giỏ khách vãng lai vào tài khoản khi đăng nhập
│   ├── Livewire/
│   │   ├── Admin/                # Trang quản trị: Tổng quan, Sách, Danh mục, Đơn hàng, Tài khoản admin
│   │   ├── Books/                # PurchaseBox (chọn bìa, thêm giỏ, mua ngay), RatingBox (đánh giá sách)
│   │   ├── Cart/                 # CartPage (trang giỏ hàng), MiniCart (giỏ thu gọn trên header)
│   │   ├── Checkout/             # AddressSelector: chọn/thêm địa chỉ ở trang thanh toán
│   │   └── Actions/              # Logout
│   ├── Models/                   # Eloquent model: User, Address, Category, Book, BookCover, Cart, CartItem,
│   │                             #   Order, OrderItem, StockMovement, BookRating, WishlistItem
│   ├── Policies/                 # CategoryPolicy: quyền thao tác danh mục
│   ├── Providers/                # AppServiceProvider (Gate admin), FortifyServiceProvider (view, giới hạn đăng nhập BR-13)
│   └── Services/                 # Nghiệp vụ chính, chạy trong transaction:
│                                 #   BookCoverService (tồn kho theo loại bìa + lịch sử kho), CartService,
│                                 #   OrderService (đặt/hủy đơn), OrderStatusService (admin đổi trạng thái, BR-11),
│                                 #   PaymentService (COD/QR), BookRatingService
├── bootstrap/                    # Khởi động Laravel: đăng ký middleware, provider
├── config/                       # Cấu hình; bookstore.php chứa phí vận chuyển, fortify.php bật/tắt tính năng đăng nhập
├── database/
│   ├── factories/                # Sinh dữ liệu giả cho test
│   ├── migrations/               # Tạo/sửa bảng CSDL theo ERD
│   └── seeders/                  # Dữ liệu mẫu: tài khoản, danh mục, sách, địa chỉ, đơn hàng, đánh giá
├── docs/
│   ├── requirements/             # SRS, Product Backlog, Product Vision (bản .md và .docx)
│   ├── architecture/             # ERD và sơ đồ UML
│   ├── design/                   # Theme màu và quy ước UI/i18n
│   ├── testing/                  # Hướng dẫn test, test case Sprint 2–3, báo cáo thực thi, báo cáo lỗi
│   ├── ui-mockups/               # Ảnh mockup giao diện
│   ├── planning/, reviews/       # Kế hoạch sprint, biên bản review
│   ├── setup.md, setup-macos.md  # Hướng dẫn cài môi trường (Ubuntu/WSL2, macOS)
│   └── architecture.md           # Quy tắc MVC: đặt code mới ở đâu
├── infra/nginx/                  # Cấu hình Nginx mẫu (bookstore.local.conf)
├── lang/vi.json                  # Bản dịch tiếng Việt; code dùng key tiếng Anh qua __()
├── public/                       # Web root duy nhất: index.php, favicon, ảnh tĩnh, robots.txt
├── resources/
│   ├── css/                      # Tailwind và token màu (app.css)
│   ├── js/                       # JavaScript giao diện
│   └── views/
│       ├── layouts/              # shop (phía khách), admin (khu quản trị có sidebar), app/auth (Flux, đăng nhập)
│       ├── livewire/             # View của các component Livewire (admin, auth, books, cart, checkout)
│       ├── books/, cart/, checkout/, orders/, wishlist/   # Trang phía khách
│       ├── admin/                # Trang bọc của khu quản trị (sách, danh mục)
│       ├── components/, partials/                         # Thành phần dùng lại: thẻ sách, nút yêu thích, tab tài khoản
│       ├── dashboard.blade.php   # Trang tài khoản khách hàng
│       └── welcome.blade.php     # Trang chủ
├── routes/
│   ├── web.php                   # Toàn bộ route web (khách, tài khoản, quản trị, link cũ tiếng Việt → 301)
│   └── console.php               # Lệnh artisan tự định nghĩa
├── storage/                      # File upload (ảnh bìa, ảnh đại diện), log, cache; không commit
├── tests/
│   ├── Feature/                  # Test chức năng theo module: Admin, Auth, Books, Cart, Checkout, Dashboard, Orders, I18n…
│   ├── Unit/                     # Test đơn vị cho Services
│   ├── Support/                  # TestDatabaseGuard: chặn chạy test nhầm vào CSDL thật
│   └── Pest.php, TestCase.php    # Cấu hình Pest và helper dùng chung
├── Users/                        # Ghi chú cá nhân của 8 thành viên
├── .github/
│   ├── workflows/tests.yml       # CI: Pint → PHPStan → build → Pest cho mọi PR
│   ├── ISSUE_TEMPLATE/           # Mẫu Issue (bug, task)
│   ├── pull_request_template.md  # Mẫu mô tả PR và checklist
│   └── dependabot.yml            # Tự mở PR cập nhật GitHub Actions
├── artisan                       # CLI của Laravel
├── composer.json, composer.lock  # Thư viện PHP; script composer test / composer lint
├── package.json, package-lock.json, vite.config.js   # Thư viện front-end và build Vite
├── phpstan.neon                  # Cấu hình phân tích tĩnh PHPStan (level 7)
├── phpunit.xml                   # Cấu hình chạy test (CSDL bookstore_test)
├── pint.json                     # Quy tắc định dạng code của Pint
├── .env.example                  # Mẫu biến môi trường (DB, phí ship, ADMIN_PASSWORD…); copy thành .env
├── .editorconfig, .gitattributes, .gitignore, .npmrc, .nvmrc   # Cấu hình editor, Git, npm, phiên bản Node
├── CONTRIBUTING.md               # Quy trình nhánh/commit/PR, Definition of Done
└── README.md
```

Cấu trúc theo chuẩn Laravel: xử lý nghiệp vụ đặt trong `app/Services`, giao diện tương tác dùng Livewire (`app/Livewire` và `resources/views/livewire`), còn controller chỉ nhận request rồi gọi service. Đọc [hướng dẫn khởi tạo](docs/setup.md) trước khi chạy dự án, và [quy tắc MVC](docs/architecture.md) để biết nơi đặt từng chức năng.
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

