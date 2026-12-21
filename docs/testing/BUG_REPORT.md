# Báo cáo lỗi (Bug Report)

- **Requirement:** TEST-02, TEST-03 · **WBS:** 2.3.3, 3.6
- **Nguồn phát hiện:** review pull request (đọc code, đối chiếu SRS/BR), CI (Pint, PHPStan, Pest) và chạy test trên máy.
- **Tài liệu liên quan:** [TEST_EXECUTION_REPORT.md](TEST_EXECUTION_REPORT.md) · [TEST_CASES_SPRINT3.md](TEST_CASES_SPRINT3.md) · mục 11 của [TEST_CASES_SPRINT2.md](TEST_CASES_SPRINT2.md) · mẫu báo lỗi [`.github/ISSUE_TEMPLATE/bug.md`](../../.github/ISSUE_TEMPLATE/bug.md)

## 0. Quy ước

- **Mức độ:** `Cao` = sai dữ liệu, lỗi 500, lỗ hổng phân quyền hoặc làm CI đỏ; `Trung bình` = sai quy tắc nghiệp vụ hoặc luồng dùng bị gián đoạn; `Thấp` = giao diện, hiệu năng nhỏ, trường hợp hiếm.
- **Trạng thái:** `Đã sửa` (ghi PR/commit sửa) · `Không merge` (PR có lỗi bị đóng, chức năng làm lại ở PR khác) · `Mở` (đã ghi nhận, chưa sửa).
- Lỗi phát hiện **khi review** được sửa ngay trong PR đó hoặc PR sửa riêng, nên phần lớn **không lọt vào `main`**.

## 1. Danh sách lỗi

