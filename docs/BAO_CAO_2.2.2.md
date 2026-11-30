# Báo cáo triển khai mục 2.2.2: Thanh toán COD và Hiển thị mã QR chuyển khoản tĩnh

## 1. Tổng quan và danh sách task đã làm

Mục tiêu của hạng mục 2.2.2 (yêu cầu `DH-01 (Pay)`, `DH-02`, `BR-01`, `BR-10`, `NFR-SEC-03`, `NFR-SEC-05`, `NFR-SEC-06` và Phụ lục `A2` trong SRS) là chuẩn hóa dữ liệu phương thức thanh toán **COD** (mặc định) và **Chuyển khoản ngân hàng qua mã QR tĩnh**, xây dựng các Blade component tái sử dụng cho Trang Thanh toán (`M09`), Trang Đặt hàng thành công (`M10`) và Chi tiết đơn hàng (`M11`), đồng thời tích hợp hiển thị hướng dẫn thanh toán/mã QR tĩnh trực tiếp vào trang `/don-hang/{code}/thanh-cong`.

Công việc được thực hiện trên nhánh `feature/2.2.2-payment-cod-qr` tách từ `main` (`7b3187a` — đã có sẵn 2.2.1, 2.3.2 và 2.3.3):

| Thứ tự | Nội dung task | Trạng thái | Mã commit |
|---|---|---|---|
| Task 1 | Đồng bộ `main`, cấu hình tài khoản ngân hàng (`bookstore.bank_qr`) & tạo ảnh QR tĩnh | Hoàn thành | `fd2c6e0` |
| Task 2 | Bổ sung hằng số/helper trên `Order` và xây dựng `App\Services\PaymentService` | Hoàn thành | `9b72ed4` |
| Task 3 | Xây dựng 2 Blade component tái sử dụng (`payment-methods` & `payment-instructions`) | Hoàn thành | `a88d321`, `019e830` |
| Task 4 | Tích hợp hướng dẫn COD và mã QR tĩnh vào `CheckoutController::success` & `orders/success` | Hoàn thành | `be146e0` |
| Task 5 | Viết bộ kiểm thử Unit (`PaymentServiceTest`) & Feature (`PaymentMethodTest`) bằng Pest | Hoàn thành | `c9fcb8c` |
| Task 6 | Build frontend, chạy kiểm chuẩn toàn dự án, cập nhật test case Sprint 2 & lập báo cáo | Hoàn thành | Commit chứa báo cáo này |

## 2. Chi tiết từng task

### Task 1: Cấu hình tài khoản ngân hàng và ảnh mã QR tĩnh
- **Đã làm:** Đồng bộ `main` lên commit `7b3187a`, tách nhánh `feature/2.2.2-payment-cod-qr`, chạy `php artisan migrate --force`; bổ sung nhóm cấu hình `bank_qr` (`bank_name`, `account_number`, `account_name`, `branch`, `qr_image_path`) vào `config/bookstore.php` cùng các biến môi trường tương ứng vào `.env.example`; tạo tệp ảnh PNG chuẩn QR (`370x370`, 2.264 bytes, `image/png`) tại `public/images/qr-bank.png` đúng quy ước Phụ lục `A2` trong SRS.
- **Lý do chọn giải pháp:** Gom cấu hình tài khoản nhận chuyển khoản vào `config/bookstore.php` cùng với `shipping_fee` từ 2.2.1 giúp giữ cấu trúc config thống nhất, không hardcode trong view và không ép kiểu `env()` sai chuẩn PHPStan level 7.
- **Tệp thay đổi:** `config/bookstore.php`, `.env.example`, `public/images/qr-bank.png`.
- **Mã commit:** `fd2c6e0`.

### Task 2: Chuẩn hóa `Order` và xây dựng `App\Services\PaymentService`
- **Đã làm:** Bổ sung các hằng số trạng thái đơn (`STATUS_CONFIRMED`, `STATUS_SHIPPING`, `STATUS_COMPLETED`) và trạng thái thanh toán (`PAYMENT_STATUS_UNPAID`, `PAYMENT_STATUS_PAID`, `PAYMENT_STATUS_REFUNDED`) cùng các helper (`isCod()`, `isBankQr()`, `isPaid()`, `shouldShowBankQr()`, `paymentMethodLabel()`, `paymentStatusLabel()`, `statusLabel()`) trên `app/Models/Order.php`; cập nhật `OrderService.php` sử dụng `Order::PAYMENT_STATUS_UNPAID`; tạo `app/Services/PaymentService.php` với đầy đủ kiểu `@phpstan-type` (`PaymentMethodOption`, `BankTransferDetails`, `OrderPaymentSummary`) và các hàm `defaultMethod()`, `allowedMethodCodes()`, `availableMethods()`, `initialPaymentStatus()`, `formatVnd()`, `getBankTransferDetails()`, `getOrderPaymentSummary()`.
- **Lý do chọn giải pháp:** Tách riêng `PaymentService` giúp chuẩn hóa toàn bộ thông tin phương thức thanh toán và payload chuyển khoản QR tại một nguồn duy nhất, để cả trang Checkout (`2.2.3`), trang Đặt hàng thành công (`2.2.2`) và Chi tiết đơn hàng (`2.3.1`) dùng chung mà không trùng lặp logic.
- **Tệp thay đổi:** `app/Models/Order.php`, `app/Services/OrderService.php`, `app/Services/PaymentService.php`.
- **Mã commit:** `9b72ed4`.

