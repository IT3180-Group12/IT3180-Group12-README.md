# Bộ test case Sprint 3: Quản trị, Tài khoản & Hoàn thiện sản phẩm

- **WBS:** 3.6 · **Requirement:** TEST-03 ·
- **Phạm vi:** TK-01/02 (chuyển hướng sau đăng nhập, BR-13), TK-04, TK-05, TK-06; DH-03; QT-01; QT-02 (trang Tồn kho, ngưỡng sắp hết); SP-01..07 (hiển thị, đánh giá, quản lý danh mục/sách); Wishlist; URL tiếng Anh & EN/VI; NFR-SEC.
- **Tiêu chí TEST-03:** kiểm thử phân quyền theo ma trận vai trò × trang, bảo mật XSS/giả mạo dữ liệu, các quy tắc BR-09, BR-11, BR-12, BR-13, BR-15, BR-17.
- **Tiếp nối:** [TEST_CASES_SPRINT2.md](TEST_CASES_SPRINT2.md) (giỏ hàng, đặt hàng, hủy đơn). Kết quả chạy: [TEST_EXECUTION_REPORT.md](TEST_EXECUTION_REPORT.md). Lỗi phát hiện: [BUG_REPORT.md](BUG_REPORT.md).

## 0. Thông tin chung

### Môi trường

| Mục | Giá trị |
|---|---|
| Code | nhánh `main`, commit `fe8c8d1` (14/12/2026) |
| CSDL test tự động | `bookstore_test` (máy), `testing_db` (CI), MySQL 8 |
| CSDL test thủ công | `bookstore`, sau `php artisan migrate:fresh --seed` |
| Tài khoản mẫu | Khách: `vana@gmail.com` / `Password@123` · Admin: `admin@bookstore.vn` / `Admin@123` |
| Múi giờ ứng dụng | `Asia/Ho_Chi_Minh` |

### Cách chạy

```bash
composer test                                   # toàn bộ: Pint → PHPStan → Pest
php artisan test tests/Feature/Admin            # quản trị
php artisan test tests/Feature/Dashboard        # tài khoản khách hàng
php artisan test tests/Feature/Auth             # đăng nhập, phân quyền
```

### Quy ước

- **Loại:** `TĐ` = có test tự động (Pest), `TC` = kiểm thủ công trên trình duyệt, `TĐ+TC` = cả hai.
- **Kết quả:** `Đạt (TĐ)` = test tự động pass ở lần chạy CI ghi trong [TEST_EXECUTION_REPORT.md](TEST_EXECUTION_REPORT.md) · `Không đạt` (ghi mã lỗi) · `Chưa chạy (TC)` = cần người kiểm thủ công điền.
- Cột **Test tự động** ghi `File › tên test` trong `tests/Feature/`.

---

## 1. TK-06: Phân quyền và khu quản trị

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-PQ-01 | TK-06, NFR-SEC-05 | Khách vãng lai mở `/admin` | Chuyển về `/login` | TĐ | `Auth/AdminAccessTest › visitor vào /admin bị chuyển về trang đăng nhập` | Đạt (TĐ) |
| TC-PQ-02 | TK-06, NFR-SEC-05 | Khách hàng đăng nhập mở `/admin` | 403 | TĐ | `Auth/AdminAccessTest › customer vào /admin bị chặn 403` | Đạt (TĐ) |
| TC-PQ-03 | TK-06 | Quét **mọi** route `admin.*` với 3 vai trò | Vãng lai → `/login`, khách hàng → 403, admin → 200 | TĐ | `Admin/AdminLayoutTest › mọi trang admin: chưa đăng nhập → /login, khách hàng → 403, admin → 200` | Đạt (TĐ) |
| TC-PQ-04 | TK-06 | Đăng ký gửi kèm `role=admin` | Tài khoản tạo ra vẫn là `customer` | TĐ | `Auth/AdminAccessTest › đăng ký kèm role=admin vẫn chỉ là customer` | Đạt (TĐ) |
| TC-PQ-05 | TK-06 | Admin đăng xuất rồi mở lại `/admin` | Không vào được | TĐ | `Auth/AdminAccessTest › đăng xuất xong thì không vào /admin được nữa` | Đạt (TĐ) |
| TC-PQ-06 | TK-06 | Admin mở trang của khách (trang chủ, `/books`, `/cart`, `/dashboard`, `/wishlist`…) | Bị chuyển về `/admin` | TĐ | `Admin/AdminPanelOnlyTest › admin mở trang của khách bị đưa về trang quản trị`, `DashboardTest › admin truy cập /dashboard bị chuyển về trang quản trị` | Đạt (TĐ) |
| TC-PQ-07 | TK-06 | Admin gửi thao tác của khách (thêm giỏ, đặt hàng, yêu thích) | 403; `CartService`/`OrderService` cũng từ chối khi gọi trực tiếp | TĐ | `Admin/AdminPanelOnlyTest › admin gửi thao tác của khách bị chặn 403`, `› CartService từ chối…`, `› OrderService từ chối tạo đơn cho admin` | Đạt (TĐ) |
| TC-PQ-08 | TK-06 | Admin đổi ngôn ngữ, đăng xuất, thao tác Livewire trong trang quản trị | Vẫn dùng được | TĐ | `Admin/AdminPanelOnlyTest › admin vẫn dùng được trang quản trị, đổi ngôn ngữ và đăng xuất`, `› endpoint cập nhật của Livewire nằm trong danh sách cho phép của admin` | Đạt (TĐ) |
| TC-PQ-09 | TK-06 | Khách vãng lai và khách hàng dùng shop bình thường | Không bị ảnh hưởng bởi giới hạn admin | TĐ | `Admin/AdminPanelOnlyTest › khách vãng lai và khách hàng không bị ảnh hưởng` | Đạt (TĐ) |
| TC-PQ-10 | TK-06 | Sidebar quản trị | Có link tới trang đang có, đánh dấu trang đang mở; ẩn mục chưa có route | TĐ | `Admin/AdminLayoutTest › sidebar có link tới các trang admin hiện có…`, `› sidebar không hiện mục cho trang chưa có route` | Đạt (TĐ) |
| TC-PQ-11 | TK-06 | Chạy lại seeder | Không ghi đè tài khoản admin đã có | TĐ | `Auth/AdminAccessTest › chạy lại seeder không ghi đè tài khoản admin đã có` | Đạt (TĐ) |

