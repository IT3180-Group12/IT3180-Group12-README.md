# Bộ test case Sprint 2: Giỏ hàng & Đặt hàng (CRUD 2)

- **WBS:** 2.3.3 · **Requirement:** TEST-02 ·
- **Phạm vi:** GH-01, GH-02, DH-01, DH-02, DH-03, DH-04 và các quy tắc BR-04 → BR-10, BR-16, NFR-REL-01, NFR-SEC.
- **Tiêu chí TEST-02:** đủ các ca COD, QR, hủy đơn, hết hàng, đồng thời; đạt DoD Sprint 2.

## 0. Thông tin chung

### Môi trường

| Mục | Giá trị |
|---|---|
| Code | nhánh `main` (cập nhật commit khi chạy) |
| CSDL test tự động | `bookstore_test` (máy), `testing_db` (CI), MySQL 8 |
| CSDL test thủ công | `bookstore`, sau `php artisan migrate --seed` |
| Tài khoản mẫu | Khách: `vana@gmail.com` / `Password@123`, `thib@gmail.com` / `Password@123` · Admin: `admin@bookstore.vn` / `Admin@123` |
| Phí vận chuyển | `BOOKSTORE_SHIPPING_FEE=30000` |

### Cách chạy

```bash
composer test                                  # toàn bộ test tự động (Pint → PHPStan → Pest)
php artisan test tests/Feature/Cart            # chỉ giỏ hàng
php artisan test tests/Feature/Orders          # chỉ đặt hàng / hủy đơn
```

### Quy ước

- **Loại:** `TĐ` = có test tự động (Pest), `TC` = kiểm thủ công trên trình duyệt, `TĐ+TC` = cả hai.
- **Kết quả:** `Đạt` · `Không đạt` (ghi lỗi + link Issue) · `Chờ <task>` (chức năng chưa merge).
- Cột **Test tự động** ghi `File › tên test` trong `tests/Feature/`.

---

