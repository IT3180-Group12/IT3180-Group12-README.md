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
    users ||--o{ wishlist_items : "lưu yêu thích"
    carts ||--o{ cart_items : "gồm"
    categories ||--o{ books : "chứa"
    books ||--o{ book_covers : "có loại bìa"
    books ||--o{ cart_items : "được thêm vào"
    books ||--o{ order_items : "được mua trong"
    books ||--o{ stock_movements : "thay đổi tồn"
    books ||--o{ wishlist_items : "được lưu bởi"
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
    wishlist_items {
        bigint id PK
        bigint user_id FK "UK(user_id, book_id)"
        bigint book_id FK "UK(user_id, book_id)"
        timestamp created_at
        timestamp updated_at
    }