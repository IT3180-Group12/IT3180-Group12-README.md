# Nghiêm Minh Khôi

Ghi chú cá nhân và liên kết Issue/PR. Theo mô tả: điều phối Sprint và backend. Phân công thực tế theo từng Issue.

---

## Nhật ký triển khai Sprint 1

### Task 1.4.1: Xây dựng CRUD Danh mục sản phẩm (SP-05, M13)
- **Nhánh làm việc**: `feature/1.4.1-category-crud`
- **Người thực hiện**: Nghiêm Minh Khôi
- **Mục tiêu**:
  - Xây dựng đầy đủ tính năng CRUD danh mục sách (Thêm mới, Sửa, Ẩn/Hiện, Xóa).
  - Nghiêm ngặt tuân thủ quy tắc nghiệp vụ **BR-09**:
    * Không cho phép xóa danh mục khi đang có sách liên kết (áp dụng cả tầng DB FK `restrictOnDelete`, tầng Policy/Request/Controller và giao diện UI).
    * Khi danh mục có sách, hiển thị cảnh báo và gợi ý chuyển sang trạng thái **Ẩn**.
    * Khi danh mục bị Ẩn, toàn bộ sách thuộc danh mục đó tự động ẩn khỏi phía khách hàng (`scopeVisibleToCustomers`).
  - Giao diện quản trị hiện đại, mượt mà với Livewire v4 và Flux UI.

- **Các thành phần đã triển khai**:
  1. **Database & Model**:
     - `database/migrations/2026_11_08_000002_create_categories_table.php`: bổ sung cột `is_active` (boolean, default true).
     - `app/Models/Category.php`: casts, quan hệ `hasMany(Book::class)`, `scopeActive()`, `canBeDeleted()`.
     - `app/Models/Book.php`: bổ sung `scopeVisibleToCustomers()` kết hợp trạng thái sách và danh mục.
     - `app/Models/User.php`: bổ sung helper `isAdmin()`.
     - `database/factories/CategoryFactory.php`: cập nhật factory và state `inactive()`.
  2. **Bảo mật & Phân quyền**:
     - `app/Http/Middleware/EnsureUserIsAdmin.php`: Chặn truy cập trái phép, chỉ cho phép admin (trả về 403 Forbidden nếu không đủ quyền).
     - `app/Policies/CategoryPolicy.php`: Kiểm soát quyền xem, thêm, sửa, xóa danh mục theo BR-09.
  3. **Backend & Form Requests**:
     - `app/Http/Requests/Admin/StoreCategoryRequest.php`: Validate tên bắt buộc, độ dài 2-255 ký tự, unique, tự sinh slug.
     - `app/Http/Requests/Admin/UpdateCategoryRequest.php`: Validate cập nhật, unique ignore id hiện tại.
     - `app/Http/Controllers/Admin/CategoryController.php`: RESTful controller xử lý cả web redirect lẫn JSON response, bắt lỗi BR-09 trả về HTTP 422.
  4. **Giao diện Quản trị Livewire (M13)**:
     - `app/Livewire/Admin/Categories/Index.php`: Component Livewire tương tác thời gian thực, tìm kiếm, lọc theo trạng thái, modal thêm mới, modal chỉnh sửa, chuyển đổi ẩn/hiện 1-click, modal cảnh báo BR-09 và modal xác nhận xóa an toàn.
     - `resources/views/livewire/admin/categories/index.blade.php`: Giao diện Flux UI / Tailwind CSS với thống kê số liệu, badge trực quan, callout giải thích BR-09.
     - `resources/views/layouts/app/sidebar.blade.php`: Tích hợp menu "Danh mục sách" cho Admin.
  5. **Kiểm thử tự động (Testing & CI)**:
     - `tests/Feature/Admin/CategoryManageTest.php`: 13 test cases bao phủ toàn bộ luồng (Auth/Role, validation, CRUD, toggle ẩn/hiện, chặn xóa BR-09 trực tiếp qua request và Livewire, scope khách hàng).
     - Kết quả kiểm thử: **42 passed (120 assertions)**, Pint 100% PSR-12, PHPStan 0 errors.
