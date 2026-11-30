# Theme "Đêm thư viện" — README.md

Tài liệu nhận diện của website **README.md** (Nhóm 12, IT3180): màu, chữ, logo, khoảng cách và cách áp vào code. Mọi giao diện mới nên dùng đúng các token dưới đây thay vì tự chọn mã màu.

Ý tưởng: nền navy như phòng đọc ban đêm, đỏ đô như gáy sách bọc da làm màu hành động, chữ màu giấy ngà. Một chút chất "code" (chữ mono, dấu `#`) chỉ xuất hiện ở logo, mã đơn hàng, ISBN. **Theme tối là mặc định**, theme sáng (giấy ngà, mực navy) dùng khi người đọc chọn.

## 1. Bảng màu

| Token | Tối (mặc định) | Sáng | Dùng cho |
|---|---|---|---|
| `paper` | `#0f1626` | `#f8f6f1` | Nền trang. Tối: navy đêm; Sáng: giấy ngà. |
| `surface` | `#18213a` | `#efece5` | Thẻ sách, ô tìm kiếm, khung giỏ hàng, nền form — đặt trên paper. |
| `line` | `#2c3757` | `#d6d0c4` | Đường kẻ chia khối, viền thẻ (trang trí). Viền ô nhập dùng ink-muted. |
| `ink` | `#ece6dc` | `#141c2e` | Chữ chính, tên sách. Đọc được trên paper, surface, brand-soft, navy-soft (≥ 11:1). |
| `ink-muted` | `#a7adbd` | `#4f5669` | Tác giả, mô tả phụ, nhãn form, viền ô nhập. Đọc được trên paper, surface, brand-soft, navy-soft (≥ 5.8:1). |
| `brand` | `#d67786` | `#8a1f33` | Đỏ đô — màu hành động. Nền nút chính (Thêm vào giỏ, Đặt hàng), nhãn "Mới", đuôi ".md" của logo. Là chữ: đọc được trên paper, surface (≥ 5.1:1). |
| `brand-hover` | `#e08a97` | `#6e1828` | Nút chính khi rê chuột / nhấn. |
| `brand-soft` | `#3a1a28` | `#f4e1e4` | Nền nhạt cho nhãn "Mới", mục được chọn trong bộ lọc. |
| `on-brand` | `#1a0f13` | `#ffffff` | Chữ và icon trên nền brand (≥ 6.1:1). Không dùng ink trên brand. |
| `navy` | `#8fa6d6` | `#1f3566` | Màu thứ hai: link, giá tiền, icon, dòng kẻ trong logo. Đọc được trên paper, surface, navy-soft (≥ 5.8:1). |
| `navy-soft` | `#1c2a4a` | `#e3e8f3` | Nền nhạt cho ô thông tin, chip danh mục, mục menu đang chọn. |
| `night` | `#0a0f1b` | `#0f1626` | Khối navy đậm ở cả hai theme: ô logo, dải footer, banner trang chủ. |
| `on-night` | `#ece6dc` | `#ece6dc` | Chữ trên nền night (≥ 14:1). |
| `success` | `#6fcf9f` | `#1f6b4a` | Còn hàng, đặt hàng thành công. Luôn kèm chữ. Đọc được trên paper, surface. |
| `warning` | `#e2b04e` | `#8a5a00` | Sắp hết hàng, số lượng bị điều chỉnh. Luôn kèm chữ. Đọc được trên paper, surface. |
| `danger` | `#f4a06e` | `#b93d0c` | Lỗi form, hết hàng, hủy đơn. Cố ý lệch sang cam để không lẫn với đỏ đô của nút; luôn kèm icon + chữ. Đọc được trên paper, surface. |
| `focus-ring` | = `navy` | = `navy` | Viền focus bàn phím: outline 2px, cách phần tử 2px |

### Quy tắc dùng màu

- **Một nút `brand` (đỏ đô) mỗi màn hình**, cho việc chính của trang: "Thêm vào giỏ" ở trang sách, "Đặt hàng" ở giỏ hàng. Nút phụ dùng viền `line` + chữ `ink`.
- Chữ trên nền `brand` luôn là `on-brand`. Ở theme tối đó là màu gần đen, **không phải trắng** (chữ trắng trên đỏ đô sáng không đủ tương phản).
- Giá tiền và link dùng `navy`, không dùng `brand`, để đỏ đô chỉ mang nghĩa "hành động".
- `danger` cố ý lệch sang cam để không lẫn với nút đỏ đô. Lỗi, hết hàng luôn có **icon + chữ**, không chỉ đổi màu.
- Tình trạng kho luôn có chữ: "Còn hàng", "Chỉ còn 3 cuốn", "Hết hàng".
- Mọi cặp chữ/nền ghi trong bảng đạt tối thiểu **4.5:1** ở cả hai theme (chuẩn WCAG AA). Không đặt chữ `danger` lên `brand-soft`.

