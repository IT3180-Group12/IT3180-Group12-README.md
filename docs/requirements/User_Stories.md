# User Stories – Website bán sách online README.md

| Hạng mục | Nội dung |
| --- | --- |
| Phiên bản | 1.1 – 21/12/2026 (TK-04 hoàn thành) |
| Nguồn | [SRS](SRS.md) mục 4 (tiêu chí chấp nhận đầy đủ), [Product Backlog](Product_Backlog.md) (SP, phụ trách, sprint), [Product Vision](ProductVision.md) |

## 1. Quy ước

- **Mã:** trùng mã yêu cầu trong SRS (TK, SP, GH, DH, QT) để dùng làm tên Issue và tên nhánh. Story bổ sung ngoài SRS v1.0 được đánh dấu **(bổ sung)**.
- **Ưu tiên (MoSCoW):** Must · Should · Could · Won't (theo SRS và Product Backlog).
- **Tiêu chí chấp nhận:** viết dạng *Cho trước / Khi / Thì*; chỉ nêu các ý chính, bản đầy đủ ở SRS mục 4 và các quy tắc BR-xx.
- **Trạng thái:** ✅ Xong · 🟡 Xong một phần (ghi rõ phần thiếu) · ❌ Chưa làm · ⛔ Không làm trong phiên bản này (Won't).
- **Test:** đường dẫn tính từ `tests/Feature/`.

## 2. Vai trò

| Vai trò | Mô tả |
| --- | --- |
| Khách vãng lai | Chưa đăng nhập: xem, tìm, lọc sách; thêm vào giỏ; đăng ký, đăng nhập |
| Khách hàng | Đã đăng nhập: mọi quyền của khách vãng lai + đặt hàng, hồ sơ, sổ địa chỉ, lịch sử đơn, hủy đơn, yêu thích, đánh giá |
| Quản trị viên (Admin) | Chủ shop/nhân viên: chỉ dùng các trang `/admin` (danh mục, sách, tồn kho, đơn hàng, tổng quan, tài khoản admin) |

## 3. Tổng hợp

| Mã | User story (rút gọn) | Ưu tiên | Sprint | Trạng thái | Test tự động |
| --- | --- | --- | --- | --- | --- |
| TK-01 | Đăng ký tài khoản | Must | 1 | ✅ | `Auth/RegistrationTest` |
| TK-02 | Đăng nhập / đăng xuất, khóa tạm khi sai nhiều lần | Must | 1 | ✅ | `Auth/AuthenticationTest` |
| TK-03 | Quên mật khẩu qua email | Won't | — | ⛔ | `Auth/PasswordResetTest` (tự bỏ qua) |
| TK-04 | Cập nhật hồ sơ, đổi mật khẩu | Should | 1 | ✅ | `Dashboard/ProfileTest`, `Dashboard/AccountTest` |
| TK-05 | Sổ địa chỉ, địa chỉ mặc định | Must | 1 | ✅ | `Dashboard/AddressBookTest` |
| TK-06 | Phân quyền khách / admin | Must | 1 | ✅ | `Auth/AdminAccessTest`, `Admin/AdminLayoutTest`, `Admin/AdminPanelOnlyTest` |
| TK-07 | Admin đổi mật khẩu, sửa tên **(bổ sung)** | Must | 3 | ✅ | `Admin/AdminAccountTest` |
| SP-01 | Danh sách sách, phân trang, sắp xếp | Must | 1 | ✅ | `Books/BookCatalogTest` |
| SP-02 | Tìm kiếm theo tên, tác giả, ISBN | Should | 1 | ✅ | `Books/BookCatalogTest` |
| SP-03 | Lọc theo danh mục, giá, NXB | Should | 1 | ✅ | `Books/BookCatalogTest` |
| SP-04 | Chi tiết sách | Must | 1 | ✅ | `Books/BookCatalogTest`, `Books/BookVariantSelectionTest` |
| SP-05 | Admin quản lý danh mục | Must | 1 | ✅ | `Admin/CategoryManageTest` |
| SP-06 | Admin quản lý sách | Must | 1 | ✅ | `Admin/BookManageUiTest`, `BookManagementTest` |
| SP-07 | Loại bìa sách (giá, tồn kho riêng) | Must | 2 | ✅ | `BookCoverIntegrityTest`, `Books/BookVariantSelectionTest` |
| SP-08 | Đánh giá sách bằng sao **(bổ sung)** | — | 3 | ✅ | `Books/BookRatingTest` |
| SP-09 | Danh sách yêu thích (wishlist) **(bổ sung)** | — | 3 | ✅ | `WishlistTest` |
| GH-01 | Giỏ hàng + mini-cart | Must | 2 | ✅ | `Cart/CartCrudTest`, `Cart/CartPageTest`, `Cart/MiniCartTest`, `Cart/CartSelectionCheckoutTest` |
| GH-02 | Gộp giỏ khi đăng nhập | Should | 2 | ✅ | `Cart/CartSyncTest` |
| DH-01 | Thanh toán (COD / QR chuyển khoản) | Must | 2 | ✅ | `Checkout/CheckoutPageTest`, `Orders/PaymentMethodTest` |
| DH-02 | Tạo đơn trong transaction, trừ kho | Must | 2 | ✅ | `Orders/PlaceOrderTest` |
| DH-03 | Lịch sử và chi tiết đơn | Must | 2 | ✅ | `Dashboard/OrdersTest` |
| DH-04 | Khách hủy đơn "Chờ xác nhận" | Must | 2 | ✅ | `Orders/CancelOrderTest` |
| QT-01 | Admin quản lý đơn hàng | Must | 3 | ✅ | `Admin/AdminOrdersTest`, `Admin/AdminOrderStatusLogTest` |
| QT-02 | Admin quản lý tồn kho, cảnh báo sắp hết | Must | 3 | ✅ | `Admin/BookManageUiTest`, `Admin/InventoryPageTest`, `LowStockThresholdTest`, `SettingTest` |
| QT-03 | Dashboard doanh thu, bán chạy | Should | 3 | 🟡 | `Admin/AdminOrdersTest` (phần tổng quan) |
| QT-04 | Admin xem danh sách khách hàng | Could | 3 | ❌ | — |
| UI-01 | Chuyển ngôn ngữ Việt / Anh **(bổ sung)** | — | 2 | ✅ | `LocaleSwitchTest`, `Dashboard/LocaleTest`, `I18n/CheckoutFlowLocalizationTest` |

**Cách đếm tỷ lệ hoàn thành (phạm vi phiên bản 1.0)**

| | Số story | Ghi chú |
| --- | --- | --- |
| Mã trong SRS | 23 | TK-01..06, SP-01..07, GH-01..02, DH-01..04, QT-01..04 |
| − TK-03 | −1 | Won't (FUT-13), không thuộc phiên bản này |
| − QT-04 | −1 | Could, dời sang v2 theo Sprint Backlog |
| + Story bổ sung | +4 | TK-07, SP-08, SP-09, UI-01 (đã làm, cần cập nhật vào SRS) |
| **Phạm vi v1.0** | **25** | |
| ✅ Hoàn thành đầy đủ tiêu chí chấp nhận | **24 / 25 (96%)** | |
| 🟡 Đã chạy luồng chính, còn thiếu tiêu chí phụ | 1 / 25 | QT-03 (chi tiết ở mục 4) |

---

## 4. Chi tiết

### 4.1 Epic E1 – Tài khoản

#### TK-01 Đăng ký · Must · Sprint 1 · ✅
**Là** khách vãng lai, **tôi muốn** đăng ký tài khoản bằng họ tên, email và mật khẩu **để** đặt hàng và theo dõi đơn của mình.

**Tiêu chí chấp nhận**
- Cho trước email chưa có trong hệ thống, khi tôi nhập đủ thông tin hợp lệ, thì hệ thống tạo đúng 1 tài khoản vai trò `customer`, mật khẩu lưu dạng băm, và tôi được đăng nhập ngay.
- Cho trước email đã tồn tại (kể cả khác hoa/thường – BR-02), khi tôi đăng ký, thì bị từ chối kèm thông báo rõ ràng.
- Khi tôi gửi kèm `role=admin`, thì tài khoản vẫn là `customer` (không tự nâng quyền).

#### TK-02 Đăng nhập / Đăng xuất · Must · Sprint 1 · ✅
**Là** người dùng, **tôi muốn** đăng nhập (có "Ghi nhớ đăng nhập") và đăng xuất **để** dùng tài khoản an toàn.

**Tiêu chí chấp nhận**
- Khách hàng đăng nhập đúng thì về trang trước đó hoặc trang chủ; admin đăng nhập đúng thì vào thẳng `/admin`.
- Sai email hoặc sai mật khẩu đều hiện cùng một thông báo chung.
- Sai 5 lần liên tiếp (theo email + IP) thì bị khóa 5 phút và báo thời gian chờ ngay trên form, kể cả nhập đúng trong lúc bị khóa (BR-13).
- Đăng xuất bằng form POST có CSRF token.

#### TK-03 Quên mật khẩu · Won't · ⛔
**Là** khách hàng quên mật khẩu, **tôi muốn** nhận link đặt lại mật khẩu qua email **để** lấy lại tài khoản.

Chuyển sang Won't theo Agile Plan final (Product Backlog FUT-13) vì cần dịch vụ gửi email. `Features::resetPasswords()` đã tắt trong `config/fortify.php`; test tự bỏ qua.

#### TK-04 Cập nhật hồ sơ, đổi mật khẩu · Should · Sprint 1 · ✅
**Là** khách hàng, **tôi muốn** sửa họ tên, số điện thoại, ảnh đại diện và đổi mật khẩu **để** thông tin luôn chính xác và tài khoản an toàn.

**Tiêu chí chấp nhận**
- Số điện thoại 10 chữ số, bắt đầu bằng 0; dữ liệu hợp lệ được lưu và hiển thị lại.
- Email không sửa được trong phiên bản này.
- Đổi mật khẩu phải nhập đúng mật khẩu hiện tại; mật khẩu mới yếu hơn BR-03 bị từ chối.
- *(Nên có)* Đổi mật khẩu xong thì các phiên đăng nhập khác bị đăng xuất.

**Đã làm:** đổi mật khẩu thành công thì xoay `remember_token` và xóa các phiên khác của user trong bảng `sessions`, giữ phiên hiện tại (`App\Actions\LogoutOtherSessions`, gọi từ `DashboardController::updatePassword`). Test: `Dashboard/AccountTest`.

#### TK-05 Sổ địa chỉ · Must · Sprint 1 · ✅
**Là** khách hàng, **tôi muốn** lưu nhiều địa chỉ nhận hàng và chọn một địa chỉ mặc định **để** đặt hàng nhanh.

**Tiêu chí chấp nhận**
- Luôn có tối đa một địa chỉ mặc định; địa chỉ đầu tiên tự là mặc định; xóa địa chỉ mặc định thì địa chỉ tạo gần nhất còn lại thành mặc định (BR-15).
- Đổi ID trên URL để sửa/xóa địa chỉ của người khác thì bị từ chối (403/404).
- Xóa địa chỉ không làm đổi các đơn cũ (BR-06).

#### TK-06 Phân quyền · Must · Sprint 1 · ✅
**Là** hệ thống, **tôi muốn** phân biệt khách hàng và admin **để** chặn truy cập trái phép.

**Tiêu chí chấp nhận**
- Mọi trang `/admin/*`: chưa đăng nhập thì về `/login`; khách hàng nhận 403; admin vào được. Test tự quét mọi route `admin.*`.
- Mọi action Livewire của trang admin tự kiểm tra `Gate::authorize('admin')`.
- Admin chỉ dùng được trang quản trị: mở trang của khách thì bị đưa về `/admin`, gửi thao tác của khách (đặt hàng, giỏ, wishlist) thì nhận 403.
- Đơn, địa chỉ, hồ sơ kiểm tra quyền sở hữu ở phía server.

#### TK-07 Tài khoản admin **(bổ sung)** · Must · Sprint 3 · ✅
**Là** admin, **tôi muốn** đổi mật khẩu và tên hiển thị của mình **để** thay mật khẩu mặc định và xử lý ngay khi nghi bị lộ.

**Tiêu chí chấp nhận**
- Bấm khối tên/email ở góc dưới sidebar thì mở `/admin/account`.
- Đổi mật khẩu phải nhập đúng mật khẩu hiện tại, dùng chung luật độ mạnh với phía khách.
- Sai mật khẩu hiện tại 5 lần trong 1 phút thì bị khóa tạm, kể cả lần nhập đúng sau đó.
- Đổi xong thì các phiên đăng nhập khác bị đăng xuất.
- Mật khẩu admin ban đầu lấy từ `ADMIN_PASSWORD` trong `.env`; trên production mà chưa đặt thì seeder dừng lại.

Lý do bổ sung: SRS Phụ lục A3 yêu cầu "đổi mật khẩu ngay lần đầu" nhưng không có story tương ứng.

### 4.2 Epic E2 – Sách và danh mục

#### SP-01 Danh sách sách · Must · Sprint 1 · ✅
**Là** khách, **tôi muốn** xem danh sách sách có phân trang và sắp xếp **để** tìm sách phù hợp.

**Tiêu chí chấp nhận**
- 12 sách/trang (BR-18); sắp xếp mới nhất (mặc định), giá tăng, giá giảm, bán chạy (BR-12).
- Chỉ hiện sách đang hiển thị thuộc danh mục đang hiển thị (BR-08, BR-09); sách hết hàng vẫn hiện, gắn nhãn "Hết hàng".
- Trang, sắp xếp, bộ lọc nằm trên URL; chuyển trang không mất tham số.

#### SP-02 Tìm kiếm · Should · Sprint 1 · ✅
**Là** khách, **tôi muốn** tìm sách theo tên, tác giả hoặc ISBN **để** đến nhanh cuốn sách cần mua.

**Tiêu chí chấp nhận**
- Khớp một phần, không phân biệt hoa/thường, bỏ qua dấu tiếng Việt (tìm "nguyen nhat anh" ra sách có dấu).
- ISBN có hoặc không có dấu gạch đều tìm được.
- Không có kết quả thì hiện thông báo "Không tìm thấy".

#### SP-03 Lọc · Should · Sprint 1 · ✅
**Là** khách, **tôi muốn** lọc theo danh mục, khoảng giá và nhà xuất bản **để** thu hẹp kết quả.

**Tiêu chí chấp nhận**
- Các điều kiện kết hợp theo AND và cộng với từ khóa tìm kiếm; có nút "Xóa bộ lọc".
- Lọc chạy phía server, áp dụng trên toàn bộ sách (không chỉ trang hiện tại).

#### SP-04 Chi tiết sách · Must · Sprint 1 · ✅
**Là** khách, **tôi muốn** xem đầy đủ thông tin một cuốn sách **để** quyết định mua.

**Tiêu chí chấp nhận**
- Hiển thị ảnh bìa, tên, tác giả, NXB, năm XB, số trang, ISBN, mô tả, giá và tình trạng theo loại bìa ("Còn hàng" / "Chỉ còn N cuốn" / "Hết hàng").
- URL `/books/{slug}`; sách bị ẩn hoặc không tồn tại trả 404.
- Mỗi sách có `<title>` và `meta description` riêng.
- Không thêm vào giỏ được loại bìa đã hết hàng.

#### SP-05 Quản lý danh mục · Must · Sprint 1 · ✅
**Là** admin, **tôi muốn** thêm, sửa, ẩn/hiện, xóa danh mục **để** tổ chức sách gọn gàng.

**Tiêu chí chấp nhận**
- Tên bắt buộc, không trùng; slug tự sinh, duy nhất.
- Danh mục đang có sách thì không xóa được (kể cả gọi thẳng request), hệ thống gợi ý "Ẩn" (BR-09).
- Ẩn danh mục thì sách của nó biến mất khỏi phía khách.

#### SP-06 Quản lý sách · Must · Sprint 1 · ✅
**Là** admin, **tôi muốn** thêm, sửa, ẩn/hiện sách và tải ảnh bìa **để** cập nhật cửa hàng.

**Tiêu chí chấp nhận**
- Tên, tác giả, danh mục bắt buộc; giá > 0; tồn kho ≥ 0; ISBN (nếu có) 10 hoặc 13 số và duy nhất.
- Ảnh bìa JPG/PNG/WEBP, tối đa 2 MB, lưu tên ngẫu nhiên; file sai định dạng hoặc quá dung lượng bị từ chối.
- Không có chức năng xóa sách (BR-08); sửa giá/tên không làm đổi đơn cũ (BR-06).

#### SP-07 Loại bìa sách · Must · Sprint 2 · ✅
**Là** admin, **tôi muốn** đặt giá và tồn kho riêng cho từng loại bìa (bìa mềm, bìa cứng); **là** khách, **tôi muốn** chọn loại bìa khi mua **để** trả đúng giá và nhận đúng loại.

**Tiêu chí chấp nhận**
- Chọn loại bìa khác thì đơn giá và tình trạng tồn kho cập nhật ngay.
- Sách có nhiều loại bìa thì bắt buộc chọn trước khi thêm vào giỏ.
- Giỏ hàng và đơn hàng lưu đúng loại bìa; tồn kho trừ đúng theo loại bìa.
- Không xóa được loại bìa đã có lịch sử kho.

#### SP-08 Đánh giá sách **(bổ sung)** · Sprint 3 · ✅
**Là** khách hàng đã mua sách, **tôi muốn** chấm sao và viết nhận xét **để** chia sẻ ý kiến; **là** khách, **tôi muốn** xem điểm trung bình **để** chọn sách dựa trên ý kiến người đọc khác.

**Tiêu chí chấp nhận**
- Ai cũng xem được điểm trung bình, phân bố sao và danh sách nhận xét (có phân trang).
- Chỉ khách có đơn **Hoàn thành** chứa cuốn sách đó mới đánh giá được; khách vãng lai bị chặn khi gửi.
- 1 đến 5 sao, nhận xét không bắt buộc, tối đa 500 ký tự; nhận xét chứa HTML được thoát mã (chống XSS).
- Đánh giá lại thì cập nhật bản cũ, không tạo bản trùng; khách xóa được đánh giá của chính mình.
- Không đánh giá được sách bị ẩn hoặc thuộc danh mục bị ẩn.

**Lưu ý:** Product Backlog đang xếp "Đánh giá, bình luận sách" vào **FUT-04 – ngoài phạm vi**, nhưng chức năng đã làm (bảng `book_ratings`). Cần cập nhật SRS/Backlog (xem mục 5).

#### SP-09 Danh sách yêu thích **(bổ sung)** · Sprint 3 · ✅
**Là** khách hàng, **tôi muốn** lưu sách vào danh sách yêu thích **để** xem lại và mua sau.

**Tiêu chí chấp nhận**
- Bấm ♡ để thêm/bỏ; danh sách xem tại `/wishlist`.
- Khách vãng lai bấm ♡ thì được đưa đi đăng nhập; đăng nhập xong quay lại đúng trang và sách được tự thêm vào danh sách.
- Sách bị ẩn không thêm được.

### 4.3 Epic E3 – Giỏ hàng và đặt hàng

#### GH-01 Giỏ hàng · Must · Sprint 2 · ✅
**Là** khách, **tôi muốn** thêm sách vào giỏ, sửa số lượng, xóa dòng và xem tổng tiền **để** chuẩn bị đặt hàng.

**Tiêu chí chấp nhận**
- Số lượng mỗi dòng từ 1 đến tồn kho hiện tại; vượt thì tự hạ về mức tối đa và báo (BR-04).
- Sách bị ẩn hoặc hết hàng trong giỏ được đánh dấu và chặn thanh toán (BR-08).
- Mini-cart trên thanh menu luôn khớp với giỏ; giỏ trống có link quay lại mua sắm.
- Chọn được những dòng muốn thanh toán.

#### GH-02 Gộp giỏ khi đăng nhập · Should · Sprint 2 · ✅
**Là** khách, **tôi muốn** giỏ hàng lúc chưa đăng nhập được giữ lại sau khi đăng nhập **để** không phải chọn lại sách.

**Tiêu chí chấp nhận**
- Sau đăng nhập không mất sản phẩm nào; sách trùng cộng dồn nhưng không vượt tồn kho (BR-16).
- Hai tài khoản khác nhau trên cùng trình duyệt không lẫn giỏ.
- Admin đăng nhập thì không gộp giỏ (admin không mua hàng).

#### DH-01 Thanh toán · Must · Sprint 2 · ✅
**Là** khách hàng, **tôi muốn** chọn địa chỉ, ghi chú và phương thức thanh toán (COD hoặc chuyển khoản QR) **để** đặt hàng nhanh.

**Tiêu chí chấp nhận**
- Có địa chỉ mặc định thì hoàn tất trong ≤ 3 thao tác từ giỏ hàng (NFR-USE-01).
- Chưa có địa chỉ thì thêm được ngay tại trang thanh toán.
- Phí vận chuyển cố định (mặc định 30.000 đ, `BOOKSTORE_SHIPPING_FEE`); ghi chú tối đa 500 ký tự.

#### DH-02 Tạo đơn hàng · Must · Sprint 2 · ✅
**Là** hệ thống, **tôi muốn** tạo đơn, lưu chi tiết và trừ tồn kho trong một transaction **để** tồn kho luôn đúng.

**Tiêu chí chấp nhận**
- Hai khách cùng đặt cuốn cuối cùng: đúng một đơn thành công, tồn kho không âm.
- Một cuốn không đủ hàng thì rollback toàn bộ, báo rõ cuốn nào thiếu.
- Bấm nhiều lần hoặc tải lại trang không tạo đơn trùng.
- Mã đơn dạng `BS` + `yyMMdd` + 4 số (BR-10); đơn chuyển khoản hiện QR, số tiền và nội dung chuyển khoản là mã đơn.

#### DH-03 Lịch sử đơn hàng · Must · Sprint 2 · ✅
**Là** khách hàng, **tôi muốn** xem danh sách và chi tiết các đơn của mình **để** theo dõi trạng thái.

**Tiêu chí chấp nhận**
- Chỉ xem được đơn của mình; đơn người khác trả 404.
- Chi tiết đơn giữ nguyên tên sách, loại bìa, giá, địa chỉ lúc đặt (BR-06).

#### DH-04 Hủy đơn · Must · Sprint 2 · ✅
**Là** khách hàng, **tôi muốn** hủy đơn khi còn "Chờ xác nhận" **để** đổi ý mà không phải liên hệ shop.

**Tiêu chí chấp nhận**
- Nút hủy chỉ hiện khi đơn "Chờ xác nhận"; có hộp xác nhận.
- Hủy xong tồn kho tăng đúng bằng số lượng của đơn, trong cùng transaction; hủy 2 lần không hoàn kho 2 lần.
- Đơn ở trạng thái khác hoặc đơn của người khác thì bị từ chối kể cả gọi thẳng request.

### 4.4 Epic E4 – Quản trị

#### QT-01 Quản lý đơn hàng · Must · Sprint 3 · ✅
**Là** admin, **tôi muốn** xem, lọc, tìm và cập nhật trạng thái đơn hàng **để** xử lý đơn đúng quy trình.

**Tiêu chí chấp nhận**
- `/admin/orders`: tab theo trạng thái kèm số lượng, tìm theo mã đơn/tên/SĐT, lọc theo ngày, phân trang 20 đơn.
- `/admin/orders/{mã}`: xem khách, địa chỉ, sách, thanh toán, ghi chú, lịch sử kho và lịch sử trạng thái đơn (`order_status_logs`).
- Chỉ hiện nút chuyển trạng thái hợp lệ (BR-11); chuyển sai bị từ chối kể cả gọi thẳng request.
- Hủy đơn (từ "Chờ xác nhận" hoặc "Đã xác nhận") thì hoàn kho; đơn đã thanh toán chuyển sang "Đã hoàn tiền".
- Đơn chuyển sang "Hoàn thành" thì trạng thái thanh toán là "Đã thanh toán" (cả COD và chuyển khoản, lưu `paid_at`).
- Với đơn chuyển khoản QR chưa thanh toán và chưa hủy, có nút "Xác nhận đã nhận chuyển khoản" (idempotent, ghi `order_status_logs` và `paid_at`).

**Thay đổi phạm vi (SRS v1.4, PR #90):** bổ sung lại nút "Xác nhận đã nhận chuyển khoản" và nhật ký đổi trạng thái đơn (`order_status_logs`).

#### QT-02 Quản lý tồn kho · Must · Sprint 3 · ✅
**Là** admin, **tôi muốn** xem tồn kho, lọc sách sắp hết/hết hàng và nhập thêm hàng **để** không bán thiếu hàng.

**Tiêu chí chấp nhận**
- Lọc "Sắp hết" (≤ ngưỡng, mặc định 5, Admin chỉnh tại trang Tồn kho `/admin/inventory`) và "Hết hàng" ở trang Sách và trang Tồn kho (BR-17).
- Ngưỡng sắp hết là số nguyên 1–1000, lưu trong bảng `settings`; đổi ngưỡng thì cảnh báo ở trang chi tiết sách, giỏ hàng, Tổng quan và Quản lý sách đổi theo ngay.
- Nhập kho (ở trang Sách hoặc nhập nhanh ở trang Tồn kho): số lượng > 0, cộng nguyên tử trong CSDL, ghi `stock_movements` loại `import`.
- Trang Tổng quan hiện các loại bìa sắp hết, có link "Xem tất cả" sang trang Tồn kho.
- Trang Tồn kho (M16) có lịch sử 20 biến động kho gần nhất: loại, số lượng +/-, người thao tác, mã đơn.

#### QT-03 Dashboard · Should · Sprint 3 · 🟡
**Là** admin, **tôi muốn** xem doanh thu, số đơn theo trạng thái và sách bán chạy **để** nắm tình hình kinh doanh.

**Tiêu chí chấp nhận**
- Doanh thu = tổng tiền hàng (không gồm phí ship) của đơn "Hoàn thành" (BR-12). ✅
- Số đơn theo từng trạng thái. ✅
- Doanh thu theo ngày (30 ngày gần nhất) và theo tháng (12 tháng gần nhất); chọn được khoảng ngày.
- 10 sách bán chạy nhất (không tính đơn đã hủy).

**Còn thiếu:** doanh thu theo ngày/tháng, chọn khoảng ngày, top 10 sách bán chạy.

#### QT-04 Quản lý khách hàng · Could · Sprint 3 · ❌
**Là** admin, **tôi muốn** xem danh sách khách hàng và lịch sử mua của từng người **để** theo dõi kinh doanh.

**Tiêu chí chấp nhận**
- Danh sách: họ tên, email, SĐT, ngày đăng ký, số đơn, tổng đã mua; tìm theo tên/email.
- Chỉ đọc; không hiển thị mật khẩu hay mã băm, kể cả trong dữ liệu trả về.
- Khách hàng thường không truy cập được.

Đã dời sang v2 theo Sprint Backlog.

### 4.5 Story bổ sung khác

#### UI-01 Chuyển ngôn ngữ Việt / Anh **(bổ sung)** · Sprint 3 · ✅
**Là** người dùng, **tôi muốn** chuyển giao diện giữa tiếng Việt và tiếng Anh **để** dùng được web bằng ngôn ngữ quen thuộc.

**Tiêu chí chấp nhận**
- Nút VI / EN trên header (cửa hàng) và thanh trên cùng (trang quản trị); lựa chọn được giữ trong phiên.
- Mọi chữ hiển thị đi qua `__()`; bản dịch tiếng Việt nằm trong `lang/vi.json`.