# Báo cáo triển khai mục 2.1.2: Backend Giỏ hàng và Đồng bộ Session/DB

## 1. Tổng quan và danh sách task đã làm

Mục tiêu của hạng mục 2.1.2 (yêu cầu GH-01 và GH-02 trong SRS) là xây dựng lớp xử lý nghiệp vụ giỏ hàng thống nhất cho cả khách vãng lai (lưu trên Session) và khách hàng đã đăng nhập (lưu trên CSDL MySQL), hỗ trợ đầy đủ biến thể loại bìa (`book_cover_id`), kiểm tra giá và tồn kho thời gian thực, đồng bộ giỏ hàng khi đăng nhập/đăng ký và kết nối nút thêm vào giỏ từ màn hình chi tiết sách.

Công việc được thực hiện trên nhánh `feature/gio-hang-2-1-2` tách từ nhánh `feature/2.1.1`. Tại thời điểm triển khai, tệp `docs/KE_HOACH_2.1.2.md` chưa có sẵn trong kho mã nguồn nên quá trình thực hiện bám sát đúng 7 task, quy chuẩn code và các quyết định đã chốt (badge Mini-cart hiển thị tổng số cuốn qua `getTotalQuantity()`, không tạo route HTTP riêng mà đi qua `CartService` và Livewire).

| Thứ tự | Nội dung task | Trạng thái | Mã commit |
|---|---|---|---|
| Task 1 | Chốt cấu trúc dữ liệu và hợp đồng API của `CartService` | Hoàn thành | `d83d8c1` |
| Task 2 | Triển khai luồng đọc giỏ hàng (`getCart`, `getTotalQuantity`) cho Session và DB | Hoàn thành | `83f26b5` |
| Task 3 | Triển khai CRUD ghi giỏ hàng (`addItem`, `updateQuantity`, `removeItem`, `clear`) | Hoàn thành | `b2a8250` |
| Task 4 | Triển khai đồng bộ giỏ hàng Session sang DB khi đăng nhập/đăng ký | Hoàn thành | `3c8290a` |
| Task 5 | Kết nối `PurchaseBox` (từ 2.1.1) vào `CartService` và phát sự kiện `cart-updated` | Hoàn thành | `45e3170` |
| Task 6 | Viết bộ kiểm thử Pest cho CRUD giỏ hàng và đồng bộ Session/DB | Hoàn thành | `1667fbd` |
| Task 7 | Chạy kiểm thử toàn dự án và lập báo cáo bàn giao | Hoàn thành | Commit chứa báo cáo này |

## 2. Chi tiết từng task

### Task 1: Chốt cấu trúc dữ liệu và hợp đồng API của `CartService`

- Đã làm: Tạo `app/Services/CartService.php`, khai báo các hằng số công khai (`SESSION_KEY`, `STATUS_*`, `ISSUE_*`), các định nghĩa kiểu `@phpstan-type` (`CartItemData`, `CartSummary`, `CartMutationResult`, `CartMergeResult`) và 7 phương thức public.
- Lý do chọn giải pháp: Gom toàn bộ đọc/ghi giỏ hàng vào một Service duy nhất giúp tránh lặp logic giữa Session và DB, đồng thời tạo giao ước rõ ràng để phân hệ 2.1.3 (Frontend) và 2.2.1 (Checkout) sử dụng ngay không phụ thuộc cấu trúc lưu trữ bên dưới. Khai báo PHPDoc array shape ngay từ đầu bảo đảm tuân thủ PHPStan level 7.
- Tệp thay đổi: `app/Services/CartService.php`.
- Mã commit: `d83d8c1`.

### Task 2: Triển khai luồng đọc giỏ hàng (`getCart`, `getTotalQuantity`)

- Đã làm: Triển khai đọc giỏ hàng từ bảng `carts`/`cart_items` (eager load `items.bookCover.book.category` để tránh N+1) cho người dùng đăng nhập và từ `Session::get(CartService::SESSION_KEY)` cho khách vãng lai. Tự động loại bỏ `book_cover_id` rác trong session nếu biến thể đã bị xóa khỏi DB, tính giá và kiểm tra trạng thái hiển thị/tồn kho trực tiếp từ CSDL (BR-01, BR-04, BR-08, BR-09). Triển khai `getTotalQuantity()` trả về tổng số cuốn khớp với `getCart()['total_quantity']`.
- Lý do chọn giải pháp: Chỉ lưu `[book_cover_id => quantity]` trên session và truy vấn lại `BookCover` mỗi lần đọc giúp giá bán, tình trạng ẩn/hiện và tồn kho luôn phản ánh đúng dữ liệu thực tế tại thời điểm xem giỏ hàng, đúng yêu cầu GH-01.
- Tệp thay đổi: `app/Services/CartService.php`.
- Mã commit: `83f26b5`.

