# Thiết kế

Lưu ERD nguồn, bộ 6 sơ đồ UML chuẩn theo mã nguồn thực tế và tài liệu kiến trúc của Nhóm 12. Quy tắc tổ chức code nằm trong [architecture.md](../architecture.md).

## Sơ đồ Thiết kế

| Hạng mục | Tài liệu | Nội dung chính |
| --- | --- | --- |
| **Database ERD** | [erd.md](erd.md) | Sơ đồ `erDiagram` Mermaid và đặc tả bảng/quan hệ CSDL. |
| **Use Case Diagram** | [use-case-diagram.md](uml/use-case-diagram.md) | Tác nhân (Khách vãng lai, Khách hàng, Quản trị viên) và 17 ca sử dụng `TK`, `SP`, `GH`, `DH`, `QT`, `Wishlist`, `Rating`. |
| **Activity Diagram** | [activity-diagram.md](uml/activity-diagram.md) | 3 luồng hoạt động lõi: Mua hàng & đồng bộ giỏ Session/DB (`AD-01`), Hủy đơn hoàn kho (`AD-02`), Admin xử lý đơn & nhập kho (`AD-03`). |
| **Class Diagram** | [class-diagram.md](uml/class-diagram.md) | 12 Eloquent Models (`CD-01`) và 6 Services, `LoginResponse`, `CategoryPolicy` (`CD-02`). |
| **Sequence Diagram** | [sequence-diagram.md](uml/sequence-diagram.md) | Trình tự Đặt hàng Transaction + `lockForUpdate` (`SD-01`), Hủy đơn (`SD-02`), Đăng nhập Admin & chuyển trạng thái (`SD-03`). |
| **Component Diagram** | [component-diagram.md](uml/component-diagram.md) | Kiến trúc phân tầng Presentation → Routing/Middleware → Controllers/Livewire → Services → Models/MySQL/Storage. |
| **Deployment Diagram** | [deployment-diagram.md](uml/deployment-diagram.md) | Hạ tầng Runtime LEMP Stack (`DD-01`) và Pipeline CI GitHub Actions + MySQL 8.0 (`DD-02`). |