| Mã | Mức độ | Phát hiện ở | Mô tả lỗi | Ảnh hưởng | Cách xử lý | Trạng thái | Test bảo vệ |
|---|---|---|---|---|---|---|---|
| BUG-01 | Cao | Review PR #24 (2.1.1) | `BookController::update()` kiểu cũ: sách có **nhiều loại bìa** mà gửi `price`/`stock` không kèm `cover_type` thì ghi vào loại bìa bất kỳ | Sai giá và tồn kho của loại bìa (SP-07) | Từ chối khi sách có > 1 loại bìa mà không chỉ rõ `cover_type` | Đã sửa – **#26** | `BookCoverIntegrityTest` |
| BUG-02 | Cao | Review PR #36 (QT-01) | Admin hủy đơn hoàn kho vào `books.stock` thay vì `book_covers` (không qua `BookCoverService`); kiểm tra trạng thái **ngoài transaction**, không khóa đơn; bảng chuyển trạng thái cho phép *pending → shipping*, *shipping → cancelled* | Sai tồn kho, có thể **hoàn kho 2 lần**; vi phạm BR-11 | Đóng PR. Làm lại bằng `OrderStatusService`: khóa đơn, đọc lại trạng thái trong transaction, hoàn kho qua `adjustStock('cancel_return')`, bảng chuyển đúng BR-11 | Không merge – làm lại ở **#78** | `Admin/AdminOrdersTest` |
| BUG-03 | Trung bình | Review PR #42 (3.1.2) | Dashboard admin tính doanh thu = `sum(total)` của mọi đơn **chưa hủy** | Doanh thu sai BR-12 (gồm phí ship, gồm đơn chưa hoàn thành) | Doanh thu = `sum(subtotal)` của đơn **Hoàn thành** | Không merge – làm đúng ở **#78** | `AdminOrdersTest › tổng quan: doanh thu… (BR-12)` |
| BUG-04 | Trung bình | Review PR #42 | PR sửa cả các key `lang/vi.json` ngoài phạm vi dashboard → **4 test CI lỗi** (`BookRatingTest` không thấy câu thông báo) | CI đỏ, bản dịch trang khác bị mất | Trả các key về như `main` | Không merge (PR đóng) | `Books/BookRatingTest` |
| BUG-05 | Trung bình | Review PR #41 | Trang `/sach`: bộ lọc chạy **phía trình duyệt** (`preventDefault`) nên chỉ lọc 12 sách của trang hiện tại; sắp xếp "bán chạy" đọc `sold_count` trong khi controller trả `sold` | Lọc thiếu kết quả; sắp xếp bán chạy luôn bằng 0 | Giữ bộ lọc phía server; dùng đúng cột `sold` | Đã sửa trên `main` (giữ bộ lọc phía server khi gộp #41 với #43) | `Books/BookCatalogTest › bán chạy…` |
| BUG-06 | Cao | Review PR #45 / #47 (3.3) | Xóa tài khoản có đơn **Hoàn thành/Đã hủy**: `orders.user_id` là `restrictOnDelete` → `QueryException` | **Lỗi 500** cho khách | Chặn xóa khi có bất kỳ đơn nào, kiểm tra trong transaction có `lockForUpdate` | Đã sửa – **#48** | `Dashboard/AccountTest › tài khoản có đơn completed không xóa được nhưng không lỗi 500` |
| BUG-07 | Trung bình | Review PR #45 / #47 | Đổi email đặt `email_verified_at = null` nhưng không gửi lại mail xác minh | Khách bị chặn khỏi `/dashboard` (middleware `verified`) | Khóa trường email trong form hồ sơ (TK-04) | Đã sửa – **#48** | `Dashboard/ProfileTest › gửi kèm email khác thì email không đổi` |
| BUG-08 | Cao | Review PR #55 (Wishlist) | Giải conflict sai làm **xóa 216 dòng** `docs/architecture/erd.md` (mục "Thống kê các quan hệ", "Danh sách các bảng") | Mất tài liệu ERD | Khôi phục 2 mục, bổ sung bảng `wishlist_items` | Đã sửa (ERD trên `main` đủ các mục) | — (tài liệu) |
| BUG-09 | Cao | Review PR #60 | PR xóa đoạn chuyển hướng admin trong `DashboardController` và **sửa luôn test** để CI vẫn xanh | Admin đăng nhập vào trang tài khoản khách, không có nút nào sang `/admin` (phải gõ URL) | Middleware `ConfineAdminToPanel` giới hạn admin trong trang quản trị; `LoginResponse` đưa admin thẳng vào `/admin` | Đã sửa – **#69**, **#81** (test **#57**) | `Admin/AdminPanelOnlyTest`, `DashboardTest`, `Auth/AuthenticationTest › admin đăng nhập xong vào thẳng trang quản trị` |
| BUG-10 | Cao | CI của PR #61 | Giải conflict `lang/vi.json` thiếu dấu phẩy (dòng 510) → JSON không hợp lệ; thêm 5 key bị trùng | **210 test lỗi 500** (Laravel không đọc được file dịch) | Thêm dấu phẩy, xóa 5 key trùng | Đã sửa – commit `f6a66f3`, `53ac4ba` | Toàn bộ test có `__()` |
| BUG-11 | Cao | CI của PR #70 | Giải conflict `app/Livewire/Admin/Categories/Index.php` sai: `#[Layout]` nằm giữa các `use`, 2 dòng `use` bị lặp | **Lỗi cú pháp PHP**, Pint thất bại | Reset nhánh về commit gốc, làm lại sạch | Đã xử lý – làm lại ở **#77** | `Admin/AdminLayoutTest` |
| BUG-12 | Trung bình | Review 1.3.1 | `config/app.php` để `timezone = UTC` | Giờ tạo đơn, ngày hiển thị lệch 7 tiếng | Đổi sang `Asia/Ho_Chi_Minh` | Đã sửa – **#65** | `Orders/PlaceOrderTest › mã đơn tăng dần trong ngày theo giờ Việt Nam (BR-10)` |
| BUG-13 | Trung bình | Review 1.3.1 | Chức năng quên mật khẩu vẫn bật dù TK-03 đã chuyển sang *Won't* | Có trang/tính năng ngoài phạm vi, chưa kiểm thử | Tắt `Features::resetPasswords()`, gỡ đăng ký view/action liên quan | Đã sửa – **#65** | `Auth/PasswordResetTest` (tự bỏ qua) |
| BUG-14 | Trung bình | Review 1.3.1 | Giới hạn đăng nhập `Limit::perMinute(5)`: chỉ khóa **1 phút**, khi bị khóa trả **trang lỗi 429** | Sai BR-13 (khóa 5 phút, báo trên form) | `Limit::perMinutes(5, 5)` + `->response()` quay lại form kèm lỗi ở ô email | Đã sửa – **#65** | `Auth/AuthenticationTest › BR-13: sai 5 lần thì khóa 5 phút…` |
| BUG-15 | Thấp | Chạy test sau BUG-12 | `PlaceOrderTest` giả lập giờ theo UTC (`17:30` = 00:30 ngày hôm sau giờ VN) | 1 test lỗi sau khi đổi múi giờ | Giả lập trực tiếp giờ Việt Nam `2026-12-02 00:30:00` | Đã sửa – **#65** | `Orders/PlaceOrderTest` |
| BUG-16 | Thấp | Review PR #54 | Còn `bg-white`/`text-white` ở `orders/show.blade.php`, `dashboard.blade.php` | Khối trắng chói ở theme tối, sai quy ước token màu | Đổi sang `bg-paper`, `bg-surface`, `text-on-brand` | Đã sửa – **#66** | — (giao diện, TC-UI-01) |
| BUG-17 | Cao | Review PR #56 | PR xóa token `.dark` trong `app.css` trong khi `main` đã có nút chuyển Sáng/Tối | Nút "Tối" chỉ đổi một phần giao diện | Đóng PR (nhóm giữ dark mode có nút chuyển) | Không merge | — |
| BUG-18 | Thấp | Review PR #43 | `Book::averageRating()` / `ratingsCount()` tự chạy truy vấn khi chưa nạp sẵn `withAvg`/`withCount` | Nguy cơ N+1 nếu trang mới dùng `book-card` mà quên nạp sẵn (NFR-PERF-02) | Trả `0.0` / `0` khi chưa nạp sẵn (`withAvg`/`withCount`/`ratings`); bổ sung `withAvg`/`withCount` ở trang chủ `/` | Đã sửa – **feature/seo-perf-and-my-fixes** | `Books/BookRatingTest › averageRating và ratingsCount…`, `› trang chủ nạp sẵn đánh giá…` |
| BUG-19 | Thấp | Review PR #55 | `WishlistController::toggle()` dùng `firstOrCreate`; bấm ♡ 2 lần rất nhanh có thể vấp ràng buộc unique | Có thể lỗi 500 (hiếm) | Đề xuất: đổi sang `createOrFirst` | **Mở** | TC-YT-05 (thủ công) |
| BUG-20 | Thấp | Review PR #81 | `GET /orders` không có route (chỉ có `POST /orders`) | Gõ tay `/orders` thấy lỗi 405 | Đề xuất: chuyển hướng `GET /orders` sang tab đơn hàng trong dashboard | **Mở** | — |
| BUG-21 | Thấp | Review PR #49 | Sách đã chọn bị xóa khỏi giỏ ở tab khác ngay trước khi đặt hàng → đơn vẫn tạo nhưng thiếu cuốn đó, không báo | Khách không biết đơn thiếu sách (hiếm) | So khớp số dòng giỏ hàng đặt được với danh sách `selectedCoverIds`; báo lỗi nếu lệch | Đã sửa – **feature/seo-perf-and-my-fixes** | `Cart/CartSelectionCheckoutTest › đặt hàng báo lỗi nếu một sản phẩm đã chọn bị xóa…` |
| BUG-22 | Thấp | Review PR #80 | `Admin/Books/Index` coi `?category=` toàn chữ số là **id** (`ctype_digit`) | Danh mục có slug toàn số (vd `2024`) bị lọc nhầm | Ưu tiên tìm theo `slug` trước, chỉ fallback theo `id` nếu không có slug khớp | Đã sửa – **feature/seo-perf-and-my-fixes** | `Admin/BookManageUiTest › lọc admin books theo query category…` |

