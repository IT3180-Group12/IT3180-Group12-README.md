# Tổ chức MVC cho Book Store

## Quyết định thống nhất

Một repository chứa một ứng dụng Laravel **ngay tại gốc**. `app/`, `resources/`, `routes/`, `database/`, `artisan` và `composer.json` nằm cạnh README. `docs/` chứa tài liệu học phần, `infra/` chứa cấu hình triển khai, `Users/` chứa ghi chú cá nhân. Nginx chỉ phục vụ `public/`.

Nhóm chưa tạo ứng dụng nên chọn cấu trúc này ngay từ đầu để ít sai đường dẫn khi chạy Artisan, Composer, npm và CI. Đường dẫn từng ghi trong kế hoạch Excel cần được cập nhật sang cấu trúc gốc. Không tạo thêm lớp thư mục bọc ứng dụng.

```text
IT3180-Group12-BookStore/
├── app/
│   ├── Models/
│   │   ├── User.php
│   │   ├── Address.php
│   │   ├── Category.php
│   │   ├── Book.php
│   │   ├── Cart.php
│   │   ├── CartItem.php
│   │   ├── Order.php
│   │   └── OrderItem.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── BookController.php
│   │   │   ├── AddressController.php
│   │   │   ├── CheckoutController.php
│   │   │   ├── OrderController.php
│   │   │   └── Admin/
│   │   │       ├── BookController.php
│   │   │       ├── CategoryController.php
│   │   │       ├── OrderController.php
│   │   │       └── DashboardController.php
│   │   ├── Requests/        # Validation, chỉ nhận trường được cho phép
│   │   └── Middleware/      # Chặn route không đủ quyền
│   ├── Policies/            # Quyền trên từng Book/Order/Address
│   ├── Services/            # OrderService, CartService khi thực sự cần
│   ├── Actions/             # Giữ phần auth do starter kit sinh
│   └── Providers/
├── resources/
│   ├── views/
│   │   ├── books/           # Danh sách, chi tiết sách
│   │   ├── cart/
│   │   ├── checkout/
│   │   ├── orders/
│   │   ├── addresses/
│   │   ├── admin/
│   │   └── components/      # UI dùng lại và component theo starter kit
│   ├── css/app.css
│   └── js/app.js
├── routes/web.php
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── public/images/demo/      # Ảnh mẫu sạch, có nguồn/giấy phép
├── storage/app/public/      # Ảnh upload runtime, không commit
└── tests/
    ├── Feature/
    │   ├── Auth/
    │   ├── Books/
    │   ├── Admin/
    │   ├── Checkout/
    │   └── Orders/
    └── Unit/
```

Đây là cây định hướng, **chỉ tạo class khi có task triển khai**. Giữ nguyên các thư mục/route auth của starter kit, không tạo User model hoặc migration users thứ hai.

## Vai trò và luồng xử lý

1. Nginx nhận request và chuyển vào `public/index.php`/Laravel.
2. `routes/web.php` ánh xạ URL sang Controller hoặc component Livewire.
3. Middleware/Auth/Policy kiểm tra quyền. Request validation kiểm tra dữ liệu trước khi ghi.
4. Controller hoặc Livewire action gọi Model; nếu nghiệp vụ phức tạp, gọi Service dùng chung.
5. Model Eloquent biểu diễn dữ liệu, quan hệ và query qua MySQL.
6. Blade/Livewire render giao diện trả về trình duyệt.

| Vùng | Chứa gì | Quy tắc |
|---|---|---|
| Model | Quan hệ User–Order, Category–Book, casts, scopes | Không sinh HTML ở Model. |
| View | Blade, hiển thị form, dữ liệu và lỗi | Không query DB hay cập nhật tồn kho trực tiếp trong Blade. Dùng `{{ }}` cho dữ liệu người dùng, không xuất raw tùy tiện. |
| Controller | Nhận request đã validate, authorize, gọi xử lý, trả view/redirect | Giữ luồng ngắn, không nhồi toàn bộ transaction đặt hàng vào nhiều Controller khác nhau. |
| Form Request | Điều kiện dữ liệu và quyền cơ bản của request | Không tin giá/tổng tiền/role từ client, chỉ lấy trường được cho phép. |
| Policy/Middleware | Quyền admin và quyền sở hữu Order/Address | Ẩn nút ở UI chưa đủ, luôn kiểm tra server. |
| Service | Tạo/hủy đơn, hợp nhất giỏ, cập nhật tồn kho dùng chung | Service không tự bỏ qua quyền gọi; caller phải authorize và service phải bảo vệ invariant nghiệp vụ. |