## 1. GH-01: Giỏ hàng

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-GH-01 | GH-01 | Khách vãng lai mở `/gio-hang` khi giỏ trống | Hiện thông báo giỏ trống + liên kết quay lại mua sắm | TĐ+TC | `Cart/CartPageTest › khách vãng lai và khách đăng nhập truy cập trang giỏ hàng trống thành công` | Đạt (TĐ) |
| TC-GH-02 | GH-01 | Trang chi tiết sách 2 loại bìa → chọn Bìa cứng → Thêm vào giỏ | Giỏ có đúng dòng Bìa cứng, đúng giá loại bìa | TĐ+TC | `Cart/CartCrudTest › khách vãng lai thêm nhiều biến thể của cùng sách…` | Đạt (TĐ) |
| TC-GH-03 | GH-01 | Sách nhiều loại bìa, chưa chọn loại bìa, bấm Thêm vào giỏ | Bị chặn, yêu cầu chọn loại bìa | TĐ | `Books/BookVariantSelectionTest › sách nhiều loại bìa hiển thị khoảng giá, không chọn sẵn và chặn thêm giỏ khi chưa chọn` | Đạt (TĐ) |
| TC-GH-04 | GH-01, BR-04 | Thêm cùng loại bìa nhiều lần vượt tồn kho | Cộng dồn, tự hạ về tối đa = tồn kho, báo cho khách | TĐ | `Cart/CartCrudTest › …cộng dồn và giới hạn theo tồn kho BR-04` | Đạt (TĐ) |
| TC-GH-05 | GH-01, BR-04 | Trang giỏ: bấm +/−, nhập trực tiếp số lượng > tồn kho | Tăng/giảm đúng; số > tồn kho tự hạ về tồn kho; tạm tính cập nhật | TĐ+TC | `Cart/CartPageTest › tăng, giảm, nhập trực tiếp số lượng và tự hạ khi vượt tồn kho BR-04` | Đạt (TĐ) |
| TC-GH-06 | GH-01, BR-04 | Nhập số lượng `0`, để trống, hoặc bấm − khi đang là 1 | Bị từ chối, số lượng giữ nguyên ≥ 1, dòng không bị mất | TĐ+TC | `Cart/CartPageTest › tăng, giảm, nhập trực tiếp…` | Đạt (TĐ) |
| TC-GH-07 | GH-01 | Xóa từng dòng; bấm "Xóa tất cả" → xác nhận | Dòng bị xóa; giỏ trống sau xác nhận; mini-cart về 0 | TĐ+TC | `Cart/CartPageTest › xóa từng dòng và xác nhận làm trống toàn bộ giỏ hàng…` | Đạt (TĐ) |
| TC-GH-08 | GH-01 | Admin đổi giá sách đang nằm trong giỏ → khách tải lại giỏ | Giỏ hiện giá mới | TĐ | `Cart/CartCrudTest › getCart đọc giá mới nhất và cảnh báo…` | Đạt (TĐ) |
| TC-GH-09 | GH-01, BR-08, BR-09 | Sách trong giỏ bị ẩn / danh mục bị ẩn / hết hàng / vượt tồn | Dòng bị đánh dấu cảnh báo; nút Thanh toán bị chặn | TĐ+TC | `Cart/CartPageTest › cảnh báo và chặn thanh toán khi sách ẩn, danh mục ẩn…` | Đạt (TĐ) |
| TC-GH-10 | GH-01 | Mini-cart trên mọi trang storefront; thêm/xóa ở trang chi tiết hoặc trang giỏ | Số trên mini-cart luôn khớp tổng số cuốn trong giỏ | TĐ+TC | `Cart/MiniCartTest › MiniCart hiển thị…`, `› MiniCart cập nhật khi nhận sự kiện cart-updated…` | Đạt (TĐ) |
| TC-GH-11 | GH-01 | Giỏ có > 5 dòng, mở mini-cart | Hiện 5 dòng rút gọn + "còn N sản phẩm" | TĐ | `Cart/MiniCartTest › MiniCart giới hạn hiển thị 5 sản phẩm rút gọn…` | Đạt (TĐ) |
| TC-GH-12 | GH-01 | Đăng nhập: thêm, sửa, xóa giỏ; đăng nhập tài khoản thứ hai | Giỏ lưu DB; hai tài khoản không thấy giỏ của nhau | TĐ | `Cart/CartCrudTest › khách đăng nhập thực hiện đầy đủ CRUD giỏ hàng lưu DB và cách ly giữa hai tài khoản` | Đạt (TĐ) |

## 2. GH-02: Đồng bộ giỏ hàng

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-GH-13 | GH-02, BR-16 | Khách vãng lai thêm 2 sách → đăng nhập | Giỏ session gộp vào giỏ tài khoản, không mất sản phẩm | TĐ+TC | `Cart/CartSyncTest › gộp giỏ hàng session vào DB khi đăng nhập…` | Đạt (TĐ) |
| TC-GH-14 | GH-02, BR-16 | Cùng loại bìa có ở cả giỏ session và giỏ DB, tổng vượt tồn kho | Cộng dồn nhưng không vượt tồn kho | TĐ | `Cart/CartSyncTest › đăng nhập cộng dồn biến thể trùng giữa session và DB nhưng không vượt tồn kho BR-16` | Đạt (TĐ) |
| TC-GH-15 | GH-02 | Khách vãng lai bấm "Thanh toán" → đăng nhập / đăng ký | Sau đăng nhập quay lại đúng trang trước (`url.intended`); đăng ký chỉ gộp 1 lần | TĐ+TC | `Cart/CartSyncTest › đồng bộ giỏ hàng giữ nguyên url.intended…`, `› đăng ký tài khoản mới gộp giỏ hàng session đúng một lần` | Đạt (TĐ) · TC: Chờ 2.2.3 |
| TC-GH-16 | GH-02 | A đăng nhập → đăng xuất → B đăng nhập trên cùng trình duyệt | Giỏ của A và B không lẫn | TĐ | `Cart/CartSyncTest › giỏ hàng hai tài khoản khác nhau trên cùng trình duyệt không bị lẫn sau khi đăng xuất` | Đạt (TĐ) |

