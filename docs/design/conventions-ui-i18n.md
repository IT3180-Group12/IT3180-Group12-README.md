# Quy ước viết giao diện: theme và đa ngôn ngữ (i18n)

Áp dụng cho **mọi** view, component, controller và Livewire có chữ hoặc màu hiển thị cho người dùng. Viết lệch quy ước **không báo lỗi**, chỉ hiện sai màu hoặc không đổi được ngôn ngữ, nên rất dễ lọt qua review.

- Bảng màu, font, logo: [theme.md](theme.md)
- i18n (internationalization): chuẩn bị code để đổi được ngôn ngữ. Dự án hỗ trợ `vi` (mặc định) và `en`.

## A. Theme

### A1. Dùng class token, không dùng màu tự chọn

```blade
{{-- Sai --}}
<div class="bg-white text-gray-900 dark:bg-zinc-900 dark:text-white">
<button class="bg-blue-600 text-white">
<p style="color: #333">

{{-- Đúng --}}
<div class="bg-paper text-ink">
<button class="bg-brand text-on-brand hover:bg-brand-hover">
<p class="text-ink-muted">
```

| Dùng cho | Class |
|---|---|
| Nền trang / thẻ, ô nhập | `bg-paper` / `bg-surface` |
| Chữ chính / chữ phụ | `text-ink` / `text-ink-muted` |
| Viền, đường kẻ / viền ô nhập | `border-line` / `border-ink-muted` |
| Nút chính (đỏ đô) | `bg-brand text-on-brand hover:bg-brand-hover` |
| Nút phụ | `border border-line hover:bg-surface` |
| Giá tiền, link | `text-navy` |
| Thành công / cảnh báo / lỗi | `text-success` / `text-warning` / `text-danger` |
| Khối navy đậm (footer, banner) | `bg-night text-on-night` |

Không dùng: màu Tailwind mặc định (`blue-*`, `green-*`, `red-*`, `gray-*`...), mã màu cứng (`bg-[#...]`, `style="color: ..."`). Dải `zinc-*` đã được đổi màu chỉ để code cũ hợp tông; **code mới không dùng `zinc-*`**.

### A2. Không viết `dark:` cho màu

Token tự đổi giá trị khi bật theme tối. Viết `bg-paper dark:bg-zinc-900` là sai, vì phần `dark:` đè lên màu của theme.

### A3. Một nút đỏ đô mỗi màn hình

Chỉ việc chính của trang dùng `bg-brand` ("Thêm vào giỏ" ở trang sách, "Đặt hàng" ở giỏ hàng). Các nút khác là nút phụ.

### A4. Trạng thái luôn có chữ

"Hết hàng", "Đã hủy", lỗi form... phải có chữ, không chỉ đổi màu. Lỗi dùng `text-danger` (hơi cam) kèm chữ hoặc icon, để không lẫn với nút đỏ đô.

### A5. Dùng layout và component có sẵn

- Trang cửa hàng: `@extends('layouts.shop')`. Trang tài khoản/admin: `<x-layouts::app>`. Không tự viết `<html><head>` riêng, nếu không sẽ mất font, logo, header, footer và nút đổi ngôn ngữ.
- Trang tài khoản/admin ưu tiên component Flux (`<flux:button>`, `<flux:input>`...): chúng tự lấy màu brand.
- Logo: `<x-app-logo-icon class="size-8" />`, không chép file SVG.
- Thẻ sách: `<x-book-card :book="$book" />`.

## B. Đa ngôn ngữ

### B1. Mọi chữ hiển thị bọc `__()`, khóa là câu tiếng Anh

```blade
{{-- Sai: không đổi ngôn ngữ được --}}
<h1>Đơn hàng của bạn</h1>
<input placeholder="Nhập email">

{{-- Đúng --}}
<h1>{{ __('Your orders') }}</h1>
<input placeholder="{{ __('Enter your email') }}">
```

Gồm cả chữ trong `placeholder`, `aria-label`, `alt`, `title` và nội dung `confirm(...)`.

### B2. Thêm bản dịch vào `lang/vi.json` trong cùng PR

```json
    "Your orders": "Đơn hàng của bạn",
```

Khóa phải giống **từng ký tự** với chuỗi trong `__()`, kể cả dấu chấm và chữ hoa. Thiếu bản dịch thì trang tiếng Việt hiện chữ tiếng Anh.

### B3. Câu có tên hoặc số chèn vào: dùng chỗ trống `:tên`

```blade
{{-- Sai: thứ tự từ mỗi ngôn ngữ khác nhau --}}
{{ __('Remove') }} {{ $title }} {{ __('from cart') }}

{{-- Đúng --}}
{{ __('Remove :title from cart', ['title' => $title]) }}
```

```json
    "Remove :title from cart": "Xóa :title khỏi giỏ hàng",
```

### B4. Câu có số đếm: dùng `trans_choice`

```blade
{{ trans_choice(':count book|:count books', $count) }}
```

```json
    ":count book|:count books": ":count cuốn",
```

Tiếng Anh tự chọn "1 book" / "2 books". Tiếng Việt chỉ cần một dạng.

### B5. Thông báo trong PHP cũng dịch

Flash message, lỗi, chữ trả về từ controller, service, Livewire:

```php
return back()->with('status', __('Order :code has been cancelled.', ['code' => $order->code]));
```

### B6. Không dịch dữ liệu

Tên sách, tác giả, tên danh mục, địa chỉ khách nhập là dữ liệu trong database, giữ nguyên ở mọi ngôn ngữ. Chỉ dịch chữ của giao diện.

### B7. Kiểm tra `lang/vi.json` trước khi commit

Thừa hoặc thiếu một dấu phẩy là cả file lỗi, và Laravel **âm thầm bỏ qua toàn bộ bản dịch**: cả site thành tiếng Anh mà không báo lỗi.

```bash
php -r 'json_decode(file_get_contents("lang/vi.json")); echo json_last_error_msg(), PHP_EOL;'
```

Kết quả phải là `No error`.

### B8. Test viết theo tiếng Việt

Test chạy cố định `APP_LOCALE=vi` (khai báo trong `phpunit.xml`), nên `assertSee` dùng đúng câu tiếng Việt trong `vi.json`.

## C. Làm việc chung

### C1. Conflict ở `lang/vi.json`

Ai cũng thêm dòng vào file này nên hay conflict. Khi gặp: chọn **giữ cả hai phần**, kiểm tra dấu phẩy ở chỗ nối, rồi chạy lệnh kiểm tra ở B7.

### C2. Tự kiểm tra trước khi mở PR

- Bật theme tối (*Settings → Appearance → Dark*): chữ đọc được, không có khối trắng toát.
- Bấm **EN** rồi **VI** trên header: không còn chữ nào đứng yên.

### C3. Khi dùng AI để viết code

Thêm vào prompt:

> Dùng token màu trong `docs/design/theme.md`, không dùng màu Tailwind mặc định, không viết `dark:` cho màu. Bọc mọi chữ hiển thị bằng `__()` với khóa tiếng Anh và thêm bản dịch vào `lang/vi.json`.