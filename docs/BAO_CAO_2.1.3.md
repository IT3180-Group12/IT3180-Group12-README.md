# Báo cáo triển khai mục 2.1.3: Giao diện Giỏ hàng tương tác và Mini-cart

## 1. Tổng quan và danh sách task đã làm

Mục tiêu của hạng mục 2.1.3 (yêu cầu `GH-01 (UI)` và màn hình `M04` trong SRS) là xây dựng giao diện trang Giỏ hàng (`/gio-hang`) cập nhật số lượng mượt mà không tải lại trang cùng component Mini-cart trên thanh điều hướng storefront, kết nối thống nhất qua `App\Services\CartService` đã bàn giao từ mục 2.1.2.

Công việc được thực hiện trên nhánh `feature/2.1.3-cart-ui-minicart` tách từ `feature/gio-hang-2-1-2` với 8 task nhỏ (bổ sung thêm một commit sửa lỗi nhập trực tiếp số lượng phát hiện trong lúc kiểm thử):

| Thứ tự | Nội dung task | Trạng thái | Mã commit |
|---|---|---|---|
| Task 1 | Tạo nhánh, khai báo route `/gio-hang`, wrapper Blade và khung `CartPage` / `MiniCart` | Hoàn thành | `689413d` |
| Task 2 | Xây dựng component `MiniCart` và tích hợp lên thanh điều hướng `layouts/shop.blade.php` | Hoàn thành | `a7dfef0` |
| Task 3 | Dựng giao diện hiển thị trang Giỏ hàng (`CartPage`) và khung tóm tắt đơn hàng | Hoàn thành | `c0c0b7a` |
| Task 4 | Triển khai cập nhật số lượng mượt mà, xóa dòng, xác nhận xóa hết và đồng bộ `cart-updated` | Hoàn thành | `9265b65` |
| Task 5 | Hiển thị cảnh báo sản phẩm lỗi (BR-04, BR-08, BR-09), nút sửa nhanh và luồng nút Thanh toán | Hoàn thành | `83ed71f` |
| Task 6 | Hoàn thiện responsive (360px / 768px / ≥1280px), dark mode, accessibility và rà soát XSS | Hoàn thành | `07e4f2a` |
| Task 7 | Sửa kiểm tra số nguyên dương khi nhập trực tiếp (`91211d3`) & viết bộ kiểm thử Pest/Livewire | Hoàn thành | `3478c16` |
| Task 8 | Build Vite, chạy toàn bộ kiểm thử dự án và lập báo cáo bàn giao | Hoàn thành | Commit chứa báo cáo này |

## 2. Chi tiết từng task

### Task 1: Tạo nhánh, route `/gio-hang` và khung component
- **Đã làm:** Tạo nhánh `feature/2.1.3-cart-ui-minicart`; khai báo route công khai `GET /gio-hang` (`cart.index`) trong `routes/web.php` truyền `$title = 'Giỏ hàng'`; tạo `resources/views/cart/index.blade.php` kế thừa `layouts.shop` và nhúng `<livewire:cart.cart-page />`; khởi tạo `app/Livewire/Cart/MiniCart.php`, `app/Livewire/Cart/CartPage.php` và các view Blade tương ứng với `@phpstan-import-type CartSummary`, `CartItemData` từ `CartService`.
- **Lý do chọn giải pháp:** Layout `layouts/shop.blade.php` sử dụng `@yield('content')` nên bọc component Livewire trong Blade wrapper giữ nguyên sự đồng nhất với trang chi tiết sách (`books/show.blade.php`).
- **Tệp thay đổi:** `routes/web.php`, `resources/views/cart/index.blade.php`, `app/Livewire/Cart/MiniCart.php`, `resources/views/livewire/cart/mini-cart.blade.php`, `app/Livewire/Cart/CartPage.php`, `resources/views/livewire/cart/cart-page.blade.php`.
- **Mã commit:** `689413d`.