Livewire là lớp tương tác server-side có action và render, không nhất thiết mọi thao tác phải đi qua một Controller riêng. Giữ cách tổ chức mà starter kit/phiên bản Livewire sinh; nếu nhóm chọn class-based components thì thêm `app/Livewire/`. Không ép hướng dẫn Livewire 2/3 vào cấu trúc Livewire 4. Dù dùng kiểu component nào, transaction tồn kho vẫn nằm trong một nơi xử lý dùng chung.

## Ánh xạ requirement sang vùng code

| Requirement | Vùng chịu trách nhiệm | Kiểm tra tương ứng |
|---|---|---|
| TK-01/02/03 | Starter kit Fortify/actions/views, cấu hình Session/mail | Đăng ký, rate limit, login/logout, reset link |
| TK-04/05/06 | Hồ sơ/Address, Request, Policy, admin middleware | Không sửa địa chỉ của người khác, không tự nâng role |
| SP-01…04 | BookController, Book model, books views | Search ISBN/tác giả/tên, filter, pagination |
| SP-05/06 | Admin Controllers, Book/Category policies, upload validation | Chặn non-admin, không xóa category đang có sách |
| GH-01/02 | CartService, Cart/CartItem, cart UI/Livewire | Không quá tồn kho, merge giỏ khi login theo quy tắc nhóm chốt |
| DH-01/02 | CheckoutController + OrderService + MySQL transaction | Server tính giá, khóa/kiểm tra tồn, tạo cả đơn/chi tiết hoặc rollback |
| DH-03/04 | OrderController, OrderPolicy, OrderService | Chỉ xem đơn của mình, chỉ hủy ở trạng thái cho phép, hoàn tồn đúng một lần |
| QT-01/02 | Admin Order/Inventory xử lý qua service | Chuyển trạng thái hợp lệ, xác nhận QR thủ công, chống xử lý lặp |
| QT-03/04 | Admin dashboard/customer queries | Định nghĩa doanh thu, bảo vệ dữ liệu khách |

Không tự thêm size/màu, voucher hay payment gateway khi tài liệu đã loại khỏi phạm vi. Với sách, loại bìa/ấn bản nếu muốn bán như biến thể SKU thì phải bổ sung yêu cầu và ERD trước.

## Cách bắt đầu module bằng Artisan

Từ gốc repo, chỉ chạy các lệnh cho module chưa có. Ví dụ SP-06:

```bash
php artisan make:model Book -mf
php artisan make:controller Admin/BookController --resource --model=Book
php artisan make:request StoreBookRequest
php artisan make:request UpdateBookRequest
php artisan make:policy BookPolicy --model=Book
php artisan make:test Admin/BookManagementTest
```

Các lệnh tạo file khung, không tự hoàn thành CRUD/ERD. Sau đó sửa migration theo ERD đã thống nhất, khai báo casts/fillable/quan hệ, viết validation/authorization, khai báo route có middleware, tạo view và viết test. Chỉ tạo một resource cho cùng module, tránh hai người cùng chạy make:model cho cùng một bảng.

Ở Laravel mới, đăng ký alias middleware theo cấu trúc `bootstrap/app.php` của app; không tự tạo `app/Http/Kernel.php` theo tutorial Laravel cũ.

## Tài nguyên, cấu hình và CSDL

- `resources/css`, `resources/js`: nguồn frontend để Vite build.
- `public/build`: build sinh lại được, bỏ qua trong Git theo lựa chọn triển khai của nhóm. Build khi cài/deploy.
- `config/`: cấu hình ứng dụng có thể commit, chỉ tham chiếu biến môi trường cho secret.
- `.env.example`: mẫu biến, không có APP_KEY/mật khẩu/token thật. Giữ các khóa starter kit yêu cầu.
- `database/migrations`: nguồn schema dùng chung. Schema SQL tham khảo trong docs không thay thế migration đang dùng.
- `database/seeders` và `factories`: dữ liệu giả lặp lại được; không commit dump khách thật.
- Lưu tên sách, giá và địa chỉ nhận hàng dạng snapshot trong Order/OrderItem theo mô tả, không đọc lại giá/địa chỉ hiện tại để hiển thị lịch sử cũ.
- Các thay đổi đặt/hủy đơn phải có transaction và kiểm tra trạng thái để không trừ/hoàn tồn hai lần. Thứ tự khóa các bản ghi phải nhất quán khi nhiều sách để giảm deadlock.

## Phạm vi thư mục Users

`Users/LeHaiBinh/README.md` có thể chứa ghi chú cá nhân, liên kết Issue/PR và kế hoạch test. Không đặt bản chạy `Users/LeHaiBinh/`, mật khẩu, `.env` hoặc app riêng trong đó. Công việc chính thức chia qua nhánh, không chia code thành 8 bản theo tên người.