### Task 3: Triển khai CRUD ghi giỏ hàng (`addItem`, `updateQuantity`, `removeItem`, `clear`)

- Đã làm: Triển khai các thao tác thêm, cập nhật số lượng, xóa từng biến thể và làm trống toàn bộ giỏ hàng. Với thao tác trên DB, bọc trong `DB::transaction` và khóa `BookCover` trước rồi mới khóa `CartItem` (`lockForUpdate()`) để giữ thứ tự khóa nhất quán. Tách các hàm helper dùng chung `checkCoverStockForCart()`, `resolveAdditionPlan()`, `resolveUpdatePlan()` cho cả Session và DB để không lặp lại quy tắc cộng dồn và giới hạn tồn kho (BR-04).
- Lý do chọn giải pháp: Dùng helper chung cho quy tắc kiểm tra trạng thái và tính toán số lượng bảo đảm khách vãng lai và khách đã đăng nhập nhận hành vi và thông báo tiếng Việt nhất quán. Khóa `BookCover` trước khi ghi `CartItem` giúp giảm xung đột khi người dùng thao tác đồng thời.
- Tệp thay đổi: `app/Services/CartService.php`.
- Mã commit: `b2a8250`.

### Task 4: Đồng bộ giỏ hàng Session sang DB khi đăng nhập/đăng ký

- Đã làm: Triển khai `CartService::mergeSessionCartToUser(User $user)` và tạo listener `app/Listeners/MergeSessionCartOnLogin.php` lắng nghe sự kiện `Illuminate\Auth\Events\Login`. Trong quá trình gộp: khóa các `BookCover` theo thứ tự `id` tăng dần trong `DB::transaction`, bỏ qua biến thể bị ẩn hoặc hết hàng, cộng dồn số lượng biến thể trùng và kẹp tối đa theo tồn kho hiện tại (BR-16, BR-04). Chỉ tạo bản ghi `carts` nếu có ít nhất một biến thể hợp lệ, và sau khi commit chỉ xóa khóa `CartService::SESSION_KEY` mà không chạm vào `url.intended`.
- Lý do chọn giải pháp: Trong cấu hình Fortify hiện tại của dự án, sự kiện `Illuminate\Auth\Events\Login` được phát đúng một lần ở cả luồng đăng nhập lẫn luồng đăng ký (trước khi session regenerate), và Laravel 13 tự động phát hiện listener trong `app/Listeners/`. Lựa chọn này tránh được lỗi gộp trùng 2 lần và giữ nguyên chuyển hướng `intended` về trang thanh toán.
- Tệp thay đổi: `app/Services/CartService.php`, `app/Listeners/MergeSessionCartOnLogin.php`.
- Mã commit: `3c8290a`.

### Task 5: Kết nối `PurchaseBox` vào `CartService` và phát sự kiện `cart-updated`

- Đã làm: Cập nhật `PurchaseBox::addToCart` gọi `CartService::addItem($this->selectedCoverId, $requestedQuantity)`, xử lý kết quả `adjusted` và `rejected`, giữ sự kiện `book-variant-selected` cho 2.1.1 và phát thêm sự kiện Livewire `cart-updated` kèm payload `totalQuantity` cho Mini-cart ở 2.1.3. Cập nhật câu thông báo kiểm tra ở một test trong `BookVariantSelectionTest.php` từ thông báo tạm trước đây sang `'Đã thêm sách vào giỏ hàng.'`.
- Lý do chọn giải pháp: Tiêm `CartService` trực tiếp qua action dependency injection của Livewire giữ code `PurchaseBox` gọn, giữ nguyên toàn bộ cơ chế kiểm tra biến thể và polling tồn kho của 2.1.1.
- Tệp thay đổi: `app/Livewire/Books/PurchaseBox.php`, `tests/Feature/Books/BookVariantSelectionTest.php`.
- Mã commit: `45e3170`.

### Task 6: Viết bộ kiểm thử Pest cho CRUD giỏ hàng và đồng bộ Session/DB