## 2. Thống kê

| Mức độ | Tổng | Đã sửa / không merge | Mở |
|---|---|---|---|
| Cao | 8 | 8 | 0 |
| Trung bình | 7 | 7 | 0 |
| Thấp | 7 | 5 | 2 |
| **Tổng** | **22** | **20** | **2** |

| Nguồn phát hiện | Số lỗi | Mã |
|---|---|---|
| Review pull request | 16 | BUG-01…09, BUG-16…22 |
| CI (Pint / Pest) | 2 | BUG-10, BUG-11 |
| Review lại chức năng đã merge (1.3.1) | 3 | BUG-12, BUG-13, BUG-14 |
| Chạy test trên máy sau khi sửa | 1 | BUG-15 |

## 3. Bài học rút ra

1. **Giải conflict là nguồn lỗi lớn nhất** (BUG-08, BUG-10, BUG-11): sau khi giải conflict phải chạy `composer test` trên máy và kiểm tra tab *Problems* của VS Code (JSON/PHP) trước khi push. Không giải conflict file code trên giao diện web của GitHub.
2. **Không sửa test để CI xanh khi chưa hiểu test đó bảo vệ điều gì** (BUG-09).
3. **Mọi thay đổi tồn kho phải qua `BookCoverService::adjustStock()`** và chạy trong transaction có khóa dòng (BUG-01, BUG-02).
4. **Đối chiếu SRS/BR khi review**, không chỉ đọc code chạy được hay không (BUG-03, BUG-14).

## 4. Cách báo lỗi mới

Tạo Issue trên GitHub theo mẫu [`.github/ISSUE_TEMPLATE/bug.md`](../../.github/ISSUE_TEMPLATE/bug.md) (requirement và môi trường, các bước tái hiện, kết quả thực tế, kết quả mong đợi), rồi thêm một dòng vào bảng mục 1 với mã `BUG-xx` kế tiếp.