### Task 3: Xây dựng Blade component chọn phương thức thanh toán và hướng dẫn COD/QR tĩnh
- **Đã làm:**
  - Tạo `resources/views/components/checkout/payment-methods.blade.php`: danh sách radio card cho COD (chọn sẵn mặc định) và Chuyển khoản QR tĩnh (có hộp lưu ý mở bằng Alpine.js khi chọn `bank_qr`), hỗ trợ cả form truyền thống và Livewire (`wireModel`), tuyệt đối không có ô nhập thẻ/STK khách hàng (`NFR-SEC-06`). Bổ sung kiểm tra `isset($errors) && $errors->has($errorKey)` (`019e830`) để an toàn khi render ngoài HTTP session middleware.
  - Tạo `resources/views/components/orders/payment-instructions.blade.php`: tự động hiển thị 3 nhánh theo trạng thái đơn:
    1. Đơn `bank_qr` đang `pending` + `unpaid` (`shouldShowBankQr()`): hiển thị ảnh `/images/qr-bank.png` đặt trên khung nền trắng `bg-white` (bảo đảm tương phản trong cả dark mode), thông tin ngân hàng, STK, chủ tài khoản, số tiền (`BR-01`), nội dung chuyển khoản là mã đơn hàng (`$order->code`), các nút **Sao chép** bằng Alpine.js (`data-copy-field="account_number|amount|transfer_content"` kèm fallback `textarea`) và 4 bước hướng dẫn.
    2. Đơn `cod`: hiển thị hướng dẫn thanh toán khi nhận hàng, số tiền cần chuẩn bị và trạng thái đơn (không hiện ảnh QR).
    3. Đơn `bank_qr` đã xác nhận/thanh toán/hoàn tiền/hủy: ẩn mã QR và hiển thị thông điệp trạng thái tương ứng.
- **Lý do chọn giải pháp:** Tách thành 2 Blade component độc lập giúp ghép sạch vào giao diện Checkout của `2.2.3` và Chi tiết đơn hàng của `2.3.1` mà không gây xung đột mã nguồn, đồng thời bảo đảm mọi biến hiển thị qua `{{ }}` chống XSS (`NFR-SEC-03`).
- **Tệp thay đổi:** `resources/views/components/checkout/payment-methods.blade.php`, `resources/views/components/orders/payment-instructions.blade.php`.
- **Mã commit:** `a88d321`, `019e830`.

### Task 4: Tích hợp vào `CheckoutController::success` và `orders/success.blade.php`
- **Đã làm:** Cập nhật `CheckoutController::success()` tiêm `PaymentService` để truyền `$payment` (`OrderPaymentSummary`) sang view; nâng cấp `resources/views/orders/success.blade.php` theo `layouts.shop` với khối thông báo thành công, mã đơn `{{ $order->code }}`, trạng thái đơn, nhúng nổi bật `<x-orders.payment-instructions :order="$order" :payment="$payment" />`, bảng chi tiết sản phẩm/giá snapshot và thông tin người nhận snapshot (`BR-06`), giữ nguyên chốt chặn quyền sở hữu `404` (`NFR-SEC-05`).
- **Lý do chọn giải pháp:** Kế thừa trọn vẹn layout storefront hiện tại và giữ nguyên contract route `orders.store` / `orders.success` do `2.2.1` thiết lập.
- **Tệp thay đổi:** `app/Http/Controllers/CheckoutController.php`, `resources/views/orders/success.blade.php`.
- **Mã commit:** `be146e0`.

### Task 5: Kiểm thử Unit và Feature bằng Pest
- **Đã làm:** Viết `tests/Unit/Services/PaymentServiceTest.php` (4 test) và `tests/Feature/Orders/PaymentMethodTest.php` (10 test) bao phủ: xác thực tệp PNG `/images/qr-bank.png`, luồng đặt đơn COD và QR tĩnh (`TC-DH-10`), chống giả mạo `payment_status`/`shipping_fee`/`total` từ client, từ chối `payment_method` sai hoặc rỗng mà không trừ tồn kho, khả năng tái sử dụng `<x-orders.payment-instructions />` qua 3 trạng thái đơn QR (`TC-DH-11`), render `<x-checkout.payment-methods />` không thu thập thẻ/STK (`NFR-SEC-06`), thoát HTML chống XSS (`NFR-SEC-03`) và chặn người dùng khác xem đơn/QR (`NFR-SEC-05`).
- **Lý do chọn giải pháp:** Kết hợp unit test ở tầng Service với feature test HTTP + `$this->blade(...)` bảo đảm cả logic nghiệp vụ lẫn hai component bàn giao đều được kiểm chứng tự động.
- **Tệp thay đổi:** `tests/Unit/Services/PaymentServiceTest.php`, `tests/Feature/Orders/PaymentMethodTest.php`.
- **Mã commit:** `c9fcb8c`.