## 3. DH-01: Trang thanh toán

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-DH-01 | DH-01 | Khách có địa chỉ mặc định: Giỏ → Thanh toán → Đặt hàng | Hoàn tất trong ≤ 3 thao tác; địa chỉ mặc định chọn sẵn; COD là mặc định | TC | — | Chờ 2.2.3 |
| TC-DH-02 | DH-01, BR-07 | Xem tóm tắt đơn ở trang thanh toán | Tạm tính + phí ship 30.000 đ + tổng thanh toán đúng, định dạng `120.000 đ` | TC | — | Chờ 2.2.3 |
| TC-DH-03 | DH-01 | Khách chưa có địa chỉ nào | Cho thêm địa chỉ ngay tại trang, lưu vào sổ địa chỉ | TC | — | Chờ 2.2.3 |
| TC-DH-04 | DH-01 | Ghi chú 501 ký tự; phương thức không hợp lệ | Không đặt được, báo lỗi rõ ràng cạnh ô | TĐ+TC | `Orders/PlaceOrderTest › phương thức sai hoặc ghi chú quá 500 ký tự thì bị chặn ở FormRequest` | Đạt (TĐ) · TC: Chờ 2.2.3 |
| TC-DH-05 | DH-01 | Giỏ trống hoặc có sách ẩn/hết hàng → vào trang thanh toán | Không cho đặt, đưa về giỏ để chỉnh | TĐ+TC | `Orders/PlaceOrderTest › giỏ trống, địa chỉ của người khác hoặc phương thức sai đều bị từ chối` | Đạt (TĐ) · TC: Chờ 2.2.3 |
| TC-DH-06 | DH-01 | Khách chưa đăng nhập gửi request đặt hàng | Chuyển về trang đăng nhập | TĐ | `Orders/PlaceOrderTest › khách chưa đăng nhập bấm đặt hàng thì bị chuyển về trang đăng nhập` | Đạt (TĐ) |

