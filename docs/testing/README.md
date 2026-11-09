# Kiểm thử

> ⚠️ Tuyệt đối không cho test chạy trên `bookstore`: test sẽ xóa sạch dữ liệu web.

---

## 1. Làm phần này sau khi pull code mới 

**Bước 1: xem user MySQL của máy mình có host là gì**

```bash
sudo mysql
```

```sql
SELECT user, host FROM mysql.user WHERE user = 'bookstore';
```

Ghi lại giá trị cột `host` (thường là `127.0.0.1` hoặc `localhost`).

**Bước 2: tạo 1 DB dùng để test (bookstore_test) và cấp quyền.** Thay `<host>` bằng giá trị ở bước 1:

```sql
CREATE DATABASE bookstore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON bookstore_test.* TO 'bookstore'@'<host>';
EXIT;
```

**Bước 3: chạy thử**

```bash
php artisan config:clear
php artisan test
```

Test dùng user/mật khẩu trong `.env` (`DB_USERNAME`, `DB_PASSWORD`), chỉ đổi tên database theo `phpunit.xml`. Vì vậy không cần tạo `.env.testing`.

---

## 2. Các lệnh hay dùng

| Lệnh | Làm gì |
|---|---|
| `php artisan test` | Chạy toàn bộ test |
| `php artisan test --filter=register` | Chỉ chạy test có tên chứa "register" |
| `php artisan test tests/Feature/Auth` | Chỉ chạy test trong 1 thư mục |
| `composer lint` | Pint tự sửa định dạng code toàn project |
| `composer test` | Chạy giống CI: kiểm tra định dạng (Pint) → kiểm tra kiểu (PHPStan) → test |

**Trước khi push:** chạy `composer lint` rồi `composer test`. Xanh hết mới push.

---

## 3. Cơ chế hoạt động

```
php artisan test
   ├─ 1. Đọc phpunit.xml → APP_ENV=testing, DB_DATABASE=bookstore_test, MAIL=array...
   ├─ 2. Tìm test trong tests/Feature và tests/Unit
   └─ 3. Với MỖI test:
          a. createApplication()  → khởi động Laravel + chốt an toàn (mục 5)
          b. RefreshDatabase      → chuẩn bị DB sạch
          c. Chạy code test       → giả lập request, không cần trình duyệt/Nginx
          d. Kiểm tra (assert)    → đúng: ✓ xanh, sai: ✗ đỏ
```

- **`RefreshDatabase`** (bật cho mọi test trong `tests/Pest.php`): ở test đầu tiên, chạy `migrate:fresh` một lần (xóa hết bảng rồi tạo lại từ migration). Mỗi test sau chạy trong một **transaction** rồi **rollback**, tức là hủy mọi thay đổi khi test xong. Nhờ vậy mỗi test đều bắt đầu với DB sạch.
- **Feature test** (`tests/Feature`): giả lập người dùng gửi request, đi qua route → middleware → controller → DB.
- **Unit test** (`tests/Unit`): kiểm tra một hàm/lớp riêng lẻ, không cần request.

---

## 4. Chốt an toàn trong `tests/TestCase.php`

Hàm `createApplication()` kiểm tra tên database ngay sau khi Laravel khởi động, **trước** khi `RefreshDatabase` xóa bảng. Chỉ cho phép chạy test trên `bookstore_test` (máy), `testing_db` (CI) hoặc `:memory:`. Gặp DB khác thì dừng ngay với lỗi:

```
Từ chối chạy test trên database [bookstore]. Chạy `php artisan config:clear` rồi thử lại.
```

Nguyên nhân hay gặp: đã chạy `php artisan config:cache`. Config được cache sẽ bỏ qua `phpunit.xml`. **Không chạy `config:cache` trên máy dev.**

> Không đặt chốt này trong `beforeRefreshingDatabase()`: trait `RefreshDatabase` có hàm cùng tên và sẽ ghi đè, khiến chốt không chạy (và còn gây lỗi "must be compatible").

---

## 5. CI trên GitHub

File `.github/workflows/tests.yml` chạy mỗi khi push lên `main` hoặc mở/cập nhật Pull Request:

1. Bật container MySQL 8.0 (DB `testing_db`) và chờ đến khi sẵn sàng (health check).
2. Cài PHP 8.3, Node 24.
3. `composer setup`: cài thư viện, tạo `.env`, migrate, build CSS/JS.
4. `composer ci:check`: Pint → PHPStan → test.

Biến môi trường trong `tests.yml` ghi đè `phpunit.xml`, nên CI dùng `testing_db` chứ không dùng `bookstore_test`. CI đỏ thì PR không được merge. Bấm vào tab **Actions** trên GitHub để xem log.

---

## 6. Viết test mới

Đặt file trong `tests/Feature/<Nhóm chức năng>/`, tên kết thúc bằng `Test.php`. Ví dụ `tests/Feature/Admin/AdminAccessTest.php` (dùng được sau khi task phân quyền tạo route `/admin`):

```php
<?php

use App\Models\User;

test('khách chưa đăng nhập vào /admin bị chuyển về trang login', function () {
    $this->get('/admin')->assertRedirect(route('login'));
});

test('customer vào /admin bị chặn 403', function () {
    $customer = User::factory()->create(); // tạo user giả trong bookstore_test

    $this->actingAs($customer)->get('/admin')->assertForbidden();
});
```

Nguyên tắc:
- Mỗi test kiểm tra **một hành vi**, tên test mô tả hành vi đó.
- Tạo dữ liệu bằng **factory** (`User::factory()->create()`), không phụ thuộc dữ liệu có sẵn trong DB.
- Với chức năng bảo mật (đăng nhập, phân quyền, đơn hàng của người khác), luôn có test cho **trường hợp bị chặn**, không chỉ trường hợp thành công.

---

## 7. Lỗi thường gặp

| Lỗi | Nguyên nhân | Cách sửa |
|---|---|---|
| `Unknown database 'bookstore_test'` | Chưa tạo DB test | Làm mục 2 |
| `Access denied for user 'bookstore'...` khi chạy test | Chưa GRANT quyền trên `bookstore_test` | Làm mục 2, bước 2 |
| `ERROR 1410: You are not allowed to create a user with GRANT` | Sai host trong lệnh GRANT (user không tồn tại với host đó) | Làm mục 2, bước 1 để xem đúng host |
| `Từ chối chạy test trên database [...]` | Config đã cache, bỏ qua `phpunit.xml` | `php artisan config:clear` |
| `composer test` đỏ ở bước `pint --test` | Code sai định dạng | `composer lint` rồi chạy lại |
| `composer test` đỏ ở bước `phpstan` | Lỗi kiểu dữ liệu | Đọc file/dòng PHPStan báo, sửa code |
| `Vite manifest not found` | Chưa build CSS/JS | `npm run build` |
| Máy chạy xanh, CI đỏ | Thường do quên commit file, hoặc chưa merge `main` mới nhất | `git status`, `git merge main` rồi chạy lại |