### Task 6: Build frontend, kiểm chuẩn toàn dự án và lập tài liệu bàn giao
- **Đã làm:** Chạy `npm run build` và `composer test` trên WSL2 Ubuntu-24.04 (`bookstore_test`); cập nhật trạng thái `TC-DH-10`, `TC-DH-11` và bảng tổng hợp trong `docs/testing/TEST_CASES_SPRINT2.md`; lập báo cáo bàn giao `docs/BAO_CAO_2.2.2.md`.
- **Tệp thay đổi:** `docs/testing/TEST_CASES_SPRINT2.md`, `docs/BAO_CAO_2.2.2.md`.
- **Mã commit:** Commit chứa báo cáo này.

## 3. Kết quả build, lint và test

Tất cả kiểm tra đều chạy trên môi trường WSL2 (PHP 8.3.6, Node v20.20.2) với CSDL test `bookstore_test`:

| Hạng mục kiểm tra | Phạm vi / Lệnh | Kết quả |
|---|---|---|
| Biên dịch tài nguyên frontend | `npm run build` (`vp build`) | Đạt (built trong 579ms, 0 lỗi) |
| Chuẩn mã nguồn (Laravel Pint) | `pint --parallel --test` | Đạt (116 files PASS) |
| Phân tích tĩnh (PHPStan / Larastan level 7) | `phpstan analyse --memory-limit=512M` | Đạt (86/86 files, 0 lỗi) |
| Kiểm thử phân hệ Thanh toán (2.2.2) | `php artisan test tests/Unit/Services/PaymentServiceTest.php tests/Feature/Orders/PaymentMethodTest.php` | Đạt: 14 passed (111 assertions) |
| Toàn bộ bộ kiểm thử dự án | `composer test` | Đạt: 187 passed (1080 assertions), 0 lỗi |

## 4. Lưu ý và hợp đồng bàn giao cho 2.2.3, 2.3.1 và QT-01

### Lưu ý kiểm thử giao diện thủ công
- Đã hoàn thiện cấu trúc responsive và dark mode cho cả 2 component và trang `orders/success`; khi chạy kiểm thử thủ công ở bước tổng nghiệm thu (`TC-DH-10`), nên kiểm tra trực quan trên trình duyệt tại 3 mốc `360px`, `768px`, `1280px` (chuyển đổi giữa light/dark mode, bấm các nút **Sao chép** STK/số tiền/mã đơn và kiểm tra ảnh `/images/qr-bank.png` hiển thị rõ nét trên nền trắng).

### Hợp đồng tích hợp cho các phân hệ liên quan
1. **Dành cho `2.2.3` (Trang Thanh toán `M09` & tinh chỉnh `M10`):**
   - Trong form/Livewire Trang Thanh toán (`M09`), nhúng trực tiếp component chọn phương thức thanh toán:
     - Form HTTP POST truyền thống tới `route('orders.store')`: `<x-checkout.payment-methods />` (trường gửi lên là `payment_method`, mặc định chọn sẵn `cod`, hiển thị lỗi từ `payment_method`).
     - Nếu dùng Livewire property (VD `$paymentMethod`): `<x-checkout.payment-methods wireModel="paymentMethod" :selected="$paymentMethod" />`.
   - Khi tinh chỉnh giao diện Trang Đặt hàng thành công (`resources/views/orders/success.blade.php`), giữ nguyên `<x-orders.payment-instructions :order="$order" :payment="$payment" />` để không làm mất khối hướng dẫn COD và mã QR tĩnh (`TC-DH-10`).
2. **Dành cho `2.3.1` (Lịch sử và Chi tiết đơn hàng `M11`):**
   - Trong màn hình Chi tiết đơn hàng của khách (`M11`), chỉ cần nhúng `<x-orders.payment-instructions :order="$order" />` (hoặc truyền thêm `:payment="$paymentService->getOrderPaymentSummary($order)"`).
   - Component sẽ tự động hiển thị lại ảnh QR tĩnh, số tiền và nội dung chuyển khoản (`$order->code`) khi đơn là `bank_qr` và còn ở trạng thái `pending` + `unpaid` (`TC-DH-11`), và tự ẩn QR khi đơn đã thanh toán hoặc đã hủy.
3. **Dành cho `QT-01` (Quản lý đơn hàng Admin — xác nhận chuyển khoản):**
   - Khi Admin bấm **"Xác nhận đã nhận chuyển khoản"** đối với đơn `bank_qr` đang `pending`, cập nhật đồng thời `payment_status = Order::PAYMENT_STATUS_PAID` và `status = Order::STATUS_CONFIRMED`.
   - Sử dụng các hằng số và nhãn chuẩn đã khai báo trên `App\Models\Order` (`PAYMENT_COD`, `PAYMENT_BANK_QR`, `PAYMENT_STATUS_UNPAID`, `PAYMENT_STATUS_PAID`, `PAYMENT_STATUS_REFUNDED`, `STATUS_*`, `paymentMethodLabel()`, `paymentStatusLabel()`, `statusLabel()`).
