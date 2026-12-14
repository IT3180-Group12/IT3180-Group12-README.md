# Activity Diagram — Website bán sách online README.md

Tài liệu mô tả luồng hoạt động (Activity Diagram) cho các nghiệp vụ cốt lõi của hệ thống, bám sát các Service và Livewire component thực tế trên nhánh `main`.

## 1. AD-01 — Mua hàng, Đồng bộ giỏ Session/DB & Thanh toán COD/QR

```mermaid
flowchart TD
    Start(["Bắt đầu: Khách xem sách"]) --> Browse["Tìm kiếm / lọc sách & chọn đầu sách"]
    Browse --> SelectCover["Chọn loại bìa (Bìa mềm / Bìa cứng) & nhập số lượng"]
    SelectCover --> CheckStock{"Còn tồn kho & hợp lệ (BR-04/08/09)?"}
    CheckStock -- "Không" --> ShowWarn["Báo hết hàng / vượt tồn, điều chỉnh số lượng"] --> Browse
    CheckStock -- "Có" --> AddOrBuy{"Chọn Thêm vào giỏ hay Mua ngay?"}

    AddOrBuy -- "Thêm vào giỏ" --> SaveCart["CartService lưu Session (chưa login) hoặc DB (đã login)"]
    SaveCart --> OpenCart["Mở trang Giỏ hàng /cart & tick chọn sách thanh toán"]
    AddOrBuy -- "Mua ngay" --> SelectOnly["CartService chọn riêng loại bìa vừa bấm"] --> AuthCheck

    OpenCart --> AuthCheck{"Khách đã đăng nhập?"}
    AuthCheck -- "Chưa" --> SaveIntended["Lưu url.intended = /checkout & chuyển tới /login"]
    SaveIntended --> DoLogin["Đăng nhập (kiểm tra khóa 5 lần sai BR-13)"]
    DoLogin --> MergeCart["CartService::mergeSessionCartToUser (gộp không vượt tồn kho BR-16)"] --> LoadCheckout
    AuthCheck -- "Rồi" --> LoadCheckout["Mở trang Thanh toán /checkout"]

    LoadCheckout --> PickInfo["Chọn địa chỉ giao hàng & phương thức (COD / Chuyển khoản QR)"]
    PickInfo --> SubmitOrder["Gửi form kèm checkout_token chống trùng"]
    SubmitOrder --> LockTx["OrderService: Mở DB::transaction & lockForUpdate book_covers"]
    LockTx --> StockOK{"Đủ tồn kho mọi dòng?"}
    StockOK -- "Không" --> Rollback["Rollback toàn bộ & quay lại form báo rõ sách thiếu"]
    StockOK -- "Đủ" --> CreateOrder["Tạo Order (snapshot), OrderItems, trừ tồn kho & ghi StockMovement ('sale')"]
    CreateOrder --> ClearSelected["Xóa CartItem đã đặt & CartService::pruneSelection()"]
    ClearSelected --> PayBranch{"Phương thức thanh toán?"}
    PayBranch -- "COD" --> ShowCod["Trang thành công /orders/code/success: hiện hướng dẫn thu hộ COD"]
    PayBranch -- "bank_qr" --> ShowQr["Trang thành công: hiện QR MB Bank + nội dung CK = mã đơn BS..."]
    ShowCod --> End(["Kết thúc"])
    ShowQr --> End
```

## 2. AD-02 — Khách hàng Hủy đơn hàng & Hoàn tồn kho (DH-04, BR-05)

```mermaid
flowchart TD
    Start(["Khách mở chi tiết đơn /orders/code"]) --> ClickCancel["Bấm nút Hủy đơn hàng"]
    ClickCancel --> TxStart["OrderService::cancelByCustomer mở DB::transaction"]
    TxStart --> LockOrder["Khóa dòng Order bằng lockForUpdate() và đọc trạng thái mới nhất"]
    LockOrder --> CheckOwner{"Đúng chủ đơn & chưa bị hủy?"}
    CheckOwner -- "Không" --> AbortErr["Ném ngoại lệ & trả về lỗi"]
    CheckOwner -- "Đúng" --> CheckPending{"Trạng thái == pending (Chờ xác nhận)?"}
    CheckPending -- "Không (Admin đã xác nhận)" --> DenyCancel["Rollback & báo không thể hủy đơn đã xác nhận"]
    CheckPending -- "Đúng" --> RestoreLoop["Lặp từng OrderItem (sắp theo book_cover_id): cộng trả stock & ghi StockMovement ('cancel_return')"]
    RestoreLoop --> MarkCancelled["Cập nhật Order.status = cancelled"]
    MarkCancelled --> CommitEnd(["Commit transaction & thông báo hủy đơn thành công"])
```

## 3. AD-03 — Admin xử lý trạng thái đơn & Nhập kho nguyên tử (QT-01, QT-02)

```mermaid
flowchart TD
    subgraph FlowOrder["Luồng Admin chuyển trạng thái đơn (OrderStatusService)"]
        A1(["Admin chọn trạng thái đích ở /admin/orders"]) --> A2["Kiểm tra Gate::authorize('admin')"]
        A2 --> A3["DB::transaction + lockForUpdate() bản ghi Order"]
        A3 --> A4{"Hợp lệ theo bảng chuyển 1 chiều (BR-11)?"}
        A4 -- "Sai thứ tự" --> A5["Throw OrderStatusTransitionException & báo lỗi"]
        A4 -- "Đúng" --> A6{"Trạng thái đích là cancelled?"}
        A6 -- "Có" --> A7["Hoàn kho từng BookCover + ghi StockMovement ('cancel_return'); nếu đã trả tiền thì chuyển refunded"]
        A6 -- "Không" --> A8{"Đích là completed & chưa paid?"}
        A8 -- "Có (đơn COD)" --> A9["Đánh dấu payment_status = paid & tính vào doanh thu BR-12"]
        A8 -- "Không" --> A10["Lưu trạng thái mới & commit"]
        A7 --> A10
        A9 --> A10
    end

    subgraph FlowImport["Luồng Admin nhập kho nguyên tử (/admin/books)"]
        B1(["Admin chọn biến thể bìa & số lượng nhập"]) --> B2["Kiểm tra Gate::authorize('admin') & validate 1..100000"]
        B2 --> B3["BookCoverService::adjustStock trong DB::transaction"]
        B3 --> B4["lockForUpdate BookCover, cộng tồn kho & đồng bộ tổng Book"]
        B4 --> B5["Ghi lịch sử StockMovement (type = 'import', user_id, note)"]
    end
```
