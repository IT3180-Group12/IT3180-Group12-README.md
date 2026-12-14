# Class Diagram — Website bán sách online README.md

Tài liệu mô tả cấu trúc lớp miền dữ liệu (`app/Models/`) và tầng dịch vụ nghiệp vụ (`app/Services/`, `app/Http/Responses/`, `app/Policies/`) đúng theo mã nguồn thực tế của Nhóm 12.

## 1. CD-01 — Tầng Domain Models (12 Eloquent Models)

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string phone
        +string role
        +string avatar
        +isAdmin() bool
        +addresses() HasMany
        +cart() HasOne
        +orders() HasMany
        +bookRatings() HasMany
        +wishlistItems() HasMany
    }

    class Address {
        +int id
        +int user_id
        +string recipient_name
        +string phone
        +string province
        +string district
        +string street_address
        +bool is_default
        +user() BelongsTo
    }

    class Category {
        +int id
        +string name
        +string slug
        +bool is_active
        +books() HasMany
        +scopeActive(Builder) void
        +canBeDeleted() bool
    }

    class Book {
        +int id
        +int category_id
        +string title
        +string slug
        +string author
        +string publisher
        +string isbn
        +int publish_year
        +int pages
        +int price
        +int stock
        +bool is_active
        +syncSummaryFromCovers() void
        +priceRange() array
        +totalStock() int
        +averageRating() float
        +scopeVisibleToCustomers(Builder) void
    }

    class BookCover {
        +int id
        +int book_id
        +string cover_type
        +int price
        +int stock
        +coverLabel() string
        +isOutOfStock() bool
        +isLowStock() bool
        +canBeDeleted() bool
        +scopeLowStock(Builder) void
        +scopeOutOfStock(Builder) void
    }

    class Cart {
        +int id
        +int user_id
        +user() BelongsTo
        +items() HasMany
    }

    class CartItem {
        +int id
        +int cart_id
        +int book_id
        +int book_cover_id
        +int quantity
        +cart() BelongsTo
        +book() BelongsTo
        +bookCover() BelongsTo
    }

    class Order {
        +int id
        +string code
        +int user_id
        +string customer_name
        +string customer_phone
        +string shipping_address
        +string payment_method
        +string payment_status
        +string status
        +int subtotal
        +int shipping_fee
        +int total
        +string checkout_token
        +canBeCancelledByCustomer() bool
        +shouldShowBankQr() bool
        +statusLabel() string
    }

    class OrderItem {
        +int id
        +int order_id
        +int book_id
        +int book_cover_id
        +string book_title
        +string cover_type
        +int unit_price
        +int quantity
        +int line_total
        +order() BelongsTo
        +book() BelongsTo
        +bookCover() BelongsTo
    }

    class StockMovement {
        +int id
        +int book_id
        +int book_cover_id
        +int order_id
        +int user_id
        +string type
        +int quantity_change
        +string note
        +book() BelongsTo
        +bookCover() BelongsTo
        +order() BelongsTo
        +user() BelongsTo
    }

    class BookRating {
        +int id
        +int book_id
        +int user_id
        +int rating
        +string comment
        +book() BelongsTo
        +user() BelongsTo
    }

    class WishlistItem {
        +int id
        +int user_id
        +int book_id
        +user() BelongsTo
        +book() BelongsTo
    }

    User "1" --> "0..*" Address : sở hữu
    User "1" --> "0..1" Cart : có
    User "1" --> "0..*" Order : đặt
    User "1" --> "0..*" BookRating : đánh giá
    User "1" --> "0..*" WishlistItem : yêu thích
    User "1" --> "0..*" StockMovement : thực hiện

    Category "1" --> "0..*" Book : chứa
    Book "1" --> "1..*" BookCover : có biến thể
    Book "1" --> "0..*" BookRating : nhận
    Book "1" --> "0..*" WishlistItem : được lưu

    Cart "1" --> "0..*" CartItem : gồm
    BookCover "1" --> "0..*" CartItem : được chọn
    Order "1" --> "1..*" OrderItem : snapshot
    BookCover "1" --> "0..*" OrderItem : tham chiếu
    Order "1" --> "0..*" StockMovement : ghi vết
    BookCover "1" --> "0..*" StockMovement : biến động kho
```

## 2. CD-02 — Tầng Service Layer, Policy & Auth Response

```mermaid
classDiagram
    class CartService {
        +getCart(User user) array
        +getTotalQuantity(User user) int
        +addItem(int bookCoverId, int quantity, User user) array
        +updateQuantity(int bookCoverId, int quantity, User user) array
        +removeItem(int bookCoverId, User user) bool
        +toggleItemSelection(int bookCoverId, User user) void
        +selectOnlyCover(int bookCoverId, User user) void
        +getSelectedCart(User user) array
        +mergeSessionCartToUser(User user) array
    }

    class OrderService {
        -BookCoverService bookCoverService
        -PaymentService paymentService
        +placeOrder(User user, int addressId, string method, string note, string token, array selectedIds) Order
        +cancelByCustomer(User user, Order order) Order
    }

    class OrderStatusService {
        +ALLOWED_TRANSITIONS array
        -BookCoverService bookCoverService
        +nextStatuses(Order order) array
        +transition(Order order, string targetStatus, int actorId) Order
    }

    class BookCoverService {
        +assertValidCoverType(string coverType) void
        +upsertCover(Book book, string coverType, int price, int stock) BookCover
        +syncCovers(Book book, array covers) Collection
        +adjustStock(int bookCoverId, int delta, string type, int orderId, int userId, string note) void
        +checkStockAvailability(int bookCoverId, int qty, int bookId) array
    }

    class PaymentService {
        +defaultMethod() string
        +isBankQrAvailable() bool
        +allowedMethodCodes() array
        +availableMethods() array
        +initialPaymentStatus(string method) string
        +getBankTransferDetails(Order order) array
        +getOrderPaymentSummary(Order order) array
    }

    class BookRatingService {
        +hasPurchasedBook(User user, int bookId) bool
        +canRateBook(User user, Book book) bool
        +submitRating(User user, Book book, int rating, string comment) BookRating
        +removeRating(User user, Book book) bool
        +getSummaryForBook(int bookId) array
    }

    class LoginResponse {
        +toResponse(Request request) Response
        -isAdminPath(string url) bool
    }

    class CategoryPolicy {
        +viewAny(User user) bool
        +create(User user) bool
        +update(User user, Category category) bool
        +delete(User user, Category category) bool
    }

    OrderService --> BookCoverService : trừ / hoàn kho
    OrderService --> PaymentService : kiểm tra phương thức & trạng thái
    OrderStatusService --> BookCoverService : hoàn kho khi Admin hủy
```