- Đã làm: Tạo `tests/Feature/Cart/CartCrudTest.php` (6 test case) và `tests/Feature/Cart/CartSyncTest.php` (6 test case) bao phủ: CRUD trên Session và DB, tách dòng theo `book_cover_id`, cộng dồn giới hạn tồn kho (BR-04), chặn số lượng không hợp lệ/sách ẩn/danh mục ẩn/hết hàng (BR-08, BR-09), đọc giá và cảnh báo thời gian thực khi DB đổi, dọn biến thể đã xóa khỏi session, tích hợp `PurchaseBox`, gộp giỏ khi đăng nhập và đăng ký (đúng 1 lần), giữ `url.intended`, cách ly giỏ giữa hai tài khoản sau đăng xuất và bỏ qua sản phẩm lỗi khi gộp giỏ.
- Lý do chọn giải pháp: Kiểm thử xuyên suốt từ mức Service, Livewire (`PurchaseBox`) đến luồng HTTP thực tế của Fortify (`/login`, `/register`, `/logout`) để phát hiện sớm mọi lỗi về session regeneration, event listener lặp hoặc rò rỉ dữ liệu giữa hai tài khoản.
- Tệp thay đổi: `tests/Feature/Cart/CartCrudTest.php`, `tests/Feature/Cart/CartSyncTest.php`.
- Mã commit: `1667fbd`.

### Task 7: Chạy kiểm thử toàn dự án và lập báo cáo

- Đã làm: Chạy `composer lint` và toàn bộ `composer test` trên CSDL test `bookstore_test` (được bảo vệ bởi `TestDatabaseGuard`), rà soát lịch sử commit và tổng hợp tài liệu báo cáo bàn giao này.
- Lý do chọn giải pháp: Xác minh cả mã nguồn mới lẫn toàn bộ phân hệ cũ đều tuân thủ chuẩn code Pint, phân tích tĩnh PHPStan level 7 và pass 100% test trước khi bàn giao sang 2.1.3.
- Tệp thay đổi: `docs/BAO_CAO_2.1.2.md`.
- Mã commit: Commit chứa tài liệu báo cáo này.

## 3. Kết quả lint và test

Tất cả kiểm tra đều chạy trên môi trường WSL2 (PHP 8.3.6) và CSDL test `bookstore_test` theo cấu hình `phpunit.xml` (không dùng `migrate:fresh` lên CSDL thật):

| Hạng mục kiểm tra | Phạm vi / Lệnh | Kết quả |
|---|---|---|
| Chuẩn mã nguồn (Laravel Pint) | `composer lint` và `pint --parallel --test` | Đạt (99 files PASS) |
| Phân tích tĩnh (PHPStan / Larastan level 7) | `phpstan analyse --memory-limit=512M` | Đạt (75/75 files, 0 lỗi) |
| Đăng ký Event Listener | `php artisan event:list --event='Illuminate\Auth\Events\Login'` | Đạt (đăng ký duy nhất `MergeSessionCartOnLogin@handle`) |
| Kiểm thử phân hệ 2.1.1 sau Task 5 | `BookVariantSelectionTest` + `BookCoverIntegrityTest` | Đạt: 28 passed (312 assertions) |
| Kiểm thử phân hệ 2.1.2 sau Task 6 | `tests/Feature/Cart` (`CartCrudTest` + `CartSyncTest`) | Đạt: 12 passed (150 assertions) |
| Toàn bộ bộ kiểm thử dự án | `composer test` | Đạt: 138 passed (735 assertions), 0 lỗi, 0 test bị bỏ qua |

Các phần chưa kiểm thử trực tiếp trong phạm vi 2.1.2: giao diện trang Giỏ hàng (`/gio-hang`) và component Mini-cart trên thanh điều hướng do thuộc phạm vi triển khai của mục 2.1.3.

## 4. Vấn đề tồn đọng, rủi ro và bàn giao cho 2.1.3 / 2.2.1

### Vấn đề tồn đọng và lưu ý rủi ro

