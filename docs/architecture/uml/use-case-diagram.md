# Use Case Diagram — Website bán sách online README.md

Tài liệu mô hình hóa toàn bộ tác nhân và các ca sử dụng (Use Case) dựa trên đặc tả [SRS.md](../../requirements/SRS.md) và mã nguồn thực tế trên nhánh `main`.

## 1. Sơ đồ Use Case tổng quát

```mermaid
flowchart LR
    Guest["Khách vãng lai"]
    Customer["Khách hàng"]
    Admin["Quản trị viên"]

    Guest -.->|kế thừa| Customer

    subgraph System["Hệ thống Website bán sách online README.md"]
        direction TB

        subgraph AuthGroup["Tài khoản & Phân quyền (TK)"]
            UC_REG(["UC-01: Đăng ký (TK-01)"])
            UC_LOGIN(["UC-02: Đăng nhập / Đăng xuất (TK-02)"])
            UC_PROFILE(["UC-03: Cập nhật hồ sơ & Đổi mật khẩu (TK-04)"])
            UC_ADDR(["UC-04: Quản lý sổ địa chỉ (TK-05)"])
            UC_LANG(["UC-05: Chuyển ngôn ngữ VI / EN"])
        end

        subgraph ShopGroup["Xem sách, Giỏ hàng & Đặt hàng (SP / GH / DH)"]
            UC_BROWSE(["UC-06: Xem, tìm kiếm & lọc sách (SP-01..03)"])
            UC_DETAIL(["UC-07: Xem chi tiết & chọn loại bìa (SP-04, SP-07)"])
            UC_CART(["UC-08: Quản lý giỏ hàng (GH-01)"])
            UC_SYNC(["UC-09: Đồng bộ giỏ Session vào DB (GH-02)"])
            UC_CHECKOUT(["UC-10: Đặt hàng COD / QR tĩnh (DH-01, DH-02)"])
            UC_ORDERS(["UC-11: Theo dõi & Hủy đơn hàng (DH-03, DH-04)"])
            UC_WISHLIST(["UC-12: Quản lý danh sách yêu thích (Wishlist)"])
            UC_RATE(["UC-13: Đánh giá sách 1-5 sao (3.5)"])
        end

        subgraph AdminGroup["Quản trị hệ thống (QT / SP)"]
            UC_DASH(["UC-14: Xem Dashboard doanh thu & đơn (QT-03)"])
            UC_ORD_MGT(["UC-15: Xử lý & cập nhật trạng thái đơn (QT-01)"])
            UC_BOOK_MGT(["UC-16: Quản lý sách, biến thể bìa & Nhập kho (SP-06, SP-07, QT-02)"])
            UC_CAT_MGT(["UC-17: Quản lý danh mục sách (SP-05)"])
        end
    end

    Guest --> UC_REG
    Guest --> UC_LOGIN
    Guest --> UC_LANG
    Guest --> UC_BROWSE
    Guest --> UC_DETAIL
    Guest --> UC_CART

    Customer --> UC_PROFILE
    Customer --> UC_ADDR
    Customer --> UC_CHECKOUT
    Customer --> UC_ORDERS
    Customer --> UC_WISHLIST
    Customer --> UC_RATE

    UC_LOGIN -. "«include»" .-> UC_SYNC
    UC_CHECKOUT -. "«include»" .-> UC_CART
    UC_BROWSE -. "«extend»" .-> UC_DETAIL
    UC_DETAIL -. "«extend»" .-> UC_WISHLIST
    UC_DETAIL -. "«extend»" .-> UC_RATE

    Admin --> UC_LOGIN
    Admin --> UC_LANG
    Admin --> UC_DASH
    Admin --> UC_ORD_MGT
    Admin --> UC_BOOK_MGT
    Admin --> UC_CAT_MGT
```

## 2. Bảng tổng hợp Tác nhân & Ca sử dụng

| Tác nhân | Phạm vi quyền hạn | Route / Thành phần chính |
| --- | --- | --- |
| **Khách vãng lai** | Xem sách, tìm kiếm/lọc, chọn loại bìa, thêm giỏ hàng (Session), chuyển đổi VI/EN, đăng ký/đăng nhập | `/`, `/books`, `/books/{slug}`, `/categories/{slug}`, `/cart`, `/register`, `/login` |
| **Khách hàng** (`role = customer`) | Kế thừa toàn bộ quyền khách vãng lai; đồng bộ giỏ Session→DB, thanh toán COD/QR, xem & hủy đơn *Chờ xác nhận*, quản lý hồ sơ/địa chỉ, Wishlist, đánh giá sách đã mua | `/checkout`, `/orders/{code}`, `/dashboard`, `/wishlist` |
| **Quản trị viên** (`role = admin`) | Bị tách riêng vào khu vực quản trị bởi `ConfineAdminToPanel`: xem KPI Dashboard, cập nhật trạng thái đơn 1 chiều, CRUD sách & biến thể bìa, nhập kho nguyên tử, CRUD/ẩn danh mục | `/admin`, `/admin/orders`, `/admin/books`, `/admin/categories` |

> **Ghi chú phạm vi theo SRS:** `TK-03` (Quên mật khẩu) thuộc nhóm *Won't* trong phiên bản hiện tại (chưa dùng mail server thực); `QT-04` (Quản lý danh sách khách hàng) thuộc nhóm *Could* dự kiến cho giai đoạn mở rộng.