### Task 2: Xây dựng `MiniCart` và nhúng lên thanh điều hướng
- **Đã làm:** Triển khai `MiniCart` đọc dữ liệu từ `CartService::getCart()` / `getTotalQuantity()`, cắt danh sách xem trước tối đa 5 dòng (`PREVIEW_LIMIT = 5`) kèm thông báo số dòng còn lại, hiển thị badge tổng số cuốn (hiển thị `99+` khi vượt 99, kèm thuộc tính `data-cart-badge`, `data-cart-count`), dropdown Alpine.js đóng mở mượt mà (`x-on:click.outside`, `Escape`), hỗ trợ xóa nhanh từng dòng (`removeItem`) và lắng nghe `#[On('cart-updated')]` để cập nhật tức thì khi thêm sách từ `PurchaseBox` hoặc chỉnh sửa từ `CartPage`. Nhúng `<livewire:cart.mini-cart />` vào `<header>` của `resources/views/layouts/shop.blade.php`.
- **Lý do chọn giải pháp:** Dùng Alpine.js cho trạng thái mở/đóng dropdown tránh gọi server khi mở menu, trong khi toàn bộ dữ liệu giỏ và xóa nhanh đi qua `CartService` để luôn khớp CSDL/Session. Listener `#[On('cart-updated')]` chỉ đọc lại số liệu mà không phát lại sự kiện nhằm tránh vòng lặp vô hạn.
- **Tệp thay đổi:** `app/Livewire/Cart/MiniCart.php`, `resources/views/livewire/cart/mini-cart.blade.php`, `resources/views/layouts/shop.blade.php`.
- **Mã commit:** `a7dfef0`.

### Task 3: Dựng giao diện hiển thị trang Giỏ hàng (`CartPage`)
- **Đã làm:** Thiết kế bố cục 2 cột trên desktop (danh sách sản phẩm + khung tóm tắt đơn hàng `sticky`) và 1 cột trên mobile; hiển thị đầy đủ ảnh bìa, tên sách (link sang `/sach/{slug}`), tác giả, nhãn loại bìa (`Bìa mềm` / `Bìa cứng`), đơn giá mới nhất, thành tiền dòng, trạng thái tồn kho (cảnh báo sắp hết `≤ BookCover::LOW_STOCK_THRESHOLD` theo BR-17), khung tóm tắt gồm số mặt hàng, tổng số cuốn, tạm tính VND (BR-01), ghi chú phí vận chuyển cố định `30.000 đ` tính ở bước thanh toán (BR-07), cùng giao diện giỏ hàng trống kèm nút `Tiếp tục mua sắm`.
- **Lý do chọn giải pháp:** Hiển thị tách dòng theo từng `book_cover_id` phản ánh đúng cấu trúc biến thể loại bìa của `CartService` và giữ công thức định dạng tiền tệ thống nhất toàn storefront.
- **Tệp thay đổi:** `app/Livewire/Cart/CartPage.php`, `resources/views/livewire/cart/cart-page.blade.php`.
- **Mã commit:** `c0c0b7a`.

### Task 4: Tương tác số lượng mượt mà, xóa dòng và đồng bộ hai chiều
- **Đã làm:** Triển khai `increment`, `decrement`, `updatedQuantities` / `updateItemQuantity` (với `wire:model.live.debounce.350ms`), `removeItem`, `askClearCart` / `cancelClearCart` / `clearCart` (xác nhận inline tránh xóa nhầm) và listener `#[On('cart-updated')]` trên `CartPage`. Áp dụng `wire:loading.attr="disabled"` và `wire:loading.class="opacity-60"` phạm vi theo từng dòng biến thể để không khóa toàn trang khi thao tác. Phát `cart-updated` kèm `totalQuantity` sau mọi thay đổi hợp lệ/điều chỉnh.
- **Lý do chọn giải pháp:** Mọi tính toán giới hạn tồn kho (BR-04) và thông báo đều ủy quyền cho `CartService::updateQuantity()`, sau đó đồng bộ lại mảng `$quantities` trên UI để không bao giờ lệch giữa input hiển thị và dữ liệu lưu trữ.
- **Tệp thay đổi:** `app/Livewire/Cart/CartPage.php`, `resources/views/livewire/cart/cart-page.blade.php`.
- **Mã commit:** `9265b65`.