- Trong phiên bản hiện tại mới có hành động thêm vào giỏ từ `PurchaseBox`; khách hàng chưa có màn hình xem danh sách giỏ hàng, chỉnh sửa/xóa dòng trên giao diện và Mini-cart (sẽ thực hiện ở mục 2.1.3).
- Session của khách vãng lai không hỗ trợ khóa dòng bi quan như CSDL; nếu có thay đổi tồn kho từ phía Admin hoặc đơn hàng khác trong lúc khách giữ giỏ hàng, `getCart()` sẽ phát hiện và gắn cờ chặn thanh toán, nhưng bước tạo đơn ở 2.2.1 vẫn bắt buộc kiểm tra và trừ tồn kho bằng `lockForUpdate()` trong transaction.
- Câu thông báo thành công khi bấm thêm vào giỏ trên `PurchaseBox` đã đổi từ `'Đã xác nhận loại bìa và tồn kho hợp lệ.'` sang `'Đã thêm sách vào giỏ hàng.'` (đồng bộ với `CartService`) và đã cập nhật tương ứng ở `BookVariantSelectionTest.php`.

### Hợp đồng bàn giao cho mục 2.1.3 (Frontend Giỏ hàng và Mini-cart)

Toàn bộ giao diện Giỏ hàng và Mini-cart chỉ gọi thông qua `App\Services\CartService` (tiêm qua method injection trong Livewire hoặc `app(CartService::class)`), tuyệt đối không tự đọc `Session::get(...)` hay truy vấn bảng `carts` / `cart_items`:

1. Hằng số trên `CartService`:
   - `CartService::STATUS_ADDED` (`'added'`), `STATUS_UPDATED` (`'updated'`), `STATUS_ADJUSTED` (`'adjusted'`), `STATUS_REJECTED` (`'rejected'`).
   - `CartService::ISSUE_BOOK_HIDDEN` (`'book_hidden'`), `ISSUE_OUT_OF_STOCK` (`'out_of_stock'`), `ISSUE_EXCEEDS_STOCK` (`'exceeds_stock'`).
2. Các phương thức public chính:
   - `getCart(?User $user = null): array`: Trả về `CartSummary`:
     - `items`: danh sách phần tử `CartItemData` gồm `book_cover_id`, `book_id`, `title`, `slug`, `author`, `cover_image`, `cover_type`, `cover_label`, `unit_price`, `quantity`, `stock`, `line_total`, `is_available`, `can_increase`, `issue_code`, `issue_message`.
     - `total_quantity` (int): tổng số cuốn.
     - `item_count` (int): số dòng biến thể.
     - `subtotal` (int): tạm tính tiền hàng (VND).
     - `has_issues` (bool): có dòng nào bị ẩn, hết hàng hoặc vượt tồn kho hay không.
     - `can_checkout` (bool): `true` khi giỏ không rỗng và `has_issues === false`.
   - `getTotalQuantity(?User $user = null): int`: Dùng cho badge số lượng trên Mini-cart (hiển thị tổng số cuốn).
   - `updateQuantity(int $bookCoverId, int $quantity, ?User $user = null): array`: Trả về `CartMutationResult` (`status`, `quantity`, `total_quantity`, `message`).
   - `removeItem(int $bookCoverId, ?User $user = null): bool`: Xóa một dòng biến thể theo `book_cover_id`.
   - `clear(?User $user = null): void`: Xóa toàn bộ giỏ hàng hiện tại.
3. Quy ước sự kiện Livewire:
   - Khi `PurchaseBox` thêm hàng thành công (hoặc được điều chỉnh số lượng về mức tồn tối đa), component tự động phát sự kiện `$this->dispatch('cart-updated', totalQuantity: $result['total_quantity'])`.
   - Component Mini-cart nên gắn `#[On('cart-updated')]` (và reload dữ liệu từ `CartService`) để cập nhật badge tức thì.
   - Component trang Giỏ hàng ở 2.1.3 sau mỗi thao tác `updateQuantity`, `removeItem` hoặc `clear` cũng nên phát sự kiện `cart-updated` (kèm `totalQuantity`) để Mini-cart đồng bộ theo.

### Hợp đồng bàn giao cho mục 2.2.1 (Checkout và Tạo đơn hàng)

- Trước khi cho khách vào hoặc submit trang thanh toán, gọi `$cart = $cartService->getCart($user)` và kiểm tra `! empty($cart['items'])` và `$cart['can_checkout'] === true` để chặn trường hợp giỏ rỗng hoặc có sách bị ẩn/hết hàng/vượt tồn kho (BR-08).
- Khi tạo đơn hàng thành công và đã trừ tồn kho trong `DB::transaction`, gọi `$cartService->clear($user)` để làm trống giỏ hàng của khách hàng.