## 2. TK-01/02: Đăng nhập, đăng ký và chuyển hướng

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-DN-01 | TK-02 | Đăng nhập đúng email + mật khẩu | Vào hệ thống | TĐ | `Auth/AuthenticationTest › users can authenticate using the login screen` | Đạt (TĐ) |
| TC-DN-02 | TK-02 | Sai mật khẩu / email chưa đăng ký | Bị từ chối, cùng một thông báo chung | TĐ | `Auth/AuthenticationTest › users can not authenticate with invalid password`, `› users cannot authenticate with an unregistered email` | Đạt (TĐ) |
| TC-DN-03 | TK-02, BR-13 | Sai 5 lần → lần 6 nhập đúng → chờ 5 phút → đăng nhập lại | Lần 6 bị chặn, lỗi hiện trên form; sau 5 phút đăng nhập được | TĐ+TC | `Auth/AuthenticationTest › BR-13: sai 5 lần thì khóa 5 phút và báo lỗi trên form` | Đạt (TĐ) · TC: Chưa chạy |
| TC-DN-04 | TK-02 | Khách đang ở `/checkout` bị yêu cầu đăng nhập → đăng nhập | Quay lại đúng `/checkout` | TĐ | `Auth/AuthenticationTest › khách hàng đang dở trang thanh toán thì đăng nhập xong quay lại đúng trang đó` | Đạt (TĐ) |
| TC-DN-05 | TK-02 | Admin đăng nhập | Vào thẳng `/admin` | TĐ | `Auth/AuthenticationTest › admin đăng nhập xong vào thẳng trang quản trị` | Đạt (TĐ) |
| TC-DN-06 | TK-02 | Admin đang dở `/admin/orders` → đăng nhập | Quay lại đúng trang quản trị đó | TĐ | `Auth/AuthenticationTest › admin đang dở một trang quản trị thì đăng nhập xong quay lại trang đó` | Đạt (TĐ) |
| TC-DN-07 | TK-02 | Admin có `url.intended` là trang khách hàng | Vẫn về `/admin` | TĐ | `Auth/AuthenticationTest › admin bị đưa về trang quản trị dù url.intended là trang khách hàng` | Đạt (TĐ) |
| TC-DN-08 | TK-02 | Đăng xuất | Hủy phiên | TĐ | `Auth/AuthenticationTest › users can logout` | Đạt (TĐ) |
| TC-DK-01 | TK-01 | Đăng ký hợp lệ | Tạo tài khoản customer | TĐ | `Auth/RegistrationTest › new users can register` | Đạt (TĐ) |
| TC-DK-02 | TK-01 | Email trùng / mật khẩu ngắn / xác nhận không khớp | Bị từ chối, báo lỗi đúng trường | TĐ | `Auth/RegistrationTest › users cannot register with an existing email`, `› …short password`, `› …mismatched password confirmation` | Đạt (TĐ) |
| TC-DK-03 | TK-03 (Won't) | Mở trang quên mật khẩu | Chức năng tắt: không có link, route không tồn tại | TĐ | `Auth/PasswordResetTest` (4 test **bỏ qua** vì tính năng tắt) | Đạt (đúng thiết kế) |

## 3. TK-04: Hồ sơ và tài khoản

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-HS-01 | TK-04 | Cập nhật tên và số điện thoại hợp lệ | Lưu thành công | TĐ | `Dashboard/ProfileTest › cập nhật tên và số điện thoại hợp lệ` | Đạt (TĐ) |
| TC-HS-02 | TK-04 | Nhập SĐT `+84…` / sai định dạng / để trống | `+84` → `0…`; sai bị từ chối; trống lưu `null` | TĐ | `Dashboard/ProfileTest › số điện thoại +84 được chuẩn hóa về dạng 0`, `› …sai định dạng bị từ chối`, `› …rỗng được lưu thành null` | Đạt (TĐ) |
| TC-HS-03 | TK-04 | Gửi kèm email khác khi cập nhật hồ sơ | Email không đổi | TĐ | `Dashboard/ProfileTest › gửi kèm email khác thì email không đổi` | Đạt (TĐ) |
| TC-HS-04 | TK-04 | Tải ảnh đại diện: ảnh hợp lệ / file không phải ảnh / ảnh > 2 MB | Lưu ảnh; 2 trường hợp sau bị từ chối | TĐ | `Dashboard/ProfileTest › tải ảnh đại diện mới…`, `› file không phải ảnh bị từ chối`, `› ảnh lớn hơn 2 MB bị từ chối` | Đạt (TĐ) |
| TC-HS-05 | TK-04 | Thay / xóa ảnh đại diện | File cũ bị xóa khỏi disk | TĐ | `Dashboard/ProfileTest › thay ảnh đại diện thì file cũ bị xóa`, `› xóa ảnh đại diện xóa file và cột avatar` | Đạt (TĐ) |
| TC-HS-06 | TK-04 | Đổi mật khẩu: đúng / sai mật khẩu hiện tại / xác nhận không khớp | Chỉ trường hợp đúng được đổi | TĐ | `Dashboard/AccountTest › đổi mật khẩu thành công`, `› sai mật khẩu hiện tại…`, `› xác nhận mật khẩu không khớp bị từ chối` | Đạt (TĐ) |
| TC-HS-07 | TK-04 | Xóa tài khoản chưa có đơn | Xóa user và đăng xuất | TĐ | `Dashboard/AccountTest › xóa tài khoản không có đơn thì xóa user và đăng xuất` | Đạt (TĐ) |
| TC-HS-08 | TK-04 | Xóa tài khoản đã có đơn (completed / pending) | Bị chặn kèm thông báo, **không lỗi 500** | TĐ | `Dashboard/AccountTest › tài khoản có đơn completed không xóa được nhưng không lỗi 500`, `› …pending…` | Đạt (TĐ) |
| TC-HS-09 | TK-04 | Khách chưa đăng nhập gửi cập nhật hồ sơ | Bị chặn | TĐ | `Dashboard/ProfileTest › khách chưa đăng nhập không cập nhật được hồ sơ` | Đạt (TĐ) |

## 4. TK-05: Sổ địa chỉ

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-DC-01 | TK-05, BR-15 | Thêm địa chỉ đầu tiên | Tự là mặc định | TĐ | `Dashboard/AddressBookTest › địa chỉ đầu tiên tự động là mặc định` | Đạt (TĐ) |
| TC-DC-02 | TK-05, BR-15 | Thêm địa chỉ có chọn "mặc định" | Mặc định chuyển sang, chỉ còn 1 mặc định | TĐ | `Dashboard/AddressBookTest › thêm địa chỉ có is_default thì mặc định chuyển sang…` | Đạt (TĐ) |
| TC-DC-03 | TK-05 | Sửa địa chỉ / đặt làm mặc định | Cập nhật đúng trường; cờ mặc định không bị đổi khi chỉ sửa | TĐ | `Dashboard/AddressBookTest › sửa địa chỉ cập nhật đúng các trường`, `› sửa địa chỉ mặc định không làm đổi cờ mặc định`, `› đặt địa chỉ làm mặc định` | Đạt (TĐ) |
| TC-DC-04 | TK-05, BR-15 | Xóa địa chỉ mặc định | Địa chỉ tạo gần nhất còn lại thành mặc định | TĐ | `Dashboard/AddressBookTest › xóa địa chỉ mặc định thì địa chỉ tạo gần nhất còn lại thành mặc định` | Đạt (TĐ) |
| TC-DC-05 | TK-05, NFR-SEC-05 | Sửa / đặt mặc định / xóa địa chỉ của người khác | Bị chặn | TĐ | `Dashboard/AddressBookTest › người khác không sửa, đặt mặc định hay xóa được địa chỉ không phải của mình` | Đạt (TĐ) |
| TC-DC-06 | TK-05, BR-06 | Sửa địa chỉ đã dùng cho đơn cũ | Đơn cũ giữ nguyên địa chỉ snapshot | TĐ | `Dashboard/AddressBookTest › sửa địa chỉ không làm đổi snapshot của đơn cũ` | Đạt (TĐ) |
| TC-DC-07 | TK-05 | SĐT `+84…` / SĐT sai | Chuẩn hóa; lỗi hiện đúng form (thêm/sửa) | TĐ | `Dashboard/AddressBookTest › số điện thoại địa chỉ được chuẩn hóa +84`, `› …sai nằm trong bag address…`, `› lỗi sửa địa chỉ nằm trong bag addressEdit` | Đạt (TĐ) |

## 5. DH-03: Lịch sử đơn của khách

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-LS-01 | DH-03, NFR-SEC-05 | Hai khách cùng có đơn, mỗi người mở dashboard | Chỉ thấy đơn của mình | TĐ | `Dashboard/OrdersTest › dashboard chỉ hiển thị đơn của chính khách đang đăng nhập`, `Dashboard/LocaleTest › đơn của khách khác không xuất hiện trên dashboard` | Đạt (TĐ) |
| TC-LS-02 | DH-03, NFR-SEC-05 | Mở `/orders/{mã}` của người khác (đổi mã trên URL) | 404 | TĐ | `Dashboard/OrdersTest › chi tiết đơn của người khác trả về 404` | Đạt (TĐ) |
| TC-LS-03 | DH-03, NFR-PERF-02 | Khách có nhiều đơn | Không phát sinh N+1 query | TĐ | `Dashboard/OrdersTest › dashboard không phát sinh N+1 khi có nhiều đơn` | Đạt (TĐ) |
| TC-LS-04 | DH-04 | Hủy đơn đã "Đã xác nhận" từ trang chi tiết | Hiện lỗi, đơn giữ nguyên | TĐ | `Dashboard/OrdersTest › hủy đơn đã xác nhận hiển thị lỗi trên trang chi tiết` | Đạt (TĐ) |
| TC-LS-05 | DH-03 | Chọn tiếng Anh rồi mở dashboard / chi tiết đơn / đăng nhập lại | Giao diện giữ tiếng Anh | TĐ | `Dashboard/LocaleTest › chọn tiếng Anh…`, `› locale được giữ khi mở chi tiết đơn`, `› locale tiếng Anh được giữ sau khi đăng nhập` | Đạt (TĐ) |

## 6. QT-01: Quản lý đơn hàng (Admin)

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-QT-01 | QT-01, BR-11 | Đổi trạng thái sai thứ tự (nhảy cóc, quay lui, hủy khi đang giao) | Bị từ chối, đơn giữ nguyên | TĐ | `Admin/AdminOrdersTest › chuyển trạng thái sai thứ tự bị từ chối, đơn giữ nguyên` | Đạt (TĐ) |
| TC-QT-02 | QT-01, DH-04 | Admin hủy đơn "Chờ xác nhận" có 2 loại bìa | Hoàn kho từng loại bìa, ghi lịch sử kho `cancel_return` | TĐ | `Admin/AdminOrdersTest › hủy đơn: hoàn kho từng loại bìa và ghi nhật ký kho cancel_return` | Đạt (TĐ) |
| TC-QT-03 | QT-01 | Hủy đơn đã thanh toán | Trạng thái thanh toán → đã hoàn tiền | TĐ | `Admin/AdminOrdersTest › hủy đơn đã thanh toán: chuyển sang đã hoàn tiền` | Đạt (TĐ) |
| TC-QT-04 | QT-01 | Hoàn thành đơn COD chưa thu tiền | Tự đánh dấu đã thanh toán | TĐ | `Admin/AdminOrdersTest › hoàn thành đơn COD chưa thu tiền: tự đánh dấu đã thanh toán` | Đạt (TĐ) |
| TC-QT-05 | QT-01, BR-12 | Có đơn hoàn thành, đơn hủy, đơn đang giao; xem Tổng quan | Doanh thu = tổng tiền hàng (không phí ship) của đơn hoàn thành | TĐ | `Admin/AdminOrdersTest › tổng quan: doanh thu chỉ tính tiền hàng của đơn hoàn thành (BR-12)` | Đạt (TĐ) |
| TC-QT-06 | QT-01 | Danh sách đơn: lọc theo trạng thái, tìm theo mã/SĐT | Kết quả đúng | TĐ | `Admin/AdminOrdersTest › danh sách đơn: lọc theo trạng thái và tìm theo mã/SĐT` | Đạt (TĐ) |
| TC-QT-07 | QT-01 | Danh sách > 20 đơn | Phân trang 20 đơn/trang | TĐ | `Admin/AdminOrdersTest › danh sách đơn: phân trang 20 đơn/trang` | Đạt (TĐ) |
| TC-QT-08 | QT-01, BR-11 | Đổi trạng thái nhanh trên dòng danh sách (đúng và sai) | Đúng thì cập nhật; sai thì báo lỗi | TĐ | `Admin/AdminOrdersTest › danh sách đơn: đổi trạng thái nhanh và báo lỗi khi chuyển sai` | Đạt (TĐ) |
| TC-QT-09 | QT-01 | Mở `/admin/orders/{mã}` | Hiện sách đã đặt (snapshot), đổi được trạng thái | TĐ | `Admin/AdminOrdersTest › chi tiết đơn: mở theo mã đơn, hiện sách đã đặt và đổi được trạng thái` | Đạt (TĐ) |
| TC-QT-10 | QT-01, NFR-SEC-05 | Khách hàng gọi thẳng action đổi trạng thái qua Livewire | Bị chặn | TĐ | `Admin/AdminOrdersTest › khách hàng không gọi được action đổi trạng thái qua Livewire` | Đạt (TĐ) |
| TC-QT-11 | QT-01, BR-17 | Có loại bìa tồn kho ≤ ngưỡng (mặc định 5); mở Tổng quan | Hiện trong danh sách "sắp hết hàng", có link "Xem tất cả" sang trang Tồn kho | TĐ | `LowStockThresholdTest › trang Tổng quan admin liệt kê loại bìa sắp hết theo ngưỡng Admin cấu hình`, `› khối Sắp hết hàng ở trang Tổng quan có link Xem tất cả sang trang Tồn kho` | Đạt (TĐ)\* |
| TC-QT-12 | QT-01 | Hai admin cùng đổi trạng thái một đơn | Chỉ một thao tác áp dụng, không hoàn kho 2 lần (khóa đơn trong transaction) | TC | — (logic `lockForUpdate` trong `OrderStatusService`) | Chưa chạy (TC) |

## 7. SP-05: Quản lý danh mục (Admin)

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-DM-01 | SP-05 | Thêm danh mục; tên trống hoặc trùng | Thêm được; tên trống/trùng bị từ chối | TĐ | `Admin/CategoryManageTest › admin can create a new category via Livewire`, `› category name is required and must be unique` | Đạt (TĐ) |
| TC-DM-02 | SP-05 | Nhập tên mới | Slug tự sinh | TĐ | `Admin/CategoryManageTest › slug is automatically generated when name is updated` | Đạt (TĐ) |
| TC-DM-03 | SP-05 | Slug trùng sau chuẩn hóa / chỉ có ký tự đặc biệt | Bị từ chối, **không lỗi CSDL** | TĐ | `Admin/CategoryManageTest › slug normalization rejects duplicate slug…`, `› …special characters only slug…`, `› update rejects normalized duplicate or empty slug…` | Đạt (TĐ) |
| TC-DM-04 | SP-05 | Sửa danh mục; bật/tắt hiển thị | Cập nhật đúng | TĐ | `Admin/CategoryManageTest › admin can update an existing category`, `› admin can toggle category active status` | Đạt (TĐ) |
| TC-DM-05 | SP-05, BR-09 | Xóa danh mục còn sách | Bị chặn, modal gợi ý chuyển sang ẩn | TĐ | `Admin/CategoryManageTest › admin cannot delete a category that has books under rule BR-09`, `› admin can switch blocked category to inactive from warning modal` | Đạt (TĐ) |
| TC-DM-06 | SP-05 | Xóa danh mục rỗng | Xóa được | TĐ | `Admin/CategoryManageTest › admin can delete an empty category without books` | Đạt (TĐ) |
| TC-DM-07 | BR-09 | Ẩn danh mục | Sách thuộc danh mục bị ẩn khỏi khách; `/categories/{slug}` của danh mục ẩn → 404 | TĐ | `Admin/CategoryManageTest › hidden category hides its books from customers query…`, `› the public category alias returns 404 for hidden and unknown categories` | Đạt (TĐ) |
| TC-DM-08 | NFR-SEC-05 | Khách hàng / admin bị thu quyền gọi action Livewire | Bị chặn, CSDL không đổi | TĐ | `Admin/CategoryManageTest › customer is blocked from accessing livewire component…`, `› revoked admin cannot execute livewire actions…` | Đạt (TĐ) |
| TC-DM-09 | SP-05 | Bấm tên/số sách của danh mục | Sang `/admin/books` đã lọc theo danh mục | TĐ | `Admin/CategoryManageTest › admin categories link to admin books filtered by category slug or id via URL` | Đạt (TĐ) |
| TC-DM-10 | SP-05, i18n | Đổi VI/EN trên trang danh mục; modal chặn xóa | Đủ bản dịch, thông báo không lộ mã quy tắc nội bộ | TĐ | `Admin/CategoryManageTest › admin categories page supports switching…`, `› delete-blocked modal displays clean user-friendly copy…` | Đạt (TĐ) |

## 8. SP-06/07: Quản lý sách và tồn kho (Admin)

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-QS-01 | SP-06, NFR-SEC-05 | Khách vãng lai / khách hàng mở trang quản lý sách | Bị chặn (cả trang lẫn component Livewire) | TĐ | `Admin/BookManageUiTest › guests and customers cannot access admin books page or Livewire component` | Đạt (TĐ) |
| TC-QS-02 | SP-06, SP-07 | Thêm sách kèm ảnh bìa và nhiều loại bìa | Tạo sách và các loại bìa | TĐ | `Admin/BookManageUiTest › admin can create a book with cover image and multiple cover variants` | Đạt (TĐ) |
| TC-QS-03 | SP-06 | Thiếu trường bắt buộc / ảnh quá lớn / ISBN sai / loại bìa sai | Bị từ chối, báo lỗi đúng trường | TĐ | `Admin/BookManageUiTest › create book validates mandatory fields, image size, ISBN, and cover variants` | Đạt (TĐ) |
| TC-QS-04 | SP-06, SP-07 | Sửa sách, ẩn/hiện; xóa loại bìa đã có lịch sử kho | Sửa được; không xóa được loại bìa có lịch sử kho | TĐ | `Admin/BookManageUiTest › admin can edit book, toggle visibility, and cannot remove cover variant with stock history` | Đạt (TĐ) |
| TC-QS-05 | SP-07 | Lọc sách theo từ khóa, danh mục, NXB, tồn kho; nhập kho | Lọc đúng; nhập kho cập nhật nguyên tử | TĐ | `Admin/BookManageUiTest › admin can filter books by search, category, publisher, inventory status and import stock atomically` | Đạt (TĐ) |
| TC-QS-06 | SP-07 | Sửa giá/tồn kho kiểu cũ trên sách có nhiều loại bìa | Bị từ chối, không ghi sai loại bìa | TĐ | `BookCoverIntegrityTest` (13 test) | Đạt (TĐ) |

## 8b. QT-02: Trang Tồn kho và ngưỡng sắp hết (Admin)

Trang `/admin/inventory` (route `admin.inventory.index`, màn hình M16). Ngưỡng "Sắp hết hàng" (BR-17) lưu trong bảng `settings`, mặc định 5.

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-KHO-01 | QT-02, NFR-SEC-05 | Khách vãng lai / khách hàng mở `/admin/inventory` | Chưa đăng nhập → `/login`; khách hàng → 403 | TĐ | `Admin/AdminLayoutTest › mọi trang admin: chưa đăng nhập → /login, khách hàng → 403, admin → 200` | Đạt (TĐ)\* |
| TC-KHO-02 | QT-02 | Mở trang bất kỳ của admin | Sidebar có mục "Tồn kho", được đánh dấu khi đang mở | TĐ | `Admin/AdminLayoutTest › sidebar có mục Tồn kho trỏ tới trang quản lý tồn kho và đánh dấu khi đang mở` | Đạt (TĐ)\* |
| TC-KHO-03 | QT-02, BR-17 | Đổi ngưỡng từ 5 thành 8, bấm "Lưu ngưỡng" | Báo đã cập nhật; cả hệ thống dùng ngưỡng 8 | TĐ | `Admin/InventoryPageTest › admin lưu ngưỡng sắp hết hàng mới thì cả hệ thống dùng ngưỡng đó` | Đạt (TĐ)\* |
| TC-KHO-04 | BR-17 | Nhập ngưỡng trống, 0, -1, 1001, `abc`, 7.5 | Bị chặn, báo lỗi; ngưỡng giữ nguyên | TĐ | `Admin/InventoryPageTest › ngưỡng sắp hết hàng không hợp lệ bị chặn và giữ nguyên ngưỡng cũ` (6 trường hợp) | Đạt (TĐ)\* |
| TC-KHO-05 | BR-17 | Ngưỡng 10, loại bìa còn 8 cuốn; mở chi tiết sách, giỏ hàng, Tổng quan, Quản lý sách | Đều cảnh báo "Chỉ còn 8 cuốn" / "Sắp hết (8)"; về ngưỡng 5 thì hết cảnh báo | TĐ | `LowStockThresholdTest › isLowStock và scope lowStock…`, `› trang chi tiết sách…`, `› trang giỏ hàng…`, `› trang Tổng quan admin…`, `› danh sách sách của admin…` | Đạt (TĐ)\* |
| TC-KHO-06 | BR-17 | Xóa cấu hình trong `settings` hoặc lưu giá trị rác; máy chưa migrate bảng `settings` | Dùng ngưỡng mặc định trong `config/bookstore.php`, không lỗi trang | TĐ | `LowStockThresholdTest › chưa có cấu hình…`, `› giá trị cấu hình không hợp lệ…`; `SettingTest` (6 test) | Đạt (TĐ)\* |
| TC-KHO-07 | QT-02 | Có loại bìa tồn 0, 3, 5, 20; bấm lọc "Cần nhập", "Sắp hết", "Hết hàng"; sửa `?filter=xyz` trên URL | Đếm đúng; mặc định "Cần nhập" (tồn ít nhất lên đầu); lọc đúng; bộ lọc lạ về mặc định | TĐ | `Admin/InventoryPageTest › tóm tắt đếm đúng…`, `› mặc định liệt kê…`, `› lọc nhanh Sắp hết và Hết hàng…`, `› bộ lọc không hợp lệ…` | Đạt (TĐ)\* |
| TC-KHO-08 | QT-02 | Bấm "Nhập kho" ở loại bìa còn 3, nhập 7, ghi chú "Lô nhập tháng 12" | Tồn = 10; đúng 1 dòng `stock_movements` loại `import`, đúng người thao tác và ghi chú | TĐ | `Admin/InventoryPageTest › nhập kho nhanh cộng tồn nguyên tử và ghi đúng một dòng nhật ký kho` | Đạt (TĐ)\* |
| TC-KHO-09 | QT-02 | Số lượng trống, 0, -5, 100001, chữ; ghi chú > 255 ký tự; loại bìa không tồn tại | Bị chặn, tồn kho và nhật ký kho không đổi | TĐ | `Admin/InventoryPageTest › số lượng nhập kho không hợp lệ…` (5 trường hợp), `› ghi chú nhập kho dài quá 255 ký tự…`, `› nhập kho cho loại bìa không tồn tại…` | Đạt (TĐ)\* |
| TC-KHO-10 | NFR-SEC-05 | Khách hàng gọi thẳng action lưu ngưỡng / nhập kho qua Livewire | 403, dữ liệu không đổi | TĐ | `Admin/InventoryPageTest › khách hàng không gọi được thao tác lưu ngưỡng…`, `› khách hàng không nhập kho được…` | Đạt (TĐ)\* |
| TC-KHO-11 | QT-02 | Có nhập kho, bán hàng (kèm đơn), điều chỉnh không người thao tác; có hơn 20 biến động | Lịch sử 20 dòng mới nhất: đúng loại, dấu +/-, người thao tác hoặc "Hệ thống", mã đơn có link | TĐ | `Admin/InventoryPageTest › lịch sử kho hiện đúng loại…`, `› lịch sử kho chỉ hiện 20 biến động gần nhất` | Đạt (TĐ)\* |
| TC-KHO-12 | NFR-SEC-03 | Ghi chú nhập kho chứa `<script>` | Hiển thị dạng chữ, không chạy | TĐ | `Admin/InventoryPageTest › ghi chú trong lịch sử kho được escape, không chạy được mã` | Đạt (TĐ)\* |
| TC-KHO-13 | NFR-PERF-02 | Lịch sử có nhiều dòng (sách, loại bìa, người, đơn khác nhau) | Số truy vấn không tăng theo số dòng (không N+1) | TĐ | `Admin/InventoryPageTest › số truy vấn của trang tồn kho không tăng theo số dòng lịch sử (không N+1)` | Đạt (TĐ)\* |
| TC-KHO-14 | QT-02 | Mở `/admin/inventory` ở theme tối, bấm EN/VI, mở modal Nhập kho | Chữ đọc rõ, dịch đủ; luôn chỉ một nút đỏ đô | TĐ+TC | `Admin/InventoryPageTest › màn hình luôn chỉ có một nút chính đỏ đô…` (phần nút) | Chưa chạy (TC) |

\* Pass trên máy và CI của PR QT-02; cập nhật vào [TEST_EXECUTION_REPORT.md](TEST_EXECUTION_REPORT.md) ở lần chạy báo cáo tiếp theo.

## 9. SP-01..04: Hiển thị sản phẩm và đánh giá

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-SP-01 | SP-01, BR-18 | Mở `/books` | Phân trang 12 cuốn/trang | TĐ | `Books/BookCatalogTest › danh sách phân trang 12 cuốn mỗi trang` | Đạt (TĐ) |
| TC-SP-02 | SP-02 | Tìm theo tên, tác giả, ISBN có dấu gạch | Ra đúng sách | TĐ | `Books/BookCatalogTest › tìm kiếm theo tên sách`, `› …tác giả`, `› tìm theo ISBN nhập kèm dấu gạch ngang…` | Đạt (TĐ) |
| TC-SP-03 | SP-03 | Lọc danh mục + NXB + khoảng giá; giá từ > giá đến | Kết hợp đúng; khoảng giá sai báo lỗi | TĐ | `Books/BookCatalogTest › lọc theo nhà xuất bản và khoảng giá kết hợp được với nhau`, `› giá từ lớn hơn giá đến thì báo lỗi` | Đạt (TĐ) |
| TC-SP-04 | SP-01 | Sắp xếp theo giá, bán chạy, đánh giá | Đúng thứ tự; bán chạy không tính đơn hủy | TĐ | `Books/BookCatalogTest › sắp xếp theo giá…`, `› bán chạy cộng dồn số lượng qua nhiều loại bìa…`, `› sắp xếp theo đánh giá cao nhất…` | Đạt (TĐ) |
| TC-SP-05 | SP-04, BR-08, BR-09 | Mở sách bị ẩn / thuộc danh mục ẩn / slug sai | 404 | TĐ | `Books/BookCatalogTest › sách bị ẩn không hiện ở danh sách…`, `› slug không tồn tại trả về 404`, `› sách thuộc danh mục bị ẩn…` | Đạt (TĐ) |
| TC-SP-06 | SP-04, BR-17 | Sách hết hàng / sắp hết | Nhãn "Hết hàng" / hiện số còn lại | TĐ | `Books/BookCatalogTest › sách hết hàng hiện nhãn hết hàng…`, `› sách sắp hết hiện số lượng còn lại` | Đạt (TĐ) |
| TC-SP-07 | Đánh giá (WBS 3.5.1) | Người chưa mua / đơn chưa hoàn thành gửi đánh giá | Bị chặn (cả khi gọi thẳng service/component) | TĐ | `Books/BookRatingTest › người dùng chưa mua sách hoặc đơn chưa hoàn thành thì không thể đánh giá`, `› …bị chặn khi gọi trực tiếp service hoặc component` | Đạt (TĐ) |
| TC-SP-08 | Đánh giá | Khách đã nhận hàng đánh giá 1–5 sao, nhận xét ≤ 500 ký tự; đánh giá lại | Lưu; đánh giá lại không tạo bản ghi trùng | TĐ | `Books/BookRatingTest › khách đã hoàn thành đơn…`, `› chỉ chấp nhận số sao từ 1 đến 5…`, `› cập nhật lại đánh giá không tạo bản ghi trùng…` | Đạt (TĐ) |
| TC-SP-09 | Đánh giá | Xóa đánh giá của mình | Không ảnh hưởng đánh giá người khác | TĐ | `Books/BookRatingTest › khách hàng có thể xóa đánh giá của chính mình…` | Đạt (TĐ) |

## 10. Wishlist (danh sách yêu thích)

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-YT-01 | Wishlist | Khách vãng lai mở `/wishlist` hoặc bấm ♡ | Chuyển về đăng nhập | TĐ | `WishlistTest › guest visiting or toggling wishlist is redirected to login` | Đạt (TĐ) |
| TC-YT-02 | Wishlist | Bấm ♡ chưa đăng nhập → đăng nhập | Quay lại trang sách, sách đã vào danh sách yêu thích | TĐ | `WishlistTest › khách bấm yêu thích khi chưa đăng nhập: đăng nhập xong quay lại trang sách…` | Đạt (TĐ) |
| TC-YT-03 | Wishlist | Thêm, xem, bỏ yêu thích | Đúng trạng thái | TĐ | `WishlistTest › authenticated user can add book to wishlist, view it, and toggle it off` | Đạt (TĐ) |
| TC-YT-04 | Wishlist, BR-08 | Yêu thích sách bị ẩn | Bị từ chối (404) | TĐ | `WishlistTest › user cannot toggle wishlist for hidden book` | Đạt (TĐ) |
| TC-YT-05 | Wishlist | Bấm ♡ liên tục 2 lần thật nhanh | Không lỗi 500, không bản ghi trùng | TC | — | Chưa chạy (TC) |

## 11. URL tiếng Anh và đa ngôn ngữ

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-URL-01 | NF-01 (SEO) | Mở link cũ `/sach?category=x&page=2`, `/sach/{slug}`, `/danh-muc/{slug}`, giỏ hàng, yêu thích, đơn hàng | 301 sang link tiếng Anh, giữ query string | TĐ | `LegacyUrlRedirectTest` (7 test) | Đạt (TĐ) |
| TC-URL-02 | NFR-SEC-04 | POST/PATCH theo đường dẫn cũ | 404, không giữ alias cho thao tác ghi | TĐ | `LegacyUrlRedirectTest › không giữ alias cho thao tác ghi dữ liệu bằng đường dẫn cũ` | Đạt (TĐ) |
| TC-NN-01 | i18n | Đổi ngôn ngữ trên header; ngôn ngữ không hỗ trợ | Lưu vào session, quay lại trang trước; ngôn ngữ lạ → 404 | TĐ | `LocaleSwitchTest` (3 test) | Đạt (TĐ) |
| TC-NN-02 | i18n | Chạy luồng giỏ → thanh toán → đặt hàng thành công bằng tiếng Anh (COD và QR) | Không còn chữ tiếng Việt | TĐ | `I18n/CheckoutFlowLocalizationTest` (2 test) | Đạt (TĐ) |

## 12. NFR-SEC: Bảo mật

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-BM-01 | NFR-SEC-03 | Tên sách / nhận xét / thông tin đơn chứa `<script>` | Hiển thị dạng chữ, không chạy | TĐ | `Books/BookCatalogTest › tên sách chứa mã HTML…`, `Books/BookRatingTest › nhận xét chứa mã HTML độc hại…`, `Checkout/CheckoutPageTest › trang đặt hàng thành công thoát mã HTML…` | Đạt (TĐ) |
| TC-BM-02 | NFR-SEC-05 | Sửa `bookId` khóa (`#[Locked]`) từ trình duyệt khi đánh giá | Bị chặn | TĐ | `Books/BookRatingTest › không thể giả mạo bookId đã khóa từ phía client` | Đạt (TĐ) |
| TC-BM-03 | BR-07 | Client gửi kèm `payment_status`, `shipping_fee`, `total` giả | Bị bỏ qua, server tự tính | TĐ | `Orders/PaymentMethodTest › client giả mạo payment_status, shipping_fee hoặc total khi đặt hàng đều bị bỏ qua` | Đạt (TĐ) |
| TC-BM-04 | NFR-SEC-02 | Nhập `' OR 1=1 --` vào ô tìm kiếm sách, tìm đơn (admin), đăng nhập | Không lỗi SQL, không lộ dữ liệu | TC | — (mọi truy vấn dùng Eloquent có tham số) | Chưa chạy (TC) |
| TC-BM-05 | NFR-SEC-04 | Gửi form đặt hàng / hủy đơn / đăng xuất **thiếu CSRF token** (sửa HTML bằng DevTools) | 419 | TC | — | Chưa chạy (TC) |
| TC-BM-06 | — | Chạy test nhầm vào CSDL thật `bookstore` | Test tự dừng trước khi xóa dữ liệu | TĐ | `TestDatabaseGuardTest` (4 test) | Đạt (TĐ) |

## 13. Ca kiểm thủ công giao diện (TC)

| Mã | Dữ liệu / bước | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| TC-UI-01 | Bật Sáng/Tối trong tài khoản, mở trang chủ, `/books`, chi tiết sách, giỏ, thanh toán, chi tiết đơn | Không có khối trắng chói ở theme tối; chữ đọc rõ | Chưa chạy (TC) |
| TC-UI-02 | Mở các trang trên ở 360px, 768px, 1280px | Không tràn ngang; sidebar admin thu gọn thành nút ☰ trên điện thoại | Chưa chạy (TC) |
| TC-UI-03 | Bấm EN/VI trên mọi trang khách và trang quản trị | Không còn chữ chưa dịch | Chưa chạy (TC) |
| TC-UI-04 | Admin hủy đơn bằng hộp xác nhận trên trang | Hộp xác nhận hiện, bấm hủy mới gửi | Chưa chạy (TC) |

## 14. Tổng hợp

| Nhóm | Số ca | Đạt (TĐ) | Chưa chạy (TC) | Không đạt |
|---|---|---|---|---|
| 1. Phân quyền (TK-06) | 11 | 11 | 0 | 0 |
| 2. Đăng nhập / đăng ký | 11 | 11 | 0 (TC-DN-03 phần thủ công) | 0 |
| 3. Hồ sơ và tài khoản (TK-04) | 9 | 9 | 0 | 0 |
| 4. Sổ địa chỉ (TK-05) | 7 | 7 | 0 | 0 |
| 5. Lịch sử đơn (DH-03) | 5 | 5 | 0 | 0 |
| 6. Quản lý đơn (QT-01) | 12 | 11 | 1 | 0 |
| 7. Quản lý danh mục (SP-05) | 10 | 10 | 0 | 0 |
| 8. Quản lý sách (SP-06/07) | 6 | 6 | 0 | 0 |
| 8b. Trang Tồn kho (QT-02) | 14 | 13 | 1 | 0 |
| 9. Hiển thị và đánh giá | 9 | 9 | 0 | 0 |
| 10. Wishlist | 5 | 4 | 1 | 0 |
| 11. URL và đa ngôn ngữ | 4 | 4 | 0 | 0 |
| 12. Bảo mật | 6 | 4 | 2 | 0 |
| 13. Giao diện thủ công | 4 | 0 | 4 | 0 |
| **Tổng** | **113** | **104** | **9** | **0** |

**Việc còn lại:** người kiểm thử chạy 9 ca `Chưa chạy (TC)` trên máy (dữ liệu `migrate:fresh --seed`), điền kết quả, và ghi lỗi mới vào [BUG_REPORT.md](BUG_REPORT.md).

**Chưa có chức năng để kiểm thử:** QT-04 (quản lý khách hàng, mức Could). Trang lịch sử kho của QT-02 nay là trang Tồn kho (`admin.inventory.index`), xem mục 8b.
