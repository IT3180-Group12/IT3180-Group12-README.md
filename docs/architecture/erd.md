# ERD 

## Mục lục
- [Sơ đồ thực thể](#sơ-đồ-thực-thể)
- [Thống kê các quan hệ](#thống-kê-các-quan-hệ)
- [Danh sách các bảng](#danh-sách-các-bảng)
- [Giá trị các cột](#giá-trị-các-cột)
- [Ví dụ code khởi tạo bảng users](#ví-dụ-code-khởi-tạo-bảng-users)

## Sơ đồ thực thể
PK = khóa chính, FK = khóa ngoại, UK = khóa duy nhất (unique)

```mermaid
erDiagram
    users ||--o{ addresses : "có"
    users ||--o| carts : "sở hữu"
    users ||--o{ orders : "đặt"
    users |o--o{ stock_movements : "thao tác"
    carts ||--o{ cart_items : "gồm"
    categories ||--o{ books : "chứa"
    books ||--o{ cart_items : "được thêm vào"
    books ||--o{ order_items : "được mua trong"
    books ||--o{ stock_movements : "thay đổi tồn"
    orders ||--|{ order_items : "gồm"
    orders |o--o{ stock_movements : "sinh ra"

    users {
        bigint id PK
        varchar username
        varchar password "đã băm"
        varchar name
        varchar email UK
        varchar phone "nullable"
        enum role "customer | admin"
        timestamp created_at
        timestamp updated_at
    }
    addresses {
        bigint id PK
        bigint user_id FK
        varchar recipient_name
        varchar phone
        varchar street "số nhà, tên đường"
        varchar ward "xã/phường/đặc khu"
        varchar province "tỉnh/thành phố"
        boolean is_default
        timestamp created_at
        timestamp updated_at
    }
    carts {
        bigint id PK
        bigint user_id FK, UK
    }
    cart_items {
        bigint id PK
        bigint cart_id FK "UK(cart_id, book_id)"
        bigint book_id FK "UK(cart_id, book_id)"
        int quantity
        timestamp created_at
        timestamp updated_at
    }
    categories {
        bigint id PK
        varchar name
        varchar slug UK
        timestamp created_at
        timestamp updated_at
    }
    books {
        bigint id PK
        bigint category_id FK
        varchar title
        varchar slug UK
        varchar author
        varchar publisher "NXB"
        varchar isbn UK "nullable"
        smallint publish_year
        smallint pages
        int price "VNĐ"
        int stock "tồn kho hiện tại"
        text description "nullable"
        varchar image "đường dẫn ảnh bìa, nullable"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    orders {
        bigint id PK
        bigint user_id FK
        varchar recipient_name "snapshot"
        varchar phone "snapshot"
        varchar shipping_address "snapshot"
        int subtotal
        int shipping_fee
        int total
        enum payment_status "unpaid | paid | refunded"
        enum status "pending | confirmed | shipping | completed | cancelled"
        text note "nullable"
        timestamp created_at
        timestamp updated_at
    }
    order_items {
        bigint id PK
        bigint order_id FK "UK(order_id, book_id)"
        bigint book_id FK "UK(order_id, book_id)"
        varchar book_title "snapshot"
        int unit_price "giá lúc mua"
        int quantity
    }
    stock_movements {
        bigint id PK
        bigint book_id FK
        bigint order_id FK "nullable"
        bigint user_id FK "nullable, người thao tác"
        enum type "import | sale | cancel_return | adjust"
        int quantity_change "+ nhập / - xuất"
        varchar note "nullable"
        timestamp created_at
    }
```

## Thống kê các quan hệ

| Quan hệ | Kiểu | Ghi chú |
|---|---|---|
| users → addresses | 1 – n | Sổ địa chỉ; mỗi user tối đa 1 địa chỉ `is_default = 1` (kiểm tra ở code). |
| users → carts | 1 – 0..1 | Mỗi user tối đa 1 giỏ (`carts.user_id` là UK). Phải đăng nhập mới có giỏ. |
| carts → cart_items | 1 – n | UK(`cart_id`, `book_id`): thêm sách đã có thì tăng `quantity`. |
| books → cart_items | 1 – n | |
| categories → books | 1 – n | Mỗi sách thuộc 1 danh mục. |
| users → orders | 1 – n | Lịch sử đơn hàng. |
| orders → order_items | 1 – n | Mỗi đơn có ít nhất 1 dòng. UK(`order_id`, `book_id`). |
| books → order_items | 1 – n | Sách đã bán thì không xóa, chỉ ẩn bằng `is_active`. |
| books → stock_movements | 1 – n | Nhật ký nhập/xuất kho. |
| orders → stock_movements | 0..1 – n | Có khi xuất/hoàn kho do đơn hàng; trống khi nhập/điều chỉnh tay. |
| users → stock_movements | 0..1 – n | Người thực hiện thay đổi kho. |

## Danh sách các bảng
> Cột `id` ở các bảng tự tăng mỗi khi insert dòng mới (Laravel tạo bằng `$table->id()`), nên không cần insert giá trị cho cột `id`.

> Các cột `created_at`, `updated_at` do Laravel tự điền khi tạo/sửa bản ghi qua Eloquent (`create()`, `save()`, `update()`). Insert bằng `DB::table()` hoặc `Model::insert()` thì **không** tự điền.

> Tiền (`price`, `unit_price`, `subtotal`, `shipping_fee`, `total`) lưu số nguyên, đơn vị VNĐ, không dùng float để tránh sai số làm tròn.

### users
> users(id [PK], username, password, name, email [UK], phone, role, created_at, updated_at)
- Bảng lưu tài khoản người dùng (khách hàng và admin)
- `id`: mã người dùng, khóa chính, tự tăng — `BIGINT UNSIGNED`
- `username`: tên đăng nhập — `VARCHAR(50)`
- `password`: mật khẩu **đã băm** (hash) bằng bcrypt, không bao giờ lưu mật khẩu gốc — `VARCHAR(255)`
- `name`: họ tên hiển thị — `VARCHAR(255)`
- `email`: email, unique key (UK) nên không có 2 tài khoản trùng email; bắt buộc nhập vì dùng để đăng nhập và đặt lại mật khẩu — `VARCHAR(255)`, NOT NULL
- `phone`: số điện thoại, có thể để trống — `VARCHAR(15)`, NULL
- `role`: vai trò, nhận `customer` (khách hàng) hoặc `admin` (quản trị), mặc định `customer` — `ENUM('customer','admin')`
- `created_at`, `updated_at`: thời điểm tạo/sửa tài khoản — `TIMESTAMP`

### addresses
> addresses(id [PK], user_id [FK → users.id], recipient_name, phone, street, ward, province, is_default, created_at, updated_at)
- Bảng lưu địa chỉ nhận hàng (sổ địa chỉ) của user. Mỗi user có thể có nhiều địa chỉ và có duy nhất 1 địa chỉ mặc định (`is_default` = 1)
- Địa chỉ theo mô hình hành chính 2 cấp (tỉnh – xã) áp dụng từ 01/07/2025, không còn cấp huyện
- `id`: mã địa chỉ, khóa chính — `BIGINT UNSIGNED`
- `user_id`: khóa ngoại tham chiếu tới `users.id`, địa chỉ này của user nào; xóa user thì xóa luôn địa chỉ — `BIGINT UNSIGNED`
- `recipient_name`: tên người nhận hàng — `VARCHAR(255)`
- `phone`: số điện thoại người nhận — `VARCHAR(15)`
- `street`: số nhà, tên đường/thôn/xóm — `VARCHAR(255)`
- `ward`: xã/phường/đặc khu — `VARCHAR(100)`
- `province`: tỉnh/thành phố — `VARCHAR(100)`
- `is_default`: có phải địa chỉ mặc định không, mặc định `0` — `BOOLEAN` (`TINYINT(1)`)
- `created_at`, `updated_at`: thời điểm tạo/sửa — `TIMESTAMP`

### carts
> carts(id [PK], user_id [FK → users.id, UK])
- Bảng lưu giỏ hàng. Mỗi user chỉ có 1 giỏ hàng (user phải đăng nhập mới thêm được vào giỏ)
- `id`: mã giỏ hàng, khóa chính — `BIGINT UNSIGNED`
- `user_id`: khóa ngoại tham chiếu tới `users.id`, giỏ của user nào; là UK nên mỗi user tối đa 1 giỏ; xóa user thì xóa luôn giỏ — `BIGINT UNSIGNED`

### cart_items
> cart_items(id [PK], cart_id [FK → carts.id], book_id [FK → books.id], quantity, created_at, updated_at)
>
> UK(cart_id, book_id)
- Bảng lưu các sách trong giỏ hàng, mỗi dòng là 1 đầu sách trong 1 giỏ
- UK phức `(cart_id, book_id)`: mỗi sách chỉ xuất hiện 1 lần trong 1 giỏ; thêm sách đã có thì tăng `quantity`
- `id`: mã dòng, khóa chính — `BIGINT UNSIGNED`
- `cart_id`: khóa ngoại tham chiếu tới `carts.id`, thuộc giỏ nào; xóa giỏ thì xóa luôn các dòng — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id`, sách nào — `BIGINT UNSIGNED`
- `quantity`: số lượng sách muốn mua, ≥ 1 và không vượt quá `books.stock` — `INT UNSIGNED`
- `created_at`, `updated_at`: thời điểm thêm vào giỏ/sửa số lượng — `TIMESTAMP`

### categories
> categories(id [PK], name, slug [UK], created_at, updated_at)
- Bảng lưu các danh mục sách
- `id`: mã danh mục, khóa chính — `BIGINT UNSIGNED`
- `name`: tên danh mục hiển thị trên giao diện, tiếng Việt có dấu, có khoảng trắng — `VARCHAR(255)`
- `slug`: tên danh mục dùng trên URL (là `name` nhưng không dấu, chữ thường, nối các từ bằng dấu `-`), là UK — `VARCHAR(255)`
- `created_at`, `updated_at`: thời điểm tạo/sửa — `TIMESTAMP`

**VD**: name = "Giải tích", slug = "giai-tich" → URL `/danh-muc/giai-tich`

### books
> books(id [PK], category_id [FK → categories.id], title, slug [UK], author, publisher, isbn [UK], publish_year, pages, price, stock, description, image, is_active, created_at, updated_at)
- Bảng lưu thông tin các đầu sách
- `id`: mã sách, khóa chính — `BIGINT UNSIGNED`
- `category_id`: khóa ngoại tham chiếu tới `categories.id`, sách thuộc danh mục nào — `BIGINT UNSIGNED`
- `title`: tên sách — `VARCHAR(255)`
- `slug`: tên sách dùng trên URL (không dấu, nối bằng `-`), là UK — `VARCHAR(255)`
- `author`: tác giả; nhiều tác giả thì ghi chung, cách nhau bằng dấu phẩy — `VARCHAR(255)`
- `publisher`: nhà xuất bản — `VARCHAR(255)`
- `isbn`: mã số sách quốc tế (10 hoặc 13 ký tự, bỏ dấu `-`), là UK; có thể trống với sách không có ISBN — `VARCHAR(13)`, NULL
- `publish_year`: năm xuất bản — `SMALLINT UNSIGNED`
- `pages`: số trang — `SMALLINT UNSIGNED`
- `price`: giá bán hiện tại (VNĐ) — `INT UNSIGNED`
- `stock`: số lượng tồn kho hiện tại; trừ khi khách đặt đơn, cộng lại khi hủy đơn hoặc nhập kho — `INT UNSIGNED`
- `description`: mô tả, giới thiệu sách — `TEXT`, NULL
- `image`: đường dẫn file ảnh bìa (không lưu ảnh trong DB), VD `books/giai-tich-1.jpg` — `VARCHAR(255)`, NULL
- `is_active`: sách còn hiển thị để bán không, mặc định `1`; `0` thì tạm ẩn khỏi cửa hàng (dùng thay cho việc xóa sách đã có người mua) — `BOOLEAN` (`TINYINT(1)`)
- `created_at`, `updated_at`: thời điểm thêm/sửa sách — `TIMESTAMP`

### orders
> orders(id [PK], user_id [FK → users.id], recipient_name, phone, shipping_address, subtotal, shipping_fee, total, payment_status, status, note, created_at, updated_at)
- Bảng lưu các đơn hàng. Mỗi dòng là một đơn hàng của khách
- `recipient_name`, `phone`, `shipping_address` là **snapshot**: chép từ sổ địa chỉ lúc đặt hàng, để khách sửa/xóa địa chỉ sau này thì đơn cũ vẫn đúng
- `id`: mã đơn hàng, khóa chính — `BIGINT UNSIGNED`
- `user_id`: khóa ngoại tham chiếu tới `users.id`, khách nào đặt — `BIGINT UNSIGNED`
- `recipient_name`: tên người nhận — `VARCHAR(255)`
- `phone`: số điện thoại người nhận — `VARCHAR(15)`
- `shipping_address`: địa chỉ giao hàng đầy đủ, gộp thành 1 chuỗi — `VARCHAR(500)`
- `subtotal`: tổng tiền sách, chưa tính phí ship — `INT UNSIGNED`
- `shipping_fee`: phí giao hàng — `INT UNSIGNED`
- `total`: tiền sách + phí ship, tổng số tiền khách phải trả — `INT UNSIGNED`
- `payment_status`: đã trả tiền chưa, nhận `unpaid` (chưa trả), `paid` (đã trả), `refunded` (đã hoàn tiền); mặc định `unpaid` — `ENUM('unpaid','paid','refunded')`
- `status`: đơn hàng đang ở giai đoạn nào, nhận `pending` (chờ xác nhận) → `confirmed` (đã xác nhận) → `shipping` (đang giao) → `completed` (đã giao); hoặc `cancelled` (đã hủy, chỉ hủy được trước khi giao); mặc định `pending` — `ENUM('pending','confirmed','shipping','completed','cancelled')`
- `note`: ghi chú của khách — `TEXT`, NULL
- `created_at`: thời điểm đặt hàng; `updated_at`: lần cập nhật trạng thái gần nhất — `TIMESTAMP`

### order_items
> order_items(id [PK], order_id [FK → orders.id], book_id [FK → books.id], book_title, unit_price, quantity)
>
> UK(order_id, book_id)
- Bảng lưu các sách trong mỗi đơn hàng, mỗi dòng là 1 đầu sách trong 1 đơn (bảng trung gian giải quyết quan hệ n–n giữa `orders` và `books`)
- `book_title`, `unit_price` là **snapshot** lúc mua, để admin đổi tên/giá sách sau này thì đơn cũ vẫn đúng
- Không có `created_at`, `updated_at` (dùng thời gian của `orders`); Model khai báo `public $timestamps = false;`
- `id`: mã dòng, khóa chính — `BIGINT UNSIGNED`
- `order_id`: khóa ngoại tham chiếu tới `orders.id`, thuộc đơn nào; xóa đơn thì xóa luôn các dòng — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id`, sách nào; sách đã bán thì không cho xóa — `BIGINT UNSIGNED`
- `book_title`: tên sách lúc mua — `VARCHAR(255)`
- `unit_price`: giá 1 quyển lúc mua (VNĐ) — `INT UNSIGNED`
- `quantity`: số lượng mua, ≥ 1 — `INT UNSIGNED`

### stock_movements
> stock_movements(id [PK], book_id [FK → books.id], order_id [FK → orders.id, nullable], user_id [FK → users.id, nullable], type, quantity_change, note, created_at)
- Bảng lưu nhật ký kho: mỗi dòng ghi 1 lần tồn kho của 1 cuốn sách thay đổi. Tổng `quantity_change` của 1 sách phải bằng `books.stock` của sách đó
- Mỗi lần sửa `books.stock` phải ghi thêm 1 dòng vào bảng này, trong cùng 1 transaction
- Nhật ký chỉ thêm, không sửa, không xóa; ghi sai thì thêm 1 dòng `adjust` để bù. Vì vậy chỉ có `created_at`, Model khai báo `const UPDATED_AT = null;`
- `id`: mã dòng nhật ký, khóa chính — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id`, sách nào thay đổi tồn kho — `BIGINT UNSIGNED`
- `order_id`: khóa ngoại tham chiếu tới `orders.id`, đơn hàng gây ra thay đổi; để trống khi admin nhập/điều chỉnh kho bằng tay — `BIGINT UNSIGNED`, NULL
- `user_id`: khóa ngoại tham chiếu tới `users.id`, người thực hiện (admin nhập kho, hoặc khách đặt đơn) — `BIGINT UNSIGNED`, NULL
- `type`: lý do thay đổi, nhận `import` (nhập kho), `sale` (bán), `cancel_return` (hoàn kho do hủy đơn), `adjust` (điều chỉnh sau kiểm kho) — `ENUM('import','sale','cancel_return','adjust')`
- `quantity_change`: số lượng thay đổi, dương là tăng (VD `+50`), âm là giảm (VD `-2`) — `INT` (có dấu)
- `note`: ghi chú, VD "Nhập lô tháng 11", "Sách rách" — `VARCHAR(255)`, NULL
- `created_at`: thời điểm thay đổi — `TIMESTAMP`

## Giá trị các cột

| Cột | Giá trị |
|---|---|
| `users.role` | `customer`, `admin` |
| `books.cover_type` | `paperback` (bìa mềm), `hardcover` (bìa cứng) |
| `orders.status` | `pending` → `confirmed` → `shipping` → `completed`; hoặc `cancelled` (chỉ hủy khi chưa `shipping`) |
| `orders.payment_method` | `cod`, `bank_qr` |
| `orders.payment_status` | `unpaid`, `paid`, `refunded` |
| `stock_movements.type` | `import` (nhập), `sale` (bán), `cancel_return` (hoàn do hủy), `adjust` (kiểm kho) |

## Ví dụ code khởi tạo bảng users:

```php
// Chạy khi: php artisan migrate
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();                                   // id BIGINT UNSIGNED tự tăng, PK
            $table->string('username', 50)->unique();       // VARCHAR(50), UK
            $table->string('password');                     // VARCHAR(255), lưu mật khẩu đã băm
            $table->string('name');                         // VARCHAR(255)
            $table->string('email')->unique();              // VARCHAR(255), UK, NOT NULL
            $table->timestamp('email_verified_at')->nullable(); // thời điểm xác thực email
            $table->string('phone', 15)->nullable();        // VARCHAR(15), được để trống
            $table->enum('role', ['customer', 'admin'])
                  ->default('customer');                    // ENUM, mặc định là khách hàng
            $table->rememberToken();                        // remember_token: cho "Ghi nhớ đăng nhập"
            $table->timestamps();                           // created_at, updated_at
        });
    }

    // Chạy khi: php artisan migrate:rollback (hủy thao tác của up())
    public function down(): void
    {
        Schema::dropIfExists('users');
    }

```