## 2. Chữ

| Font | Dùng cho |
|---|---|
| **Be Vietnam Pro** (400, 500, 600, 700) | Toàn bộ giao diện. Hỗ trợ đầy đủ dấu tiếng Việt (Instrument Sans mặc định của starter kit thì không). |
| **JetBrains Mono** (500) | Đuôi ".md" của logo, mã đơn hàng `#DH-000123`, ISBN, số tồn kho ở trang admin |

| Bậc | Cỡ / dòng | Độ đậm | Dùng cho |
|---|---|---|---|
| `display` | 48 / 52px | 700 | Banner trang chủ |
| `h1` | 32 / 40px | 700 | Tên sách ở trang chi tiết |
| `h2` | 24 / 32px | 600 | Tiêu đề khối, giá ở trang chi tiết |
| `h3` | 18 / 26px | 600 | Tên sách trong thẻ |
| `body` | 16 / 26px | 400 | Nội dung |
| `small` | 14 / 22px | 400 | Tác giả, mô tả phụ |
| `caption` | 12 / 16px | 500 | Nhãn |
| `mono` | 14 / 22px | 500 | Mã đơn, ISBN |

Giá tiền thêm class `tabular-nums` để các chữ số thẳng cột.

## 3. Khoảng cách, bo góc, bóng

- Khoảng cách theo bước 4px: 4 · 8 · 16 · 24 · 32 · 48px (Tailwind: `1` · `2` · `4` · `6` · `8` · `12`).
- Bo góc: 6px cho ảnh bìa, ô nhập, nhãn (`rounded-md`) · 10px cho nút, thẻ (`rounded-[10px]`) · tròn hẳn cho ô tìm kiếm, chip lọc (`rounded-full`).
- Ưu tiên viền `line` hơn bóng đổ. Bóng nhẹ chỉ xuất hiện khi rê chuột lên thẻ sách.

## 4. Logo

Biểu tượng **"Kệ sách"** giấu số 12 của nhóm. Nhìn lướt là một kệ sách; nhìn kỹ đọc ra "12":
- **1** = cuốn sách đứng màu giấy ngà, góc trên bên trái gấp chéo như nét móc của số 1.
- **2** = dải ruy băng đỏ đô cong phía trên (đầu số 2) + cuốn sách navy nghiêng (nét chéo) + cuốn sách đỏ đô nằm ngang (chân số 2).
- Nền là ô vuông navy đêm, có vạch kệ mảnh bên dưới.

Logo ngang = biểu tượng + **README** (Be Vietnam Pro 700, màu `ink`) + **.md** (JetBrains Mono 500, màu `brand`).

| File (`public/images/`) | Dùng khi |
|---|---|
| `readme-mark.svg` | Biểu tượng chính có ô vuông navy: header, avatar, ảnh chia sẻ. Từ 32px trở lên |
| `readme-mark-small.svg` | Favicon 16–32px (bản rút gọn, bỏ chi tiết nhỏ) |
| `readme-mark-on-dark.svg` | Không ô vuông, đặt trên nền `night` hoặc ảnh tối |
| `readme-mark-on-light.svg` | Không ô vuông, đặt trên nền giấy ngà |
| `readme-wordmark.svg` | Logo ngang để in, đưa vào slide báo cáo |

Không xoay, kéo méo, đổi màu từng cuốn sách hay thêm bóng đổ. Không viết thêm chữ số "12" cạnh logo. Khoảng trống quanh logo tối thiểu 8px.

## 5. Giọng văn

- Ngắn, rõ, thân thiện; xưng "bạn".
- Động từ đứng đầu nút: "Thêm vào giỏ", "Đặt hàng", "Xem tất cả sách".
- Chơi chữ kiểu code chỉ ở tiêu đề phụ ("Đọc tôi trước", "Changelog: sách mới tuần này"), không dùng ở thông báo lỗi hay thanh toán.
- Thông báo lỗi nói điều cần làm: "Loại bìa này chỉ còn 3 cuốn. Số lượng đã được điều chỉnh."
- Không emoji, không "SALE SỐC", không chấm than liên tiếp.

