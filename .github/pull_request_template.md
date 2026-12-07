## Issue và yêu cầu

- Closes #<issue-number>
- WBS: <ví dụ 1.3.1>
- Requirement: <ví dụ TK-01>

## Thay đổi

Mô tả chức năng và lý do.

## Cách kiểm tra

Ghi lệnh đã chạy, dữ liệu thử và kết quả. Nếu chưa chạy, ghi rõ.

## Checklist

- [ ] Code đặt đúng vùng MVC, không chứa bản sao trong Users
- [ ] Kiểm tra dữ liệu đầu vào và quyền truy cập phía server
- [ ] Không có .env, mật khẩu, dữ liệu khách hàng hoặc file upload thật
- [ ] Migration/seed thay đổi được mô tả; không sửa migration đã dùng chung
- [ ] Có test/tiêu chí kiểm tra phù hợp requirement
- [ ] Cập nhật tài liệu nếu thay đổi cấu hình hoặc cách dùng

### Giao diện và ngôn ngữ (bỏ qua nếu PR không đụng giao diện)

Quy ước: [docs/design/conventions-ui-i18n.md](../docs/design/conventions-ui-i18n.md)

- [ ] Màu dùng token theme (`bg-paper`, `text-ink`, `bg-brand`...); không có màu Tailwind mặc định, mã màu cứng hay `dark:` cho màu
- [ ] Mỗi màn hình chỉ một nút chính đỏ đô; trạng thái/lỗi có chữ, không chỉ dựa vào màu
- [ ] Chữ hiển thị (cả `placeholder`, `aria-label`, `alt`, thông báo trong PHP) bọc `__()` với khóa tiếng Anh
- [ ] Đã thêm bản dịch vào `lang/vi.json` và kiểm tra file JSON hợp lệ
- [ ] Đã thử theme sáng/tối và bấm EN/VI trên các trang bị ảnh hưởng

## Ảnh hoặc video demo

Đính kèm nếu thay đổi giao diện, dùng dữ liệu giả.