## 4. DH-02: Tạo đơn hàng, COD và QR

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-DH-07 | DH-02, BR-07 | **COD**: giỏ 2×100.000 đ + 1×50.000 đ → Đặt hàng | Đơn `Chờ xác nhận`, tạm tính 250.000 đ, ship 30.000 đ, tổng 280.000 đ; tồn kho trừ đúng; giỏ trống | TĐ+TC | `Orders/PlaceOrderTest › đặt hàng thành công: tạo đơn, snapshot, trừ kho…` | Đạt (TĐ) · TC: Chờ 2.2.3 |
| TC-DH-08 | DH-02, BR-10 | Đặt 2 đơn cùng ngày; đặt 1 đơn sau 0h (giờ VN) | Mã `BS<yyMMdd>0001`, `…0002`; sang ngày mới quay về `0001` | TĐ | `Orders/PlaceOrderTest › mã đơn tăng dần trong ngày theo giờ Việt Nam (BR-10)` | Đạt (TĐ) |
| TC-DH-09 | DH-02 | Đặt thành công | Chuyển tới `/don-hang/<mã>/thanh-cong`, hiện mã đơn | TĐ+TC | `Orders/PlaceOrderTest › đặt hàng qua HTTP thành công thì chuyển sang trang thành công của đúng đơn` | Đạt (TĐ) |
| TC-DH-10 | DH-02 | **QR**: chọn Chuyển khoản QR → Đặt hàng | Trang thành công hiện mã QR của shop, số tiền = tổng thanh toán, nội dung chuyển khoản = mã đơn | TĐ+TC | `Orders/PaymentMethodTest › đặt hàng chuyển khoản QR hiển thị ảnh QR tĩnh, số tiền và nội dung chuyển khoản là mã đơn (TC-DH-10)` | Đạt (TĐ) · TC: chờ kiểm thủ công trên trình duyệt |
| TC-DH-11 | DH-02 | Đơn QR: mở lại từ chi tiết đơn | Thông tin QR xem lại được | TĐ+TC | `Orders/PaymentMethodTest › component payment-instructions dùng lại được ở chi tiết đơn theo trạng thái đơn QR (TC-DH-11)` | Đạt component (TĐ) · Chờ 2.3.1 |
| TC-DH-12 | DH-02, BR-04 | **Hết hàng**: giỏ có sách A đủ hàng + sách B (kho 1, giỏ 3) | Rollback toàn bộ: không tạo đơn, A và B không bị trừ, giỏ còn nguyên; báo rõ "B … chỉ còn 1 cuốn" | TĐ+TC | `Orders/PlaceOrderTest › thiếu hàng thì rollback toàn bộ…`, `› thiếu hàng qua HTTP thì quay lại trang trước kèm lỗi…` | Đạt (TĐ) · TC: Chờ 2.2.3 |
| TC-DH-13 | DH-02, BR-08, BR-09 | Admin ẩn sách / ẩn danh mục sau khi khách đã thêm vào giỏ → khách đặt hàng | Không đặt được, tồn kho không đổi | TĐ | `Orders/PlaceOrderTest › sách bị ẩn hoặc danh mục bị ẩn thì không đặt được` | Đạt (TĐ) |
| TC-DH-14 | DH-02 | **Chống đặt trùng**: bấm Đặt hàng 2 lần / F5 sau khi gửi form | Chỉ 1 đơn, chỉ trừ kho 1 lần; lần 2 về đúng trang thành công của đơn cũ | TĐ+TC | `Orders/PlaceOrderTest › gửi lại cùng checkout token…`, `› bấm đặt hàng hai lần với cùng token chỉ tạo một đơn` | Đạt (TĐ) · TC: Chờ 2.2.3 |
| TC-DH-15 | DH-02, BR-06 | Đặt xong → Admin đổi tên/giá sách, khách sửa địa chỉ gốc | Đơn giữ nguyên tên sách, đơn giá, địa chỉ lúc đặt | TĐ | `Orders/PlaceOrderTest › chi tiết đơn giữ nguyên snapshot…(BR-06)` | Đạt (TĐ) |
| TC-DH-16 | DH-02, NFR-SEC | Gửi `address_id` là địa chỉ của khách khác | Bị từ chối, không lộ thông tin địa chỉ | TĐ | `Orders/PlaceOrderTest › giỏ trống, địa chỉ của người khác…` | Đạt (TĐ) |
| TC-DH-17 | DH-02, NFR-SEC | Khách B mở trang thành công của đơn khách A | 404 | TĐ | `Orders/PlaceOrderTest › khách khác mở trang thành công của đơn không phải của mình thì nhận 404` | Đạt (TĐ) |

## 5. DH-03: Lịch sử đơn hàng

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-DH-18 | DH-03 | Khách có > 10 đơn mở Lịch sử đơn | Mới nhất trước, 10 đơn/trang; có mã đơn, ngày đặt, tổng tiền, trạng thái | TC | — | Chờ 2.3.1 |
| TC-DH-19 | DH-03, BR-06 | Mở chi tiết đơn | Đủ sách (snapshot), địa chỉ, phương thức, ghi chú, phí ship, tổng, trạng thái | TC | — | Chờ 2.3.1 |
| TC-DH-20 | DH-03, NFR-SEC | Khách B nhập URL chi tiết đơn của khách A | 404 | TC | — | Chờ 2.3.1 |
| TC-DH-21 | DH-03 | Admin đổi trạng thái đơn → khách tải lại | Trạng thái phản ánh đúng thao tác Admin | TC | — | Chờ 2.3.1 + QT-01 |

