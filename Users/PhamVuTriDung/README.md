# Phạm Vũ Trí Dũng

Ghi chú cá nhân và liên kết Issue/PR. Theo mô tả: UI/UX và nhiệm vụ backend. Phân công thực tế theo từng Issue.
# Báo cáo thực hiện Task 1.2.3 + 1.4.2: Thiết kế UI Mockup + CRUD Sản phẩm (Sách)

- **Người thực hiện:** Phạm Vũ Trí Dũng
- **Mã User Story:** SP-06 (Sprint 1)
- **Màn hình:** Quản lý sản phẩm (Sách)
- **Quy tắc nghiệp vụ:** BR-08 (Không dùng nút xóa cứng, dùng cơ chế ẩn/hiện is_active để dừng kinh doanh).

## 1. UI Mockup
**Home**
<img width="1440" height="3424" alt="Image" src="https://github.com/user-attachments/assets/0138ccb9-a210-41bc-aaea-9c42ef9b07de" />

**Auth**
<img width="1440" height="1024" alt="Image" src="https://github.com/user-attachments/assets/c934e860-ff39-442f-91dc-b04713bc28d9" />

<img width="1440" height="1024" alt="Image" src="https://github.com/user-attachments/assets/b73e5e74-3999-4416-a320-2092df62eb30" />


## 2. Chi tiết API đã phát triển
- `GET /api/books`: Xem danh sách có phân trang, hỗ trợ lọc theo `category_id`, `publisher`, `is_active`.
- `GET /api/books/{id}`: Xem chi tiết cuốn sách.
- `POST /api/books`: Thêm mới sách, tự sinh slug duy nhất, upload ảnh bìa (≤ 2MB) vào disk `public`.
- `POST /api/books/{id}`: Cập nhật thông tin, thay thế ảnh bìa cũ trong storage.
- `PATCH /api/books/{id}/status`: Bật/Tắt trạng thái hiển thị nhanh (BR-08).
- `DELETE /api/books/{id}`: Xóa sách và dọn dẹp file ảnh đính kèm.

## 3. Danh sách file thay đổi
- **Tạo mới:**
  - `app/Http/Controllers/BookController.php`
  - `tests/Feature/BookManagementTest.php`
- **Cập nhật:**
  - `routes/web.php` (Đăng ký nhóm route `/api/books`)
  - `bootstrap/app.php` (Cấu hình ngoại lệ CSRF cho prefix `api/*`)
  - `Users/PhamVuTriDung/README.md`

## 4. Kết quả kiểm thử tự động (Feature Testing)
- **Môi trường:** Local (Windows 11, PHP 8.2+, MySQL).
- **Bộ kiểm thử:** `tests/Feature/BookManagementTest.php`
- **Kết quả:** PASS (7/7 tests passed).