### Task 5: Cảnh báo sản phẩm lỗi (BR-04, BR-08, BR-09) và luồng nút Thanh toán
- **Đã làm:** Hiển thị banner cảnh báo tổng khi `has_issues === true`, đánh dấu trực quan từng dòng theo `issue_code` (`book_hidden`, `out_of_stock`, `exceeds_stock`), bỏ link sang trang sách nếu sách đã bị ẩn, vô hiệu hóa chỉnh số lượng khi sản phẩm ẩn/hết hàng, bổ sung nút thao tác nhanh `Giảm về N cuốn` (`adjustToAvailableStock`) cho dòng vượt tồn kho, khóa nút `Tiến hành thanh toán` khi `! $cart['can_checkout']`, và triển khai `proceedToCheckout` kiểm tra lại `CartService::getCart()` ngay thời điểm bấm (tự chuyển sang `route('checkout.index')` khi route tồn tại, hoặc hiển thị thông báo phù hợp khi chưa tích hợp 2.2.1/2.2.3).
- **Lý do chọn giải pháp:** Kiểm tra `Route::has('checkout.index')` bảo đảm giao diện 2.1.3 hoạt động ổn định độc lập trước khi module Checkout (2.2.1/2.2.3) được ghép vào, đồng thời sẵn sàng chuyển hướng ngay khi route xuất hiện.
- **Tệp thay đổi:** `app/Livewire/Cart/CartPage.php`, `resources/views/livewire/cart/cart-page.blade.php`.
- **Mã commit:** `83ed71f`.

### Task 6: Hoàn thiện Responsive, Dark mode, Accessibility và rà soát XSS
- **Đã làm:** Thêm `[x-cloak] { display: none !important; }` vào `resources/css/app.css` để dropdown `MiniCart` không chớp khi tải trang; tinh chỉnh header ở `layouts/shop.blade.php` và thẻ sản phẩm trong `cart-page.blade.php` để hiển thị cân đối từ màn hình `360px` đến `≥1280px` không tràn ngang; kiểm tra đầy đủ class `dark:`, thêm `aria-label`, `role="status"` / `role="alert"` và rà soát toàn bộ view `cart/` đảm bảo không dùng `{!! !!}` (NFR-SEC-03).
- **Lý do chọn giải pháp:** Storefront dùng chung Tailwind CSS v4 + Alpine.js (không nạp Flux JS trên `layouts.shop`) nên dùng CSS utility chuẩn và `[x-cloak]` giúp giao diện nhẹ và đồng nhất trên cả light/dark mode.
- **Tệp thay đổi:** `resources/css/app.css`, `resources/views/layouts/shop.blade.php`, `resources/views/livewire/cart/cart-page.blade.php`.
- **Mã commit:** `07e4f2a`.

### Task 7: Sửa kiểm tra số nguyên dương và viết bộ kiểm thử Pest/Livewire
- **Đã làm:** Trong quá trình chạy test `CartPageTest`, phát hiện `CartPage::updateItemQuantity()` kiểm tra `is_int($normalized)` chưa kèm điều kiện `>= 1` khiến giá trị nguyên `0` hoặc âm đi vào nhánh cập nhật; đã sửa thành `is_int($normalized) && $normalized >= 1` (`91211d3`). Bổ sung `tests/Feature/Cart/CartPageTest.php` (6 test case) và `tests/Feature/Cart/MiniCartTest.php` (4 test case) bao phủ CRUD UI, BR-04, BR-08, BR-09, đồng bộ `cart-updated`, xóa nhanh từ Mini-cart, gộp giỏ sau đăng nhập (GH-02) và chống XSS.
- **Lý do chọn giải pháp:** Kiểm thử Livewire kết hợp HTTP test trên đầy đủ các route storefront (`/`, `/sach`, `/sach/{slug}`, `/gio-hang`) và luồng đăng nhập Fortify giúp xác minh sự đồng bộ giữa `PurchaseBox`, `MiniCart` và `CartPage`.
- **Tệp thay đổi:** `app/Livewire/Cart/CartPage.php`, `tests/Feature/Cart/CartPageTest.php`, `tests/Feature/Cart/MiniCartTest.php`.
- **Mã commit:** `91211d3`, `3478c16`.

