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
    books ||--o{ book_covers : "có loại bìa"
    books ||--o{ cart_items : "được thêm vào"
    books ||--o{ order_items : "được mua trong"
    books ||--o{ stock_movements : "thay đổi tồn"
    book_covers ||--o{ cart_items : "được chọn trong"
    book_covers ||--o{ order_items : "được bán trong"
    book_covers ||--o{ stock_movements : "biến động tồn"
    orders ||--|{ order_items : "gồm"
    orders |o--o{ stock_movements : "sinh ra"
    books ||--o{ book_ratings : "được đánh giá"
    users ||--o{ book_ratings : "đánh giá"

    users {
        bigint id PK
        varchar email UK
        varchar password "đã băm"
        varchar name
        varchar phone "nullable"
        enum role "customer | admin"
        timestamp created_at
        timestamp updated_at
        timestamp email_verified_at "nullable"
        varchar remember_token "nullable"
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
        bigint cart_id FK "UK(cart_id, book_cover_id)"
        bigint book_id FK
        bigint book_cover_id FK "UK(cart_id, book_cover_id)"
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
        int price "giá thấp nhất đồng bộ từ book_covers"
        int stock "tổng tồn kho đồng bộ từ book_covers"
        text description "nullable"
        varchar image "đường dẫn ảnh bìa, nullable"
        enum cover_type "paperback | hardcover (đại diện)"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    book_covers {
        bigint id PK
        bigint book_id FK "UK(book_id, cover_type)"
        varchar cover_type "paperback | hardcover"
        int price "VNĐ"
        int stock "tồn kho biến thể"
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
        timestamp paid_at "nullable"
        enum status "pending | confirmed | shipping | completed | cancelled"
        text note "nullable"
        timestamp created_at
        timestamp updated_at
    }
    order_items {
        bigint id PK
        bigint order_id FK "UK(order_id, book_cover_id)"
        bigint book_id FK
        bigint book_cover_id FK "UK(order_id, book_cover_id)"
        varchar book_title "snapshot"
        varchar cover_type "snapshot"
        int unit_price "giá lúc mua"
        int quantity
    }
    stock_movements {
        bigint id PK
        bigint book_id FK
        bigint book_cover_id FK
        bigint order_id FK "nullable"
        bigint user_id FK "nullable, người thao tác"
        enum type "import | sale | cancel_return | adjust"
        int quantity_change "+ nhập / - xuất"
        varchar note "nullable"
        timestamp created_at
    }
    book_ratings {
        bigint id PK
        bigint book_id FK "UK(book_id, user_id)"
        bigint user_id FK "UK(book_id, user_id)"
        tinyint rating "1..5"
        varchar comment "nullable, tối đa 500 ký tự"
        timestamp created_at
        timestamp updated_at
    }
    order_status_logs {
        bigint id PK
        bigint order_id FK
        varchar from_status "nullable"
        varchar to_status
        bigint changed_by FK "nullable, users.id"
        varchar note "nullable"
        timestamp created_at
        timestamp updated_at
    }
    settings {
        bigint id PK
        varchar key UK "VD low_stock_threshold"
        text value "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

## Thống kê các quan hệ

| Quan hệ | Kiểu | Ghi chú |
|---|---|---|
| users → addresses | 1 – n | Sổ địa chỉ; mỗi user tối đa 1 địa chỉ `is_default = 1` (kiểm tra ở code). |
| users → carts | 1 – 0..1 | Mỗi user tối đa 1 giỏ (`carts.user_id` là UK). |
| carts → cart_items | 1 – n | UK(`cart_id`, `book_cover_id`): thêm cùng loại bìa đã có thì tăng `quantity`; khác loại bìa nằm thành dòng riêng. |
| books → book_covers | 1 – n | Mỗi đầu sách có một hoặc nhiều biến thể loại bìa (`UK(book_id, cover_type)`). |
| book_covers → cart_items | 1 – n | Ghi nhận đúng loại bìa khách chọn trong giỏ. |
| book_covers → order_items | 1 – n | Biến thể đã phát sinh đơn hàng không được xóa cứng (`RESTRICT`). |
| book_covers → stock_movements | 1 – n | Nhật ký nhập/xuất/hoàn kho theo từng loại bìa. |
| books → cart_items | 1 – n | Tham chiếu sách cha (khớp `book_covers.book_id`). |
| categories → books | 1 – n | Mỗi sách thuộc 1 danh mục. |
| users → orders | 1 – n | Lịch sử đơn hàng. |
| orders → order_items | 1 – n | Mỗi đơn có ít nhất 1 dòng. UK(`order_id`, `book_cover_id`). |
| books → order_items | 1 – n | Sách đã bán thì không xóa, chỉ ẩn bằng `is_active`. |
| books → stock_movements | 1 – n | Tham chiếu sách cha của biến thể. |
| orders → stock_movements | 0..1 – n | Có khi xuất/hoàn kho do đơn hàng; trống khi nhập/điều chỉnh tay. |
| users → stock_movements | 0..1 – n | Người thực hiện thay đổi kho. |
| books → book_ratings | 1 – n | Các đánh giá 1–5 sao của khách hàng đã mua sách. |
| users → book_ratings | 1 – n | Mỗi user tối đa 1 đánh giá cho mỗi cuốn sách (`UK(book_id, user_id)`). |
| orders → order_status_logs | 1 – n | Nhật ký chuyển trạng thái đơn và xác nhận chuyển khoản (PR #90); xóa đơn thì xóa log (`CASCADE`). |
| users → order_status_logs | 0..1 – n | Người thực hiện thao tác (admin hoặc khách hủy đơn); xóa user thì đặt `NULL`. |

Bảng `settings` đứng riêng, không có khóa ngoại tới bảng nào.

## Danh sách các bảng
> Cột `id` ở các bảng tự tăng mỗi khi insert dòng mới (Laravel tạo bằng `$table->id()`), nên không cần insert giá trị cho cột `id`.

> Các cột `created_at`, `updated_at` do Laravel tự điền khi tạo/sửa bản ghi qua Eloquent (`create()`, `save()`, `update()`). Insert bằng `DB::table()` hoặc `Model::insert()` thì **không** tự điền.

> Tiền (`price`, `unit_price`, `subtotal`, `shipping_fee`, `total`) lưu số nguyên, đơn vị VNĐ, không dùng float để tránh sai số làm tròn.

### users
> users(id [PK], email [UK], password, name, phone, role, created_at, updated_at)
- Bảng lưu tài khoản người dùng (khách hàng và admin)
- `id`: mã người dùng, khóa chính, tự tăng — `BIGINT UNSIGNED`
- `email`: email, unique key (UK) nên không có 2 tài khoản trùng email; bắt buộc nhập vì dùng để đăng nhập và đặt lại mật khẩu — `VARCHAR(255)`, NOT NULL
- `password`: mật khẩu **đã băm** (hash) bằng bcrypt, không bao giờ lưu mật khẩu gốc — `VARCHAR(255)`
- `name`: họ tên hiển thị — `VARCHAR(255)`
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
> cart_items(id [PK], cart_id [FK → carts.id], book_id [FK → books.id], book_cover_id [FK → book_covers.id], quantity, created_at, updated_at)
>
> UK(cart_id, book_cover_id)
- Bảng lưu các sách trong giỏ hàng, mỗi dòng là 1 biến thể loại bìa của sách trong 1 giỏ
- UK phức `(cart_id, book_cover_id)`: cho phép mua đồng thời nhiều loại bìa của cùng 1 sách trong cùng giỏ; thêm trùng loại bìa đã có thì tăng `quantity`
- `id`: mã dòng, khóa chính — `BIGINT UNSIGNED`
- `cart_id`: khóa ngoại tham chiếu tới `carts.id`, thuộc giỏ nào; xóa giỏ thì xóa luôn các dòng — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id`, sách nào — `BIGINT UNSIGNED`
- `book_cover_id`: khóa ngoại tham chiếu tới `book_covers.id`, biến thể loại bìa nào — `BIGINT UNSIGNED`
- `quantity`: số lượng biến thể muốn mua, ≥ 1 và không vượt quá `book_covers.stock` — `INT UNSIGNED`
- `created_at`, `updated_at`: thời điểm thêm vào giỏ/sửa số lượng — `TIMESTAMP`

### categories
> categories(id [PK], name, slug [UK], created_at, updated_at)
- Bảng lưu các danh mục sách
- `id`: mã danh mục, khóa chính — `BIGINT UNSIGNED`
- `name`: tên danh mục hiển thị trên giao diện, tiếng Việt có dấu, có khoảng trắng — `VARCHAR(255)`
- `slug`: tên danh mục dùng trên URL (là `name` nhưng không dấu, chữ thường, nối các từ bằng dấu `-`), là UK — `VARCHAR(255)`
- `created_at`, `updated_at`: thời điểm tạo/sửa — `TIMESTAMP`

**VD**: name = "Giải tích", slug = "giai-tich" → URL `/categories/giai-tich`

### books
> books(id [PK], category_id [FK → categories.id], title, slug [UK], author, publisher, isbn [UK], publish_year, pages, price, stock, description, image, cover_type, is_active, created_at, updated_at)
- Bảng lưu thông tin chung của các đầu sách; giá bán và tồn kho chi tiết từng biến thể nằm ở bảng `book_covers`
- `id`: mã sách, khóa chính — `BIGINT UNSIGNED`
- `category_id`: khóa ngoại tham chiếu tới `categories.id`, sách thuộc danh mục nào — `BIGINT UNSIGNED`
- `title`: tên sách — `VARCHAR(255)`
- `slug`: tên sách dùng trên URL (không dấu, nối bằng `-`), là UK — `VARCHAR(255)`
- `author`: tác giả; nhiều tác giả thì ghi chung, cách nhau bằng dấu phẩy — `VARCHAR(255)`
- `publisher`: nhà xuất bản — `VARCHAR(255)`
- `isbn`: mã số sách quốc tế (10 hoặc 13 ký tự, bỏ dấu `-`), là UK; có thể trống với sách không có ISBN — `VARCHAR(13)`, NULL
- `publish_year`: năm xuất bản — `SMALLINT UNSIGNED`
- `pages`: số trang — `SMALLINT UNSIGNED`
- `price`: giá hiển thị đại diện (VNĐ), tự đồng bộ bằng giá thấp nhất trong `book_covers` — `INT UNSIGNED`
- `stock`: tổng tồn kho đại diện, tự đồng bộ bằng tổng `stock` trong `book_covers` — `INT UNSIGNED`
- `description`: mô tả, giới thiệu sách — `TEXT`, NULL
- `image`: đường dẫn file ảnh bìa (không lưu ảnh trong DB), VD `books/giai-tich-1.jpg` — `VARCHAR(255)`, NULL
- `cover_type`: loại bìa đại diện (`paperback` | `hardcover`), tự đồng bộ từ `book_covers` — `ENUM('paperback','hardcover')`
- `is_active`: sách còn hiển thị để bán không, mặc định `1`; `0` thì tạm ẩn khỏi cửa hàng (dùng thay cho việc xóa sách đã có người mua) — `BOOLEAN` (`TINYINT(1)`)
- `created_at`, `updated_at`: thời điểm thêm/sửa sách — `TIMESTAMP`

### book_covers
> book_covers(id [PK], book_id [FK → books.id], cover_type, price, stock, created_at, updated_at)
>
> UK(book_id, cover_type)
- Bảng lưu các biến thể loại bìa của mỗi cuốn sách (nguồn chân lý duy nhất cho giá bán và tồn kho từng biến thể)
- `id`: mã biến thể, khóa chính — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id` — `BIGINT UNSIGNED`
- `cover_type`: loại bìa (`paperback` bìa mềm / `hardcover` bìa cứng) — `VARCHAR(50)`
- `price`: giá bán riêng của loại bìa (VNĐ, > 0) — `INT UNSIGNED`
- `stock`: số lượng tồn kho riêng của loại bìa (≥ 0) — `INT UNSIGNED`
- `created_at`, `updated_at`: thời điểm tạo/sửa — `TIMESTAMP`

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
- `paid_at`: thời điểm ghi nhận thanh toán (khi Admin xác nhận chuyển khoản QR hoặc đơn chuyển sang `completed`) — `TIMESTAMP`, NULL
- `status`: đơn hàng đang ở giai đoạn nào, nhận `pending` (chờ xác nhận) → `confirmed` (đã xác nhận) → `shipping` (đang giao) → `completed` (đã giao); hoặc `cancelled` (đã hủy, chỉ hủy được trước khi giao); mặc định `pending` — `ENUM('pending','confirmed','shipping','completed','cancelled')`
- `note`: ghi chú của khách — `TEXT`, NULL
- `created_at`: thời điểm đặt hàng; `updated_at`: lần cập nhật trạng thái gần nhất — `TIMESTAMP`

### order_items
> order_items(id [PK], order_id [FK → orders.id], book_id [FK → books.id], book_cover_id [FK → book_covers.id], book_title, cover_type, unit_price, quantity)
>
> UK(order_id, book_cover_id)
- Bảng lưu các biến thể sách trong mỗi đơn hàng; UK(`order_id`, `book_cover_id`) cho phép cùng một đơn có nhiều loại bìa của cùng một sách
- `book_title`, `cover_type`, `unit_price` là **snapshot** lúc mua, để admin đổi tên/loại bìa/giá sau này thì đơn cũ vẫn đúng
- Không có `created_at`, `updated_at` (dùng thời gian của `orders`); Model khai báo `public $timestamps = false;`
- `id`: mã dòng, khóa chính — `BIGINT UNSIGNED`
- `order_id`: khóa ngoại tham chiếu tới `orders.id`, thuộc đơn nào; xóa đơn thì xóa luôn các dòng — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id`, sách nào; sách đã bán thì không cho xóa — `BIGINT UNSIGNED`
- `book_cover_id`: khóa ngoại tham chiếu tới `book_covers.id`, biến thể nào (`RESTRICT`); dùng để hoàn kho chính xác khi hủy đơn — `BIGINT UNSIGNED`
- `book_title`: tên sách lúc mua — `VARCHAR(255)`
- `cover_type`: loại bìa lúc mua — `VARCHAR(50)`
- `unit_price`: giá 1 quyển lúc mua (VNĐ) — `INT UNSIGNED`
- `quantity`: số lượng mua, ≥ 1 — `INT UNSIGNED`

### stock_movements
> stock_movements(id [PK], book_id [FK → books.id], book_cover_id [FK → book_covers.id], order_id [FK → orders.id, nullable], user_id [FK → users.id, nullable], type, quantity_change, note, created_at)
- Bảng lưu nhật ký kho: mỗi dòng ghi 1 lần tồn kho của 1 biến thể `book_covers` thay đổi. Tổng `quantity_change` của 1 biến thể phải bằng `book_covers.stock` của biến thể đó
- Mỗi lần sửa `book_covers.stock` phải ghi thêm 1 dòng vào bảng này, trong cùng 1 transaction, và đồng bộ lại `books.stock`
- Nhật ký chỉ thêm, không sửa, không xóa; ghi sai thì thêm 1 dòng `adjust` để bù. Vì vậy chỉ có `created_at`, Model khai báo `const UPDATED_AT = null;`
- `id`: mã dòng nhật ký, khóa chính — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id`, sách cha — `BIGINT UNSIGNED`
- `book_cover_id`: khóa ngoại tham chiếu tới `book_covers.id`, biến thể thay đổi tồn kho — `BIGINT UNSIGNED`
- `order_id`: khóa ngoại tham chiếu tới `orders.id`, đơn hàng gây ra thay đổi; để trống khi admin nhập/điều chỉnh kho bằng tay — `BIGINT UNSIGNED`, NULL
- `user_id`: khóa ngoại tham chiếu tới `users.id`, người thực hiện (admin nhập kho, hoặc khách đặt đơn) — `BIGINT UNSIGNED`, NULL
- `type`: lý do thay đổi, nhận `import` (nhập kho), `sale` (bán), `cancel_return` (hoàn kho do hủy đơn), `adjust` (điều chỉnh sau kiểm kho) — `ENUM('import','sale','cancel_return','adjust')`
- `quantity_change`: số lượng thay đổi, dương là tăng (VD `+50`), âm là giảm (VD `-2`) — `INT` (có dấu)
- `note`: ghi chú, VD "Nhập lô tháng 11", "Sách rách" — `VARCHAR(255)`, NULL
- `created_at`: thời điểm thay đổi — `TIMESTAMP`

### book_ratings
> book_ratings(id [PK], book_id [FK → books.id], user_id [FK → users.id], rating, comment, created_at, updated_at)
>
> UK(book_id, user_id)
- Bảng lưu đánh giá sản phẩm (1–5 sao) và nhận xét ngắn tùy chọn của khách hàng đã hoàn thành đơn mua sách (`orders.status = 'completed'`)
- `id`: mã đánh giá, khóa chính — `BIGINT UNSIGNED`
- `book_id`: khóa ngoại tham chiếu tới `books.id` — `BIGINT UNSIGNED`
- `user_id`: khóa ngoại tham chiếu tới `users.id` — `BIGINT UNSIGNED`
- `rating`: số sao đánh giá từ `1` đến `5` — `TINYINT UNSIGNED`
- `comment`: nhận xét ngắn tùy chọn (tối đa 500 ký tự) — `VARCHAR(500)`, NULL
- `created_at`, `updated_at`: thời điểm tạo/cập nhật đánh giá — `TIMESTAMP`

### order_status_logs
> order_status_logs(id [PK], order_id [FK → orders.id], from_status, to_status, changed_by [FK → users.id, nullable], note, created_at, updated_at)
- Nhật ký lưu mọi lần chuyển trạng thái đơn hàng (Admin hoặc khách hủy đơn) và lần Admin xác nhận đã nhận chuyển khoản QR (QT-01 / PR #90)
- `id`: mã dòng nhật ký, khóa chính — `BIGINT UNSIGNED`
- `order_id`: khóa ngoại tham chiếu tới `orders.id` (`cascadeOnDelete`, có index) — `BIGINT UNSIGNED`
- `from_status`: trạng thái trước khi đổi — `VARCHAR(255)`, NULL
- `to_status`: trạng thái sau khi đổi — `VARCHAR(255)`
- `changed_by`: khóa ngoại tham chiếu tới `users.id` (`nullOnDelete`) — `BIGINT UNSIGNED`, NULL
- `note`: ghi chú thao tác (VD `"Bank transfer confirmed by admin"`, `"Cancelled by customer"`) — `VARCHAR(255)`, NULL
- `created_at`, `updated_at`: thời điểm ghi log — `TIMESTAMP`

### settings
> settings(id [PK], key [UK], value, created_at, updated_at)
- Bảng cấu hình nhẹ dạng key / value cho các thông số Admin chỉnh được mà không cần sửa code hay `.env` (QT-02 / M16)
- Đọc/ghi qua `App\Models\Setting::get()` / `Setting::set()`; giá trị được cache theo từng key và tự xóa cache khi lưu/xóa
- `id`: mã dòng cấu hình, khóa chính — `BIGINT UNSIGNED`
- `key`: tên thông số, duy nhất — `VARCHAR(100)`, UNIQUE
- `value`: giá trị lưu dạng chuỗi, code tự ép kiểu khi đọc — `TEXT`, NULL
- `created_at`, `updated_at`: thời điểm tạo/cập nhật — `TIMESTAMP`

## Giá trị các cột

| Cột | Giá trị |
|---|---|
| `users.role` | `customer`, `admin` |
| `book_covers.cover_type` / `books.cover_type` | `paperback` (bìa mềm), `hardcover` (bìa cứng) |
| `orders.status` | `pending` → `confirmed` → `shipping` → `completed`; hoặc `cancelled` (chỉ hủy khi chưa `shipping`) |
| `orders.payment_method` | `cod`, `bank_qr` |
| `orders.payment_status` | `unpaid`, `paid`, `refunded` |
| `stock_movements.type` | `import` (nhập), `sale` (bán), `cancel_return` (hoàn do hủy), `adjust` (kiểm kho) |
| `book_ratings.rating` | `1` đến `5` (sao); sách chưa có đánh giá hiển thị `0.0` |
| `settings.key` | `low_stock_threshold`: ngưỡng "Sắp hết hàng" (BR-17), số nguyên 1–1000, migration tạo sẵn `5`; thiếu hoặc sai thì dùng `config('bookstore.low_stock_threshold')` |

## Ví dụ code khởi tạo bảng users:

```php
// Chạy khi: php artisan migrate
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();                                   // id BIGINT UNSIGNED tự tăng, PK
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
