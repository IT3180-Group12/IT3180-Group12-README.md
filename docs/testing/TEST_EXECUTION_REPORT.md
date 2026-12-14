# Báo cáo thực thi kiểm thử (Test Execution Report)

- **Requirement:** TEST-02, TEST-03 · **WBS:** 2.3.3, 3.6
- **Đối tượng:** toàn bộ bộ test tự động của dự án trên nhánh `main`.
- **Tài liệu liên quan:** [TEST_CASES_SPRINT2.md](TEST_CASES_SPRINT2.md) · [TEST_CASES_SPRINT3.md](TEST_CASES_SPRINT3.md) · [BUG_REPORT.md](BUG_REPORT.md) · [README.md](README.md) (hướng dẫn chạy test)

## 1. Thông tin lần chạy

| Mục | Giá trị |
|---|---|
| Commit | `fe8c8d1` trên `main` |
| Thời điểm | 14/12/2026, 10:57 (giờ Việt Nam) |
| Nơi chạy | GitHub Actions, workflow `.github/workflows/tests.yml` |
| Bằng chứng | [Run #49208924012](https://github.com/IT3180-Group12/IT3180-Group12-README.md/actions/runs/49208924012) |
| Môi trường | Ubuntu (runner GitHub), PHP 8.3, MySQL 8 (`testing_db`), Node 24 |
| Kết quả chung | **Thành công** |

## 2. Kết quả từng bước của pipeline

| Bước | Công cụ | Kết quả |
|---|---|---|
| Kiểm tra định dạng code | Laravel Pint | **PASS**: 147 file |
| Phân tích tĩnh | PHPStan (level 7) | **No errors**: 103 file |
| Build giao diện | Vite (`npm run build`) | **Thành công** |
| Test tự động | Pest | **306 passed, 4 skipped, 0 failed**, 1.994 assertion, 14,37 giây |

## 3. Kết quả theo module

| Module | File test | Số test | Kết quả |
|---|---|---|---|
| Quản trị: layout, phân quyền | `Admin/AdminLayoutTest`, `Admin/AdminPanelOnlyTest`, `Auth/AdminAccessTest` | 3 + 12 + 6 = 21 | Pass |
| Quản trị: đơn hàng (QT-01) | `Admin/AdminOrdersTest` | 13 | Pass |
| Quản trị: danh mục (SP-05) | `Admin/CategoryManageTest` | 25 | Pass |
| Quản trị: sách, loại bìa (SP-06/07) | `Admin/BookManageUiTest`, `BookManagementTest`, `BookCoverIntegrityTest` | 6 + 7 + 13 = 26 | Pass |
| Đăng nhập, đăng ký (TK-01/02) | `Auth/AuthenticationTest`, `Auth/RegistrationTest`, `Auth/PasswordConfirmationTest` | 10 + 5 + 1 = 16 | Pass |
| Quên mật khẩu (TK-03) | `Auth/PasswordResetTest` | 4 | **Skipped** (xem mục 4) |
| Tài khoản khách (TK-04/05, DH-03) | `Dashboard/*`, `DashboardTest` | 7 + 11 + 5 + 4 + 12 + 4 = 43 | Pass |
| Danh mục sách, đánh giá (SP-01..04) | `Books/BookCatalogTest`, `Books/BookRatingTest`, `Books/BookVariantSelectionTest` | 29 + 16 + 23 = 68 | Pass |
| Giỏ hàng (GH-01/02) | `Cart/*` | 7 + 7 + 2 + 6 + 4 = 26 | Pass |
| Thanh toán, đặt hàng, hủy đơn (DH-01/02/04) | `Checkout/CheckoutPageTest`, `Orders/*`, `Unit/Services/PaymentServiceTest` | 9 + 10 + 7 + 14 + 4 = 44 | Pass |
| Wishlist | `WishlistTest` | 5 | Pass |
| URL, đa ngôn ngữ | `LegacyUrlRedirectTest`, `LocaleSwitchTest`, `I18n/CheckoutFlowLocalizationTest` | 7 + 3 + 2 = 12 | Pass |
| Hạ tầng test | `TestDatabaseGuardTest`, `SeederTest`, `ExampleTest` (Feature + Unit) | 4 + 1 + 2 = 7 | Pass |
| **Tổng** | **39 file** | **310** | **306 pass, 4 skip** |

## 4. Test bị bỏ qua (skipped)

| Test | Lý do | Đánh giá |
|---|---|---|
| `Auth/PasswordResetTest` (4 test) | Tính năng quên mật khẩu đã **tắt** vì TK-03 là *Won't* (FUT-13). Test tự bỏ qua bằng `skipUnlessFortifyHas(Features::resetPasswords())`. | Đúng thiết kế. Khi bật lại tính năng ở phiên bản sau, 4 test này tự chạy lại. |

## 5. Số lượng test qua các mốc (kiểm thử hồi quy)

Mỗi PR đều chạy lại **toàn bộ** bộ test trên CI. PR chỉ được merge khi CI xanh, nên mọi chức năng cũ được kiểm tra lại mỗi lần có thay đổi.

| Mốc | Số test | Ghi chú |
|---|---|---|
| Kết thúc Sprint 1 → đầu Sprint 2 (30/11) | 138 | Sau khi gộp các PR #22–#25 |
| Xong 2.2.1 Đặt hàng (#29) | 153 | +14 test `PlaceOrderTest` |
| Xong 2.3.2 Hủy đơn (#30) | 173 | +10 test `CancelOrderTest` |
| Sửa lỗi 1.3.1 (#65, 13/12) | 255 | 251 pass, 4 skip |
| Trước #81 (13/12) | 297 | 293 pass, 4 skip |
| **Hiện tại (`fe8c8d1`, 14/12)** | **310** | 306 pass, 4 skip |

## 6. Kết luận

- **Toàn bộ 306 test tự động đạt**, không có test lỗi. Code đạt chuẩn định dạng (Pint) và không có lỗi phân tích tĩnh (PHPStan level 7).
- Bao phủ đủ các luồng chính: tài khoản, phân quyền, danh mục, sách, giỏ hàng, thanh toán COD/QR, đặt hàng, hủy đơn, quản trị đơn hàng, wishlist, đánh giá, đa ngôn ngữ.
- Các ca **chưa tự động hóa** cần kiểm thử thủ công (giao diện sáng/tối, responsive, CSRF, SQL injection, 2 admin thao tác đồng thời) được liệt kê trong [TEST_CASES_SPRINT3.md](TEST_CASES_SPRINT3.md), mục 6, 10, 12, 13.

## 7. Cách chạy lại

```bash
composer test                       # giống CI: Pint → PHPStan → Pest
php artisan test --parallel         # chạy nhanh hơn trên máy nhiều nhân (tùy chọn)
```

Xem lịch sử mọi lần chạy CI tại tab [Actions](https://github.com/IT3180-Group12/IT3180-Group12-README.md/actions) của repo.