## 6. DH-04: Hủy đơn

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-DH-22 | DH-04, BR-05 | Đơn `Chờ xác nhận` (2×A, 1×B) → Hủy đơn → xác nhận | Đơn `Đã hủy`; tồn kho A +2, B +1; lịch sử kho ghi `cancel_return` | TĐ+TC | `Orders/CancelOrderTest › khách hủy đơn Chờ xác nhận…` | Đạt (TĐ) · TC: Chờ 2.3.1 |
| TC-DH-23 | DH-04 | Hủy cùng một đơn 2 lần | Lần 2 bị từ chối; không hoàn kho 2 lần | TĐ | `Orders/CancelOrderTest › hủy hai lần không hoàn kho hai lần` | Đạt (TĐ) |
| TC-DH-24 | DH-04, BR-11 | Đơn `Đã xác nhận` / `Đang giao` / `Hoàn thành` | Không có nút hủy; gửi request trực tiếp bị từ chối; tồn kho giữ nguyên | TĐ+TC | `Orders/CancelOrderTest › đơn Admin đã xác nhận thì khách không hủy được…` (3 trạng thái) | Đạt (TĐ) · TC: Chờ 2.3.1 |
| TC-DH-25 | DH-04 | Khách mở chi tiết đơn (còn `Chờ xác nhận`) → Admin xác nhận → khách bấm Hủy | Bị từ chối kèm hướng dẫn liên hệ shop | TĐ | `Orders/CancelOrderTest › Admin vừa xác nhận trong lúc khách mở trang…` | Đạt (TĐ) |
| TC-DH-26 | DH-04, NFR-SEC | Khách B gửi request hủy đơn của khách A | 404; đơn và tồn kho không đổi | TĐ | `Orders/CancelOrderTest › HTTP: khách khác hủy đơn không phải của mình thì nhận 404…` | Đạt (TĐ) |
| TC-DH-27 | DH-04 | Chưa đăng nhập gửi request hủy | Chuyển về trang đăng nhập | TĐ | `Orders/CancelOrderTest › HTTP: đơn đã xác nhận thì quay lại kèm lỗi, chưa đăng nhập…` | Đạt (TĐ) |
| TC-DH-28 | DH-04, BR-05 | Sau khi hủy, kiểm tra sổ kho của đơn | Tổng biến động kho của đơn = 0; `books.stock` về đúng ban đầu | TĐ | `Orders/CancelOrderTest › đơn đã hủy có tổng biến động kho bằng 0…` | Đạt (TĐ) |

## 7. Đồng thời và toàn vẹn dữ liệu (NFR-REL-01)

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-REL-01 | DH-02, NFR-REL-01 | **Đồng thời**: 2 khách cùng đặt cuốn cuối cùng (tồn kho = 1) | Đúng 1 đơn thành công; đơn kia bị báo thiếu hàng; tồn kho = 0, không âm | TĐ+TC | `Orders/PlaceOrderTest › hai khách cùng đặt cuốn cuối cùng…` | Đạt (TĐ) · TC: xem 7.1 |
| TC-REL-02 | DH-02 | Lỗi giữa chừng khi tạo đơn | CSDL không đổi: không có đơn dở, không trừ kho | TĐ | `Orders/PlaceOrderTest › thiếu hàng thì rollback toàn bộ…` | Đạt (TĐ) |
| TC-REL-03 | DH-02 | Đặt hàng | Tồn kho sau = tồn kho trước − tổng số lượng đặt; có dòng `sale` tương ứng | TĐ | `Orders/PlaceOrderTest › đặt hàng thành công…` | Đạt (TĐ) |
| TC-REL-04 | BR-04 | Tồn kho thay đổi trong lúc khách đang mở trang chi tiết sách | Polling cập nhật; bấm Thêm vào giỏ kiểm tra lại DB | TĐ | `Books/BookVariantSelectionTest › kiểm tra lại cơ sở dữ liệu ngay khi bấm thêm vào giỏ…` | Đạt (TĐ) |

### 7.1 Cách kiểm thủ công TC-REL-01 (2 trình duyệt)

1. Admin đặt tồn kho một loại bìa = 1.
2. Trình duyệt thường đăng nhập `vana@gmail.com`, cửa sổ ẩn danh đăng nhập `thib@gmail.com`; cả hai thêm loại bìa đó vào giỏ và mở trang thanh toán.
3. Bấm "Đặt hàng" ở hai cửa sổ gần như cùng lúc.
4. Kiểm tra: đúng 1 đơn được tạo; cửa sổ còn lại báo thiếu hàng; tồn kho = 0.

## 8. Bảo mật

