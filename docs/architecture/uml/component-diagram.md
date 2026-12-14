# Component Diagram — Website bán sách online README.md

Sơ đồ thành phần mô tả kiến trúc phân tầng thực tế của ứng dụng **Laravel 13 + Livewire + Blade + Tailwind CSS v4** trên nhánh `main`.

## Sơ đồ Component tổng thể

```mermaid
flowchart TB
    Browser["Trình duyệt người dùng (Desktop / Tablet / Mobile)"]

    subgraph Presentation["Tầng Giao diện (Presentation Layer)"]
        direction LR
        ShopViews["Storefront Views (layouts/shop, welcome, books, cart, checkout, wishlist)"]
        CustomerViews["Customer Dashboard (dashboard, orders/show, orders/success, partials)"]
        AdminViews["Admin Panel Views (layouts/admin, admin/dashboard, orders, books, categories)"]
        Assets["Tailwind CSS v4 + Vite Bundle + Alpine.js"]
    end

    subgraph RoutingMW["Định tuyến & Middleware (HTTP Pipeline)"]
        direction LR
        Routes["routes/web.php & Fortify Routes (51 app routes)"]
        SetLocale["Middleware: SetLocale (VI / EN)"]
        ConfineAdmin["Middleware: ConfineAdminToPanel"]
        AuthGate["Auth, Verified & Gate::define('admin') + CategoryPolicy"]
    end

    subgraph AppLayer["Tầng Ứng dụng (Controllers & Livewire Components)"]
        direction LR
        Controllers["11 HTTP Controllers (BookCatalog, Book, Category, Cart, Checkout, CancelOrder, Dashboard, Wishlist, Locale, Home)"]
        LivewireComp["11 Livewire Components (PurchaseBox, RatingBox, MiniCart, CartPage, AddressSelector, Admin Dashboard/Orders/Books/Categories)"]
        AuthHandlers["Fortify Actions & LoginResponse (CreateNewUser, LoginResponse)"]
        FormReqs["4 FormRequests (BookIndex, PlaceOrder, StoreCategory, UpdateCategory)"]
    end

    subgraph DomainLayer["Tầng Dịch vụ Nghiệp vụ (Service Layer)"]
        direction LR
        CartSvc["CartService"]
        OrderSvc["OrderService"]
        OrderStatusSvc["OrderStatusService"]
        BookCoverSvc["BookCoverService"]
        PaymentSvc["PaymentService"]
        RatingSvc["BookRatingService"]
    end

    subgraph DataLayer["Tầng Dữ liệu & Lưu trữ (Persistence & Storage)"]
        direction LR
        Models["12 Eloquent Models (User, Book, BookCover, Category, Cart, Order, StockMovement, ...)"]
        MySQL[("MySQL 8 / SQLite (14 bảng, 17 migrations)")]
        SessionStore[("Laravel Session (Giỏ vãng lai, Locale, url.intended)")]
        PublicDisk[("Public Storage & public/images (Ảnh bìa sách, qr-bank.png)")]
    end

    Browser -->|"HTTP / Livewire AJAX"| Routes
    Routes --> SetLocale --> ConfineAdmin --> AuthGate
    AuthGate --> Controllers
    AuthGate --> LivewireComp
    AuthGate --> AuthHandlers

    Controllers --> FormReqs
    Controllers --> ShopViews
    Controllers --> CustomerViews
    LivewireComp --> ShopViews
    LivewireComp --> AdminViews
    Assets -.-> Browser

    Controllers --> DomainLayer
    LivewireComp --> DomainLayer

    OrderSvc --> BookCoverSvc
    OrderSvc --> PaymentSvc
    OrderStatusSvc --> BookCoverSvc

    DomainLayer --> Models
    AuthHandlers --> Models
    CartSvc --> SessionStore
    Models --> MySQL
    BookCoverSvc -.-> PublicDisk
    PaymentSvc -.-> PublicDisk
```

## Mô tả trách nhiệm từng nhóm thành phần

| Tầng | Thành phần tiêu biểu | Vai trò chính |
| --- | --- | --- |
| **Presentation** | 56 file Blade tùy biến (`resources/views/`) + Vite | Tách rõ `layouts/shop` (khách) và `layouts/admin` (quản trị); dùng token màu thống nhất và khóa dịch `__()` cho VI/EN. |
| **HTTP Pipeline** | `routes/web.php`, `SetLocale`, `ConfineAdminToPanel`, `Gate('admin')` | Áp dụng đa ngôn ngữ mọi request, cô lập hoàn toàn Admin trong `/admin/*`, và giữ chuyển hướng `301` từ link tiếng Việt cũ sang đường dẫn tiếng Anh mới. |
| **Application** | 11 Controllers, 11 Livewire, 4 FormRequests, `LoginResponse`, `CategoryPolicy` | Validate dữ liệu đầu vào, xử lý tương tác realtime không tải lại trang (Livewire), điều hướng sau đăng nhập theo vai trò. |
| **Service Layer** | 6 Service classes (`app/Services/*.php`) | Đóng gói toàn bộ logic giao dịch `DB::transaction` + `lockForUpdate()`, chuyển trạng thái đơn 1 chiều, đồng bộ giỏ Session/DB, tính đánh giá sao. |
| **Persistence** | 12 Eloquent Models, 14 bảng DB, Session, Public Disk | Truy vấn dữ liệu an toàn qua Eloquent, lưu snapshot đơn hàng & sổ cái kho `stock_movements`, phục vụ ảnh bìa sách và QR tĩnh. |