### Task 8: Build, kiểm thử toàn dự án và lập báo cáo bàn giao
- **Đã làm:** Chạy `npm run build`, `composer test` (Pint, PHPStan level 7, Pest toàn dự án) trên môi trường WSL2 Ubuntu-24.04 với CSDL test `bookstore_test` và hoàn thiện tài liệu báo cáo này.
- **Tệp thay đổi:** `docs/BAO_CAO_2.1.3.md`.
- **Mã commit:** Commit chứa báo cáo này.

## 3. Kết quả build, lint và test

Tất cả kiểm tra đều chạy trên môi trường WSL2 (PHP 8.3.6, Node v20.20.2) và CSDL test `bookstore_test`:

| Hạng mục kiểm tra | Phạm vi / Lệnh | Kết quả |
|---|---|---|
| Biên dịch tài nguyên frontend | `npm run build` (`vp build`) | Đạt (built trong 496ms, 0 lỗi) |
| Chuẩn mã nguồn (Laravel Pint) | `pint --parallel --test` | Đạt (103 files PASS) |
| Phân tích tĩnh (PHPStan / Larastan level 7) | `phpstan analyse --memory-limit=512M` | Đạt (77/77 files, 0 lỗi) |
| Kiểm thử phân hệ Giỏ hàng (2.1.2 + 2.1.3) | `php artisan test tests/Feature/Cart` | Đạt: 22 passed (273 assertions) |
| Toàn bộ bộ kiểm thử dự án | `composer test` | Đạt: 148 passed (858 assertions), 0 lỗi, 0 test bị bỏ qua |

## 4. Lưu ý và hợp đồng bàn giao cho 2.2.1 / 2.2.3

### Lưu ý kiểm thử giao diện thủ công
- Đã hoàn thiện cấu trúc responsive và dark mode bằng Tailwind CSS; khi nghiệm thu giao diện Sprint 2 nên mở trình duyệt kiểm tra trực quan ở 3 mốc `360px`, `768px`, `1280px` (dropdown Mini-cart, thao tác `+`/`-`/nhập tay trên `/gio-hang` và dòng cảnh báo sách ẩn/hết hàng/vượt tồn).

### Hợp đồng tích hợp cho mục 2.2.1 / 2.2.3 (Checkout & Đặt hàng)
1. **Route chuyển hướng từ Giỏ hàng và Mini-cart:**
   - Cả `CartPage::proceedToCheckout()` và dropdown `MiniCart` đều kiểm tra `Route::has('checkout.index')`. Khi triển khai màn hình Thanh toán, cần đặt tên route là `checkout.index` (bọc middleware `auth` để giữ `url.intended` khi khách vãng lai bấm thanh toán và đăng nhập theo GH-02).
2. **Bảo vệ server trước khi tạo đơn (BR-08):**
   - Trước khi hiển thị trang thanh toán và khi submit đặt hàng, luôn kiểm tra lại `$cart = app(CartService::class)->getCart($user)` với điều kiện `$cart['items'] !== [] && $cart['can_checkout'] === true` (trong transaction đặt hàng vẫn khóa và kiểm tra tồn kho thực tế bằng `lockForUpdate()`).
3. **Đồng bộ Mini-cart sau khi đặt hàng thành công:**
   - Sau khi gọi `$cartService->clear($user)` ở bước đặt hàng thành công, nếu trang kết quả nằm trên cùng layout `layouts.shop` hoặc có chuyển hướng Livewire, `MiniCart` tự đọc lại `getTotalQuantity()` (hoặc có thể nhận sự kiện `cart-updated` với `totalQuantity: 0`).