| Mã | Yêu cầu | Dữ liệu / bước | Kết quả mong đợi | Loại | Test tự động | Kết quả |
|---|---|---|---|---|---|---|
| TC-SEC-01 | NFR-SEC-04 | Gửi form Đặt hàng / Hủy đơn thiếu CSRF token (sửa HTML bằng DevTools) | 419, không tạo/hủy đơn | TC | — | Chờ chạy |
| TC-SEC-02 | NFR-SEC | Tên sách chứa `<script>alert(1)</script>` | Hiển thị dạng chữ, không chạy script ở giỏ, trang thành công, chi tiết đơn | TĐ+TC | `Cart/CartPageTest › trang giỏ hàng thoát mã HTML tránh XSS…` | Đạt (TĐ) |
| TC-SEC-03 | DH-02 | Sửa giá trong HTML/request trước khi đặt hàng | Đơn dùng giá trong CSDL, không dùng giá gửi lên | TĐ | `Orders/PlaceOrderTest › đặt hàng thành công…` (tổng tính từ giá DB) | Đạt (TĐ) |

---

## 9. Tổng hợp kết quả

| Nhóm | Số ca | Đạt | Không đạt | Chờ |
|---|---|---|---|---|
| GH-01 Giỏ hàng | 12 | 12 | 0 | 0 |
| GH-02 Đồng bộ | 4 | 4 | 0 | 0 (TC-GH-15 phần thủ công chờ 2.2.3) |
| DH-01 Thanh toán | 6 | 3 | 0 | 3 |
| DH-02 Tạo đơn, COD, QR | 11 | 10 | 0 | 1 |
| DH-03 Lịch sử đơn | 4 | 0 | 0 | 4 |
| DH-04 Hủy đơn | 7 | 7 | 0 | 0 |
| Đồng thời & toàn vẹn | 4 | 4 | 0 | 0 |
| Bảo mật | 3 | 2 | 0 | 1 |
| **Tổng** | **51** | **42** | **0** | **9** |

- Lần chạy tự động: `composer test` trên `feature/2.2.2-payment-cod-qr` @ `c9fcb8c`: **187 passed (1080 assertions)** (Pint 116 files PASS, PHPStan 86/86 0 lỗi, Pest 187 passed).
- Cập nhật bảng này sau khi 2.2.3, 2.3.1 merge và chạy phần thủ công.

## 10. Truy vết yêu cầu → test case

| Yêu cầu | Test case |
|---|---|
| GH-01 | TC-GH-01 → TC-GH-12 |
| GH-02 | TC-GH-13 → TC-GH-16 |
| DH-01 | TC-DH-01 → TC-DH-06 |
| DH-02 | TC-DH-07 → TC-DH-17, TC-REL-01 → TC-REL-03 |
| DH-03 | TC-DH-18 → TC-DH-21 |
| DH-04 | TC-DH-22 → TC-DH-28 |
| BR-04 | TC-GH-04 → TC-GH-06, TC-DH-12, TC-REL-04 |
| BR-05 | TC-DH-22, TC-DH-28 |
| BR-06 | TC-DH-15, TC-DH-19 |
| BR-07 | TC-DH-02, TC-DH-07 |
| BR-08, BR-09 | TC-GH-09, TC-DH-13 |
| BR-10 | TC-DH-08 |
| BR-16 | TC-GH-13, TC-GH-14 |
| NFR-REL-01 | TC-REL-01 → TC-REL-03, TC-DH-22 |
| NFR-SEC | TC-DH-16, TC-DH-17, TC-DH-20, TC-DH-26, TC-SEC-01 → TC-SEC-03 |
| **TEST-02**: COD / QR / hủy đơn / hết hàng / đồng thời | TC-DH-07 / TC-DH-10 / TC-DH-22 / TC-DH-12 / TC-REL-01 |

## 11. Vấn đề đã biết (ngoài phạm vi Sprint 2)

| # | Mô tả | Ảnh hưởng | Đề xuất |
|---|---|---|---|
| 1 | Admin sửa tồn kho (`BookController` dòng ~224, `BookCoverService::upsertCover/syncCovers`) ghi đè `stock` mà không ghi `stock_movements` | Tồn kho đúng nhưng sổ kho lệch | Chuyển sang `adjustStock(…, 'adjust')` |
| 2 | Admin hủy/xác nhận đơn (QT-01) chưa có | Khi làm phải đi qua `OrderService` và khóa dòng đơn | Thêm `cancelByAdmin()` |