## 6. Áp vào dự án Laravel

**1. Font**: trong `resources/views/partials/head.blade.php`, thêm trước dòng `@vite(...)`:

```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
```

**2. Màu và font cho Tailwind**: trong `resources/css/app.css`, sửa khối `@theme` (giá trị theme sáng) và thêm giá trị theme tối trong `.dark`:

```css
@theme {
    --font-sans: 'Be Vietnam Pro', ui-sans-serif, system-ui, sans-serif;
    --font-mono: 'JetBrains Mono', ui-monospace, monospace;

    --color-paper: #f8f6f1;
    --color-surface: #efece5;
    --color-line: #d6d0c4;
    --color-ink: #141c2e;
    --color-ink-muted: #4f5669;
    --color-brand: #8a1f33;
    --color-brand-hover: #6e1828;
    --color-brand-soft: #f4e1e4;
    --color-on-brand: #ffffff;
    --color-navy: #1f3566;
    --color-navy-soft: #e3e8f3;
    --color-night: #0f1626;
    --color-on-night: #ece6dc;
    --color-success: #1f6b4a;
    --color-warning: #8a5a00;
    --color-danger: #b93d0c;

    /* Flux (giao diện tài khoản, admin) dùng màu brand */
    --color-accent: var(--color-brand);
    --color-accent-content: var(--color-brand);
    --color-accent-foreground: var(--color-on-brand);
}

@layer theme {
    .dark {
        --color-paper: #0f1626;
        --color-surface: #18213a;
        --color-line: #2c3757;
        --color-ink: #ece6dc;
        --color-ink-muted: #a7adbd;
        --color-brand: #d67786;
        --color-brand-hover: #e08a97;
        --color-brand-soft: #3a1a28;
        --color-on-brand: #1a0f13;
        --color-navy: #8fa6d6;
        --color-navy-soft: #1c2a4a;
        --color-night: #0a0f1b;
        --color-on-night: #ece6dc;
        --color-success: #6fcf9f;
        --color-warning: #e2b04e;
        --color-danger: #f4a06e;
    }
}
```

Thay khối `.dark` cũ (3 dòng `--color-accent...`) bằng khối trên. Sau đó dùng class theo token: `bg-paper text-ink`, `bg-surface`, `border-line`, `text-ink-muted`, `text-navy`, `bg-brand text-on-brand hover:bg-brand-hover`. Màu tối đã khai báo trong `.dark`, nên **không cần viết thêm `dark:`** cho các class này.

Muốn theme tối là mặc định cho trang cửa hàng: thêm `class="dark"` vào thẻ `<html>` trong `resources/views/layouts/shop.blade.php`.

**3. Logo ngang trên header** (`resources/views/layouts/shop.blade.php`):

```blade
<a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="{{ config('app.name') }} — trang chủ">
    <img src="{{ asset('images/readme-mark.svg') }}" alt="" class="size-8">
    <span class="text-lg font-bold tracking-tight text-ink">README<span class="font-mono font-medium text-brand">.md</span></span>
</a>
```

**4. Favicon**: chép `readme-mark-small.svg` vào `public/` với tên `favicon.svg` (ghi đè file cũ), và chép `readme-mark.svg` vào `public/images/`. Xuất `favicon.ico` 32×32 từ `readme-mark-small.svg`, và `apple-touch-icon.png` 180×180 từ `readme-mark.svg`.

### Về dải màu `zinc`

Dải `--color-zinc-50` … `--color-zinc-950` trong `app.css` đã được đổi sang tông "ngà → navy" để các trang cũ (còn dùng class `zinc-*`) tự hợp với theme. **Code mới dùng token** (`bg-paper`, `bg-surface`, `text-ink`, `text-ink-muted`, `border-line`, `bg-brand`...), không dùng `zinc-*`, vì tên `zinc` không còn mô tả đúng màu thật.

## 7. Khả năng tiếp cận

- Chữ thường ≥ 4.5:1, chữ ≥ 24px và icon ≥ 3:1, ở cả hai theme.
- Focus bàn phím: `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy`. Không xóa outline.
- Ảnh bìa sách luôn có `alt` là tên sách.
