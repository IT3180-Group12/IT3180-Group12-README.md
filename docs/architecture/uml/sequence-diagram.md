# Sequence Diagram — Website bán sách online README.md

Tài liệu mô tả trình tự tương tác giữa các đối tượng qua từng luồng xử lý quan trọng trong hệ thống.

## 1. SD-01 — Đặt hàng Transaction & Chống tranh chấp tồn kho (DH-02, BR-05, BR-10)

```mermaid
sequenceDiagram
    autonumber
    actor Customer as Khách hàng
    participant Ctrl as CheckoutController
    participant Req as PlaceOrderRequest
    participant OrderSvc as OrderService
    participant PaySvc as PaymentService
    participant DB as MySQL (Transaction)
    participant Cover as BookCoverService / BookCover
    participant CartSvc as CartService

    Customer->>Ctrl: POST /orders (address_id, payment_method, note, checkout_token)
    Ctrl->>Req: Validate dữ liệu đầu vào
    Req-->>Ctrl: Dữ liệu hợp lệ
    Ctrl->>CartSvc: getSelectedCoverIds(user)
    CartSvc-->>Ctrl: Danh sách book_cover_id đã chọn
    Ctrl->>OrderSvc: placeOrder(user, addressId, method, note, token, selectedIds)

    OrderSvc->>OrderSvc: Kiểm tra không phải admin & tìm đơn trùng checkout_token
    OrderSvc->>PaySvc: allowedMethodCodes()
    PaySvc-->>OrderSvc: ['cod', 'bank_qr']

    OrderSvc->>DB: DB::transaction(..., attempts = 3)
    activate DB
    OrderSvc->>DB: Đọc giỏ hàng & lockForUpdate() các BookCover theo thứ tự ID tăng dần
    alt Tồn kho đủ cho mọi dòng & sách/danh mục đang hiện
        OrderSvc->>PaySvc: initialPaymentStatus(paymentMethod)
        PaySvc-->>OrderSvc: 'unpaid'
        OrderSvc->>DB: Sinh mã đơn BS + yyMMdd + 0001 (BR-10) & lưu Order (snapshot)
        loop Từng sản phẩm đã chọn
            OrderSvc->>DB: Tạo OrderItem (snapshot tên, loại bìa, unit_price, line_total)
            OrderSvc->>Cover: adjustStock(coverId, -qty, 'sale', orderId, userId)
            Cover->>DB: Trừ stock & ghi StockMovement ('sale')
        end
        OrderSvc->>DB: Xóa CartItem đã đặt
        DB-->>OrderSvc: Commit thành công -> Order
    else Thiếu hàng / sách ẩn / hết hàng
        DB-->>OrderSvc: Rollback toàn bộ
        OrderSvc-->>Ctrl: throw OrderPlacementException
        Ctrl-->>Customer: Back kèm old input & danh sách lỗi
    end
    deactivate DB

    OrderSvc-->>Ctrl: Order đã tạo
    Ctrl->>CartSvc: pruneSelection(user)
    Ctrl-->>Customer: Redirect GET /orders/{order.code}/success
```

## 2. SD-02 — Khách hàng hủy đơn đang Chờ xác nhận (DH-04, BR-05)

```mermaid
sequenceDiagram
    autonumber
    actor Customer as Khách hàng
    participant Ctrl as CancelOrderController
    participant OrderSvc as OrderService
    participant DB as MySQL (Transaction)
    participant CoverSvc as BookCoverService

    Customer->>Ctrl: PATCH /orders/{order.code}/cancel
    Ctrl->>OrderSvc: cancelByCustomer(user, order)
    OrderSvc->>DB: DB::transaction()
    activate DB
    OrderSvc->>DB: Order::with('items')->lockForUpdate()->find(order.id)
    alt Đúng chủ đơn & status == pending
        loop Từng OrderItem (sortBy book_cover_id)
            OrderSvc->>CoverSvc: adjustStock(coverId, +qty, 'cancel_return', orderId, userId)
            CoverSvc->>DB: Cộng hoàn stock & ghi StockMovement ('cancel_return')
        end
        OrderSvc->>DB: Cập nhật status = cancelled
        DB-->>OrderSvc: Commit thành công
        OrderSvc-->>Ctrl: Order (cancelled)
        Ctrl-->>Customer: Back + thông báo đã hủy & hoàn kho
    else Đơn không thuộc user hoặc đã xác nhận
        DB-->>OrderSvc: Rollback
        OrderSvc-->>Ctrl: throw OrderCancellationException
        Ctrl-->>Customer: Back + thông báo lỗi không thể hủy
    end
    deactivate DB
```

## 3. SD-03 — Admin đăng nhập & Cập nhật trạng thái đơn hàng (TK-06, QT-01)

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Quản trị viên
    participant Fortify as Fortify / LoginResponse
    participant MW as ConfineAdminToPanel
    participant LW as Admin\Orders\Show
    participant StatusSvc as OrderStatusService
    participant CoverSvc as BookCoverService
    participant DB as MySQL

    Admin->>Fortify: POST /login (admin@bookstore.vn)
    Fortify->>Fortify: Xác thực & kiểm tra isAdmin()
    Fortify-->>Admin: Redirect /admin (chỉ giữ url.intended nếu thuộc /admin*)

    Note over Admin,MW: Nếu Admin thử mở URL của khách như /cart hoặc /dashboard
    Admin->>MW: GET /cart
    MW-->>Admin: Redirect /admin (hoặc 403 nếu POST/PATCH/DELETE)

    Admin->>LW: Chọn trạng thái mới & bấm Lưu trên /admin/orders/{code}
    LW->>LW: Gate::authorize('admin')
    LW->>StatusSvc: transition(order, targetStatus, admin.id)
    StatusSvc->>DB: DB::transaction() + lockForUpdate() trên Order
    alt Chuyển trạng thái hợp lệ theo ALLOWED_TRANSITIONS
        opt targetStatus == cancelled
            StatusSvc->>CoverSvc: adjustStock(..., +qty, 'cancel_return')
            CoverSvc->>DB: Hoàn tồn kho & ghi StockMovement
        end
        StatusSvc->>DB: Lưu status mới (tự đánh dấu paid nếu COD completed)
        DB-->>StatusSvc: Commit
        StatusSvc-->>LW: Order đã cập nhật
        LW-->>Admin: Cập nhật badge trạng thái & thông báo thành công
    else Sai thứ tự chuyển trạng thái (BR-11)
        DB-->>StatusSvc: Rollback
        StatusSvc-->>LW: throw OrderStatusTransitionException
        LW-->>Admin: Hiển thị cảnh báo chuyển trạng thái không hợp lệ
    end
```
