# Tài liệu đặc tả yêu cầu phần mềm (SRS)


## Website bán sách online BookStore


| Hạng mục | Nội dung |
| --- | --- |
| Phiên bản | 1.4 – 19/12/2026 (bản chốt 1.0: 08/11/2026; xem Lịch sử thay đổi) |
| Dự án | Bài tập lớn môn Công nghệ phần mềm – phát triển theo Agile (Scrum) |
| Quản lý dự án | Nghiêm Minh Khôi |
| Nhóm | 8 thành viên; 6 tuần, 3 sprint (27/10/2026 – 08/12/2026) |
| Nguồn | Tài liệu mô tả dự án v1.0 (11/2026) |
| Tài liệu đi kèm | Product Backlog (tài liệu riêng), ERD, Agile Plan, bộ test case |
| Trạng thái | Đã chốt phạm vi và quy tắc. Các mục cần chủ shop/giảng viên xác nhận nằm ở Phụ lục A. |


## Lịch sử thay đổi

| Phiên bản | Ngày | Thay đổi | Người duyệt |
| --- | --- | --- | --- |
| 1.0 | 08/11/2026 | Bản chốt (baseline) | Nghiêm Minh Khôi |
| 1.3 | 14/12/2026 | QT-01: bỏ nút riêng “Xác nhận đã nhận chuyển khoản” và nhật ký đổi trạng thái khỏi phạm vi. Trạng thái thanh toán chuyển sang “Đã thanh toán” khi đơn “Hoàn thành” (cả COD và chuyển khoản). | Nghiêm Minh Khôi |
| 1.4 | 19/12/2026 | QT-01 (PR #90): bổ sung lại nút “Xác nhận đã nhận chuyển khoản” (cập nhật `payment_status = paid`, lưu `paid_at`) và bảng nhật ký trạng thái đơn `order_status_logs`. | Nghiêm Minh Khôi |

## 1. Giới thiệu


### 1.1 Mục đích

Tài liệu này đặc tả đầy đủ và kiểm chứng được các yêu cầu của website bán sách Book Store. Đây là căn cứ để nhóm phát triển lập trình, để QA viết test case, và để giảng viên/chủ shop nghiệm thu.

### 1.2 Phạm vi sản phẩm

BookStore thay thế cách bán hàng thủ công qua Zalo/Facebook bằng một website riêng cho khoảng 100 đầu sách, phục vụ người đọc 18–40 tuổi trên toàn quốc. Hệ thống gồm hai phần: website bán hàng cho khách và trang quản trị cho chủ shop.
Trong phạm vi: xem, tìm kiếm, lọc sách; giỏ hàng; đặt hàng; theo dõi đơn; tài khoản khách hàng; thanh toán COD và chuyển khoản qua mã QR tĩnh; quản trị danh mục, sách, đơn hàng, tồn kho, dashboard; giao diện responsive; SEO cơ bản; chạy trên LEMP stack.
Ngoài phạm vi (phiên bản này): cổng thanh toán online (VNPay, MoMo…); API đơn vị vận chuyển; ứng dụng di động; đánh giá/bình luận; mã giảm giá; khách hàng thân thiết; nhiều người bán. Các mục này được đưa vào Product Backlog cho phiên bản sau.

### 1.3 Thuật ngữ


| Thuật ngữ | Giải thích |
| --- | --- |
| COD | Thanh toán khi nhận hàng. |
| QR tĩnh | Mã QR cố định của shop; khách tự nhập số tiền và nội dung chuyển khoản. |
| Tồn kho | Số lượng sách còn có thể bán. |
| Transaction | Giao dịch CSDL: các thao tác trong đó hoặc thành công hết, hoặc không thay đổi gì. |
| Snapshot | Bản sao dữ liệu (tên sách, đơn giá, địa chỉ) lưu vào đơn tại thời điểm đặt. |
| Mini-cart | Giỏ hàng thu nhỏ trên thanh menu. |
| Slug | Chuỗi thân thiện trong URL, ví dụ /books/dac-nhan-tam. |
| MoSCoW | Phân loại ưu tiên: Must / Should / Could / Won't. |


### 1.4 Quy ước

Mã yêu cầu giữ nguyên theo tài liệu mô tả (TK, SP, GH, DH, QT) để đối chiếu với Agile Plan, Issue GitHub và test case. Mã quy tắc nghiệp vụ là BR-xx, yêu cầu phi chức năng là NFR-xx. Từ “phải” là bắt buộc, “nên” là khuyến nghị.

## 2. Mô tả tổng quan


### 2.1 Người dùng và quyền hạn


| Vai trò | Mô tả | Quyền chính |
| --- | --- | --- |
| Khách vãng lai | Người truy cập chưa đăng nhập | Xem, tìm kiếm, lọc sách; thêm vào giỏ; đăng ký; đăng nhập |
| Khách hàng | Người đã có tài khoản | Mọi quyền của khách vãng lai, cộng với: đặt hàng, quản lý hồ sơ và sổ địa chỉ, xem lịch sử đơn, hủy đơn đang “Chờ xác nhận” |
| Quản trị viên (Admin) | Chủ shop/nhân viên | Quản lý danh mục, sách, tồn kho, đơn hàng, khách hàng, cấu hình shop; xem dashboard; không xem được mật khẩu khách |


### 2.2 Môi trường và ràng buộc

Công nghệ: Ubuntu 24.04 (WSL2 khi phát triển), Nginx, MySQL 8, PHP 8.3, Laravel 13, Blade + Livewire, Tailwind CSS, mô hình MVC. Mã nguồn quản lý bằng Git/GitHub.
Ngân sách 0 đồng: chỉ dùng công cụ và dịch vụ miễn phí.
Thời gian 6 tuần; nhóm 8 người, nhiều thành viên chưa quen Laravel.
Giao diện và thông báo bằng tiếng Việt có dấu; tiền tệ VND.

### 2.3 Giả định và phụ thuộc

Chủ shop cung cấp dữ liệu khoảng 100 đầu sách (kèm ảnh bìa), mã QR chuyển khoản và mức phí vận chuyển. Trong lúc chờ, nhóm dùng dữ liệu mẫu.
Chức năng quên mật khẩu cần gửi email qua dịch vụ SMTP miễn phí (khi phát triển có thể dùng công cụ bắt email thử hoặc ghi log).
Tài khoản Admin đầu tiên được tạo bằng seeder, không có màn hình tự đăng ký Admin.
Hệ thống chỉ bán trong nước, một đơn vị tiền tệ, không xuất hóa đơn VAT.
Phiên bản này không xác minh email khi đăng ký và không gửi email thông báo đơn hàng.

## 3. Quy tắc nghiệp vụ và quyết định đã chốt


### 3.1 Quy tắc nghiệp vụ


| Mã | Quy tắc |
| --- | --- |
| BR-01 | Giá và mọi khoản tiền là số nguyên VND (không thập phân), hiển thị dạng 120.000 đ. |
| BR-02 | Email là duy nhất trong hệ thống, không phân biệt hoa/thường. |
| BR-03 | Mật khẩu tối thiểu 8 ký tự, lưu bằng bcrypt. |
| BR-04 | Số lượng mỗi dòng trong giỏ/đơn ≥ 1 và không vượt quá tồn kho hiện tại của sách đó. |
| BR-05 | Tồn kho bị trừ ngay khi tạo đơn (trạng thái “Chờ xác nhận”) và được hoàn lại khi đơn chuyển sang “Đã hủy” (do khách hoặc Admin). Tồn kho đã trừ không tự hết hạn. |
| BR-06 | Đơn lưu snapshot tên sách, đơn giá, thông tin người nhận; sửa giá hoặc địa chỉ sau này không làm đổi đơn cũ. |
| BR-07 | Tổng thanh toán = Σ(đơn giá × số lượng) + phí vận chuyển cố định (do Admin cấu hình, áp dụng cho mọi đơn). |
| BR-08 | Sách bị ẩn không hiển thị với khách và không mua được; sách không bị xóa cứng, chỉ ẩn. Nếu sách trong giỏ bị ẩn hoặc hết hàng, giỏ phải báo rõ và chặn thanh toán cho đến khi khách xử lý. |
| BR-09 | Danh mục chỉ xóa được khi không có sách nào thuộc về nó; nếu có sách thì chỉ được ẩn. Danh mục bị ẩn kéo theo các sách của nó không hiển thị với khách. |
| BR-10 | Mã đơn duy nhất, dạng BS + yyMMdd + số thứ tự 4 chữ số trong ngày (ví dụ BS2611080001), chỉ gồm chữ và số để dùng làm nội dung chuyển khoản. |
| BR-11 | Trạng thái đơn chỉ chuyển theo bảng ở mục 3.2; không nhảy cóc, không quay lui. |
| BR-12 | Doanh thu = tổng tiền hàng (không gồm phí vận chuyển) của các đơn “Hoàn thành”, tính theo ngày chuyển sang “Hoàn thành”. “Sách bán chạy” = tổng số lượng bán trong các đơn không ở trạng thái “Đã hủy”. |
| BR-13 | Đăng nhập sai 5 lần liên tiếp (theo email + địa chỉ IP) thì tạm khóa 5 phút. |
| BR-14 | Link đặt lại mật khẩu có hiệu lực 60 phút và dùng được một lần; thông báo luôn trung tính, không tiết lộ email có tồn tại hay không. |
| BR-15 | Mỗi khách có tối đa một địa chỉ mặc định; địa chỉ đầu tiên tự là mặc định; xóa địa chỉ mặc định thì địa chỉ tạo gần nhất còn lại trở thành mặc định. |
| BR-16 | Giỏ của khách vãng lai gắn với phiên trình duyệt; khi đăng nhập được gộp vào giỏ tài khoản (cùng sách thì cộng dồn số lượng, tối đa bằng tồn kho). |
| BR-17 | Sách có tồn kho ≤ ngưỡng “sắp hết” (mặc định 5, Admin cấu hình) bị cảnh báo; tồn kho = 0 hiển thị “Hết hàng” và không thêm vào giỏ được. |
| BR-18 | Danh sách sách phân trang 12 sách/trang. Tìm kiếm không phân biệt hoa/thường và nên bỏ qua dấu tiếng Việt (CSDL dùng utf8mb4_unicode_ci). |


### 3.2 Vòng đời đơn hàng


| Trạng thái | Ý nghĩa | Ai chuyển | Chuyển tiếp được sang | Tác động tồn kho |
| --- | --- | --- | --- | --- |
| Chờ xác nhận | Đơn vừa tạo | Hệ thống | Đã xác nhận, Đã hủy | Đã trừ khi tạo đơn |
| Đã xác nhận | Shop đã kiểm tra đơn (và đã nhận tiền nếu chuyển khoản) | Admin | Đang giao, Đã hủy | Giữ nguyên |
| Đang giao | Đã gửi cho đơn vị vận chuyển | Admin | Hoàn thành | Giữ nguyên |
| Hoàn thành | Khách đã nhận hàng | Admin | — | Giữ nguyên |
| Đã hủy | Khách (khi Chờ xác nhận) hoặc Admin (khi Chờ xác nhận/Đã xác nhận) hủy | Khách/Admin | — | Hoàn lại toàn bộ |

**Ghi chú:** với đơn COD, trạng thái thanh toán chuyển sang “Đã thanh toán” (kèm `paid_at`) khi đơn chuyển sang “Hoàn thành”. Với đơn chuyển khoản QR, Admin có nút “Xác nhận đã nhận chuyển khoản” để đánh dấu `paid` (lưu `paid_at`, idempotent) mà không tự đổi trạng thái giao hàng; nếu hoàn thành đơn khi chưa đánh dấu thì hệ thống cũng tự chuyển `paid`. Đơn đã thanh toán mà bị hủy thì chuyển sang “Đã hoàn tiền”, việc hoàn tiền thực hiện thủ công ngoài hệ thống. Đơn “Đang giao” không có luồng trả hàng trong phiên bản này.

## 4. Yêu cầu chức năng

Mỗi chức năng gồm: tác nhân, luồng chính, quy tắc/ngoại lệ và tiêu chí chấp nhận (để QA viết test case). Sprint lấy theo kế hoạch trong tài liệu mô tả; mức ưu tiên (MoSCoW) là đề xuất của nhóm biên soạn và cần chủ shop xác nhận; ước lượng chi tiết nằm ở Product Backlog.

### 4.1 Phân hệ Tài khoản


#### TK-01 Đăng ký (Sprint 1 - Must)

**Tác nhân:** Khách vãng lai.
**Luồng chính:** Nhập họ tên, email, mật khẩu, nhập lại mật khẩu → hệ thống kiểm tra → tạo tài khoản vai trò khách hàng → tự động đăng nhập và quay về trang trước đó (hoặc trang chủ).
**Quy tắc:** Họ tên 2–100 ký tự; email hợp lệ và chưa tồn tại (BR-02); mật khẩu theo BR-03 và phải khớp ô nhập lại. Lỗi hiện ngay cạnh từng ô bằng tiếng Việt.
**Chấp nhận:** Đăng ký hợp lệ tạo đúng 1 bản ghi users vai trò customer, mật khẩu trong CSDL không phải bản rõ. Email trùng (kể cả khác hoa/thường) bị từ chối kèm thông báo rõ ràng. Dữ liệu sai thì không tạo tài khoản.

#### TK-02 Đăng nhập / Đăng xuất (Sprint 1 - Must)

**Tác nhân:** Khách vãng lai (đăng nhập), người dùng đã đăng nhập (đăng xuất).
**Luồng chính:** Nhập email + mật khẩu (tùy chọn “Ghi nhớ đăng nhập”) → vào hệ thống. Khách hàng về trang trước đó/trang chủ; Admin về dashboard. Đăng xuất hủy phiên và gửi bằng phương thức POST có CSRF token.
**Quy tắc:** Sai email hoặc sai mật khẩu đều hiện cùng một thông báo chung. Sai 5 lần liên tiếp thì khóa tạm thời 5 phút và báo thời gian chờ (BR-13). “Ghi nhớ đăng nhập” giữ phiên tối đa 30 ngày.
**Chấp nhận:** Đăng nhập đúng vào được trang tương ứng vai trò. Lần sai thứ 5 kích hoạt khóa; trong thời gian khóa, kể cả nhập đúng mật khẩu cũng bị từ chối. Sau đăng xuất, nút Back không xem lại được trang cần đăng nhập.

#### TK-03 Quên mật khẩu (Không thuộc phiên bản này — Won't)

**Tác nhân:** Khách hàng (chưa đăng nhập được).
**Luồng chính:** Nhập email → hệ thống gửi link đặt lại mật khẩu → mở link, nhập mật khẩu mới + xác nhận → đăng nhập bằng mật khẩu mới.
**Quy tắc:** BR-14 (link 60 phút, dùng một lần, thông báo trung tính). Mật khẩu mới theo BR-03. Giới hạn tần suất yêu cầu gửi link (đề xuất 5 lần/giờ/IP).
**Chấp nhận:** Email có tài khoản và email không có tài khoản nhận cùng một thông báo trên màn hình. Link hết hạn hoặc đã dùng thì báo lỗi và cho yêu cầu lại. Mật khẩu cũ không còn đăng nhập được sau khi đổi. Ghi chú: Chức năng này được chuyển sang danh mục Won't theo Kế hoạch dự án Agile Plan final (xem Product Backlog mục FUT-13).

#### TK-04 Cập nhật hồ sơ (Sprint 1 - Should)

**Tác nhân:** Khách hàng.
**Luồng chính:** Sửa họ tên, số điện thoại; đổi mật khẩu (nhập mật khẩu hiện tại, mật khẩu mới, xác nhận).
**Quy tắc:** Số điện thoại Việt Nam 10 chữ số, bắt đầu bằng 0. Không cho đổi email trong phiên bản này. Đổi mật khẩu thành công thì các phiên đăng nhập khác bị đăng xuất (nên làm).
**Chấp nhận:** Dữ liệu hợp lệ được lưu và hiển thị lại đúng; mật khẩu hiện tại sai thì không đổi được; mật khẩu mới yếu hơn BR-03 bị từ chối.

#### TK-05 Sổ địa chỉ (Sprint 1 - Must)

**Tác nhân:** Khách hàng.
**Luồng chính:** Xem danh sách; thêm, sửa, xóa địa chỉ; đặt một địa chỉ làm mặc định.
**Trường dữ liệu:** Người nhận, số điện thoại, tỉnh/thành, quận/huyện, phường/xã, địa chỉ cụ thể (số nhà, đường). Các trường địa chỉ nhập tay dạng văn bản; riêng quận/huyện không bắt buộc (xem Phụ lục A, mục A5).
**Quy tắc:** BR-15. Khách chỉ thấy và sửa địa chỉ của chính mình. Xóa địa chỉ không ảnh hưởng đơn cũ (BR-06).
**Chấp nhận:** Luôn có tối đa một địa chỉ mặc định. Truy cập địa chỉ của người khác bằng cách đổi ID trên URL trả về lỗi 403/404.

#### TK-06 Phân quyền (Sprint 1 - Must)

**Tác nhân:** Hệ thống.
**Quy tắc:** Hai vai trò customer và admin lưu ở bảng users. Mọi đường dẫn /admin/* yêu cầu đăng nhập và vai trò admin. Người chưa đăng nhập được chuyển sang trang đăng nhập; khách hàng nhận lỗi 403. Dữ liệu riêng (đơn, địa chỉ, hồ sơ) kiểm tra quyền sở hữu ở phía server, không chỉ ẩn nút trên giao diện. Không có chức năng tự nâng quyền.
**Chấp nhận:** Có test cho từng cặp (vai trò × trang) gồm khách vãng lai, khách hàng, Admin; đều ra kết quả đúng mong đợi.

### 4.2 Phân hệ Sách và Danh mục


#### SP-01 Danh sách sách (Sprint 1 - Must)

**Tác nhân:** Tất cả.
**Luồng chính:** Hiển thị lưới sách (ảnh bìa, tên, tác giả, giá, tình trạng), 12 sách/trang (BR-18). Sắp xếp: mới nhất (mặc định), giá tăng, giá giảm, bán chạy (BR-12).
**Quy tắc:** Chỉ hiện sách đang hiển thị và thuộc danh mục đang hiển thị (BR-08, BR-09). Sách hết hàng vẫn hiện, gắn nhãn “Hết hàng”. Trạng thái trang, sắp xếp, bộ lọc nằm trên URL để chia sẻ được. Không có sách thì hiện thông báo thân thiện.
**Chấp nhận:** Thứ tự sắp xếp đúng với dữ liệu; chuyển trang không mất tham số sắp xếp/lọc. Sắp xếp “bán chạy” hoạt động với dữ liệu mẫu ngay từ Sprint 1 (xem A7).

#### SP-02 Tìm kiếm (Sprint 1 - Should)

**Tác nhân:** Tất cả.
**Luồng chính:** Ô tìm kiếm trên thanh menu; nhập từ khóa → danh sách kết quả theo tên sách, tác giả hoặc ISBN.
**Quy tắc:** Khớp một phần, không phân biệt hoa/thường (BR-18); ISBN nhập có hoặc không có dấu gạch ngang đều tìm được. Kết hợp được với sắp xếp và lọc. Từ khóa được truyền bằng tham số ràng buộc và được escape khi hiển thị (NFR-SEC).
**Chấp nhận:** Tìm “nguyen nhat anh” ra sách của tác giả có dấu; tìm một mã ISBN ra đúng một sách; từ khóa không có kết quả hiện thông báo “Không tìm thấy”.

#### SP-03 Lọc (Sprint 1 - Should)

**Tác nhân:** Tất cả.
**Luồng chính:** Lọc theo danh mục, khoảng giá (từ – đến), nhà xuất bản; có nút “Xóa bộ lọc”.
**Quy tắc:** Các điều kiện kết hợp theo AND và cộng với từ khóa tìm kiếm. Danh sách NXB lấy từ dữ liệu sách đang hiển thị (NXB là một cột văn bản trong bảng sách). Giá “từ” phải ≤ giá “đến”.
**Chấp nhận:** Mỗi tổ hợp lọc trả về đúng tập sách; số kết quả khớp số sách trong CSDL.

#### SP-04 Chi tiết sách (Sprint 1 - Must)

**Tác nhân:** Tất cả.
**Hiển thị:** Ảnh bìa, tên, tác giả, NXB, năm XB, số trang, bộ chọn loại bìa (bìa mềm / bìa cứng nếu có), ISBN, giá theo loại bìa, mô tả, tình trạng (“Còn hàng” / “Chỉ còn N cuốn” khi chạm ngưỡng BR-17 / “Hết hàng”), ô chọn số lượng và nút “Thêm vào giỏ” (vô hiệu khi hết hàng).
**Quy tắc:** Địa chỉ dạng /books/{slug}. Sách bị ẩn hoặc không tồn tại trả về trang 404. Mỗi sách có thẻ title và meta description riêng (NFR-SEO).
**Chấp nhận:** Mọi trường hiển thị khớp CSDL; không thể thêm vào giỏ sách đã hết hàng.

#### SP-05 Quản lý danh mục (Sprint 1 - Must)

**Tác nhân:** Admin.
**Luồng chính:** Xem danh sách; thêm; sửa; ẩn/hiện; xóa.
**Quy tắc:** Tên danh mục bắt buộc, không trùng; slug tự sinh và duy nhất. Xóa theo BR-09: hệ thống chặn và gợi ý chuyển sang “Ẩn” khi danh mục đang có sách.
**Chấp nhận:** Xóa danh mục có sách bị từ chối kể cả khi gọi trực tiếp bằng request; ẩn danh mục thì sách của nó biến mất khỏi phía khách.

#### SP-06 Quản lý sách (Sprint 1 - Must)

**Tác nhân:** Admin.
**Luồng chính:** Danh sách (có tìm theo tên, phân trang); thêm; sửa; ẩn/hiện; upload ảnh bìa; nhập số lượng tồn.
**Quy tắc dữ liệu:** Tên, tác giả, danh mục bắt buộc; giá là số nguyên > 0; tồn kho là số nguyên ≥ 0; ISBN (nếu có) 10 hoặc 13 chữ số và duy nhất; năm XB từ 1900 đến năm hiện tại; số trang > 0; loại bìa chọn trong danh sách (bìa mềm/bìa cứng). Ảnh bìa JPG/PNG/WEBP, tối đa 2 MB, hệ thống nén và đổi kích thước (NFR-PERF), lưu với tên ngẫu nhiên. Slug tự sinh, duy nhất. Không có chức năng xóa sách (BR-08).
**Chấp nhận:** File sai định dạng hoặc quá dung lượng bị từ chối; sách vừa thêm xuất hiện ngay ở phía khách khi ở trạng thái “hiện”; giá hoặc tên sửa sau đó không đổi các đơn cũ (BR-06).

#### SP-07 Quản lý biến thể loại bìa sách (Sprint 2 - Must)

**Tác nhân:** Admin (quản lý), Khách hàng (lựa chọn khi mua).
**Luồng chính:** Sách có thể có nhiều loại bìa (bìa mềm, bìa cứng). Admin quản lý các loại bìa, thiết lập giá và tồn kho riêng cho từng loại bìa của sách. Phía khách hàng, khi xem chi tiết sách, khách chọn loại bìa để hệ thống cập nhật đơn giá và kiểm tra tồn kho thời gian thực trước khi thêm vào giỏ hàng.
**Quy tắc:** Mỗi loại bìa có số lượng tồn kho riêng ≥ 0 và giá bán riêng > 0. Nếu sách có nhiều loại bìa, khách bắt buộc phải chọn loại bìa trước khi thêm vào giỏ. Hệ thống kiểm tra và trừ tồn kho chính xác theo loại bìa được chọn.
**Chấp nhận:** Chọn loại bìa khác nhau cập nhật đúng đơn giá và tồn kho; không thể đặt mua loại bìa đã hết hàng; giỏ hàng và đơn hàng lưu chính xác loại bìa đã chọn.

### 4.3 Phân hệ Giỏ hàng và Đặt hàng


#### GH-01 Giỏ hàng (Sprint 2 - Must)

**Tác nhân:** Tất cả.
**Luồng chính:** Thêm sách từ trang danh sách/chi tiết (theo loại bìa đã chọn); sửa số lượng; xóa dòng; xem tạm tính từng dòng và tổng. Mini-cart trên thanh menu hiện số mặt hàng và mở ra danh sách rút gọn.
**Quy tắc:** BR-04 (số lượng vượt tồn thì tự hạ về mức tối đa và báo cho khách). Giá luôn lấy theo giá hiện tại của sách. Sách bị ẩn hoặc hết hàng trong giỏ được đánh dấu và chặn thanh toán (BR-08). Giỏ trống hiện thông báo kèm liên kết quay lại mua sắm. Khách vãng lai dùng giỏ theo phiên; khách hàng dùng giỏ lưu ở CSDL. Mỗi dòng giỏ hàng gắn với một đầu sách và loại bìa cụ thể.
**Chấp nhận:** Không thể đặt số lượng > tồn kho hoặc < 1; tổng tiền cập nhật đúng sau mỗi thao tác; số trên mini-cart luôn khớp giỏ.

#### GH-02 Đồng bộ giỏ hàng (Sprint 2 - Should)

**Tác nhân:** Khách hàng.
**Luồng chính:** Khách vãng lai thêm sách vào giỏ → đăng nhập hoặc đăng ký → giỏ được gộp vào giỏ tài khoản theo BR-16; nếu bấm “Thanh toán” trước khi đăng nhập thì sau đăng nhập quay lại đúng trang thanh toán.
**Chấp nhận:** Không mất sản phẩm nào sau đăng nhập; sách trùng được cộng dồn nhưng không vượt tồn kho; giỏ của hai tài khoản khác nhau không lẫn vào nhau trên cùng một trình duyệt.

#### DH-01 Thanh toán (Checkout) (Sprint 2 - Must)

**Tác nhân:** Khách hàng đã đăng nhập.
**Luồng chính:** Từ giỏ hàng, bấm “Thanh toán” → trang thanh toán hiển thị địa chỉ nhận hàng (mặc định đã chọn sẵn), ô ghi chú, phương thức thanh toán (COD – mặc định, hoặc Chuyển khoản QR) và tóm tắt đơn gồm phí vận chuyển và tổng thanh toán → bấm “Đặt hàng”. Như vậy “tối đa 3 bước” được hiểu là 3 thao tác: bấm Thanh toán, hoàn thiện thông tin, bấm Đặt hàng.
**Quy tắc:** Giỏ không được trống và không chứa sách bị ẩn/hết hàng. Chưa có địa chỉ nào thì cho thêm địa chỉ ngay tại trang này (lưu vào sổ địa chỉ). Ghi chú tối đa 500 ký tự. Phí vận chuyển áp dụng mức cố định (mặc định 30.000 đ) được thiết lập trong cấu hình hệ thống.
**Chấp nhận:** Hoàn tất từ giỏ hàng trong ≤ 3 thao tác khi đã có địa chỉ mặc định; thiếu địa chỉ hoặc phương thức thì không đặt được và báo lỗi rõ ràng.

#### DH-02 Tạo đơn hàng (Sprint 2 - Must)

**Tác nhân:** Hệ thống.
**Luồng chính:** Khi khách bấm “Đặt hàng”, trong một transaction: khóa các dòng sách liên quan để kiểm tra tồn kho → nếu đủ thì tạo đơn (mã theo BR-10, trạng thái “Chờ xác nhận”, snapshot người nhận, phí ship, phương thức thanh toán, ghi chú), tạo chi tiết đơn (snapshot tên sách, loại bìa và đơn giá), trừ tồn kho → commit → xóa giỏ → chuyển sang trang đặt hàng thành công.
**Quy tắc:** Nếu bất kỳ sách nào không đủ tồn kho thì rollback toàn bộ, báo rõ sách nào thiếu và quay lại giỏ để chỉnh. Chống đặt trùng khi bấm nhiều lần hoặc tải lại trang. Với phương thức chuyển khoản, trang thành công hiển thị mã QR của shop, số tiền cần chuyển, và nội dung chuyển khoản là mã đơn; thông tin này cũng xem lại được trong chi tiết đơn khi đơn còn “Chờ xác nhận”.
**Chấp nhận:** Hai khách cùng đặt cuốn cuối cùng: đúng một đơn thành công, tồn kho không âm. Nếu tạo đơn lỗi giữa chừng thì CSDL không đổi (không có đơn dở, không trừ tồn kho). Tồn kho sau khi đặt = tồn kho trước − tổng số lượng đặt.

#### DH-03 Lịch sử đơn hàng (Sprint 2 - Must)

**Tác nhân:** Khách hàng.
**Luồng chính:** Danh sách đơn của mình (mới nhất trước, 10 đơn/trang) gồm mã đơn, ngày đặt, tổng tiền, trạng thái; xem chi tiết đơn: các sách (snapshot), địa chỉ nhận, phương thức thanh toán, ghi chú, phí ship, tổng, trạng thái hiện tại.
**Quy tắc:** Chỉ xem được đơn của chính mình; đơn người khác trả về 404 (NFR-SEC).
**Chấp nhận:** Dữ liệu trong chi tiết đơn không đổi dù sách hoặc địa chỉ gốc về sau bị sửa; trạng thái phản ánh đúng thao tác của Admin.

#### DH-04 Hủy đơn (Sprint 2 - Must)

**Tác nhân:** Khách hàng.
**Luồng chính:** Trong chi tiết đơn, nút “Hủy đơn” chỉ hiện khi đơn “Chờ xác nhận”; bấm → hộp thoại xác nhận → đơn chuyển “Đã hủy” và tồn kho được hoàn lại trong cùng một transaction.
**Quy tắc:** Nếu Admin vừa xác nhận đơn thì thao tác hủy bị từ chối kèm hướng dẫn liên hệ shop (kiểm tra trạng thái ngay trong transaction). Hủy hai lần không hoàn kho hai lần.
**Chấp nhận:** Sau hủy, tồn kho tăng đúng bằng số lượng của đơn; gọi trực tiếp request hủy với đơn ở trạng thái khác “Chờ xác nhận” hoặc đơn của người khác đều bị từ chối.

### 4.4 Phân hệ Quản trị


#### QT-01 Quản lý đơn hàng (Sprint 3 - Must)

**Tác nhân:** Admin.
**Luồng chính:** Danh sách đơn có lọc theo trạng thái và tìm theo mã đơn; xem chi tiết (khách, địa chỉ, sách, phương thức thanh toán, lịch sử kho và lịch sử trạng thái đơn); chuyển trạng thái theo bảng ở mục 3.2 (chỉ hiện các nút hợp lệ). Với đơn chuyển khoản QR chưa thanh toán và chưa hủy, có nút “Xác nhận đã nhận chuyển khoản” để đánh dấu đã thanh toán (`payment_status = paid`, lưu `paid_at`).
**Quy tắc:** BR-11. Admin hủy đơn (từ “Chờ xác nhận” hoặc “Đã xác nhận”) thì hoàn tồn kho (BR-05). Mọi lần đổi trạng thái (kể cả khách hủy) và xác nhận chuyển khoản được ghi vào bảng `order_status_logs` trong cùng transaction. Trạng thái thanh toán xử lý theo ghi chú mục 3.2.
**Chấp nhận:** Không thể chuyển sang trạng thái không hợp lệ kể cả khi gọi trực tiếp request; đơn hoàn thành không đổi được nữa; hủy đơn hoàn đúng tồn kho.

#### QT-02 Quản lý tồn kho (Sprint 3 - Must)

**Tác nhân:** Admin.
**Luồng chính:** Xem danh sách sách với số lượng tồn; lọc “Sắp hết” và “Hết hàng”; nhập thêm hàng bằng cách nhập số lượng cộng thêm; hiển thị cảnh báo sách sắp hết ở menu/dashboard.
**Quy tắc:** Số nhập thêm là số nguyên > 0; việc cộng tồn thực hiện nguyên tử trong CSDL để không mất số liệu khi có đơn đồng thời. Ngưỡng sắp hết theo BR-17. Nên ghi nhật ký nhập kho (không bắt buộc trong ERD).
**Chấp nhận:** Tồn kho sau nhập bằng tồn trước cộng số nhập; cảnh báo xuất hiện đúng với sách có tồn ≤ ngưỡng và biến mất khi nhập đủ.

#### QT-03 Dashboard (Sprint 3 - Should)

**Tác nhân:** Admin.
**Luồng chính:** Hiển thị doanh thu theo ngày (mặc định 30 ngày gần nhất) và theo tháng (mặc định 12 tháng gần nhất), số đơn theo từng trạng thái, và 10 sách bán chạy nhất; chọn được khoảng ngày.
**Quy tắc:** Cách tính theo BR-12. Thời gian theo múi giờ Việt Nam (UTC+7).
**Chấp nhận:** Số liệu khớp phép tính thủ công trên dữ liệu mẫu; đơn “Đã hủy” không làm tăng doanh thu hay thứ hạng bán chạy.

#### QT-04 Quản lý khách hàng (Sprint 3 - Could)

**Tác nhân:** Admin.
**Luồng chính:** Danh sách khách hàng (họ tên, email, số điện thoại, ngày đăng ký, số đơn, tổng đã mua) có tìm theo tên/email; xem chi tiết khách và lịch sử mua.
**Quy tắc:** Chỉ đọc; tuyệt đối không hiển thị mật khẩu hay mã băm. Không có chức năng khóa/sửa tài khoản khách trong phiên bản này.
**Chấp nhận:** Không có trường nào chứa mật khẩu trên giao diện lẫn dữ liệu trả về; khách hàng thường không truy cập được trang này.

## 5. Yêu cầu phi chức năng


| Mã | Nhóm | Yêu cầu (đo được) | Cách kiểm chứng |
| --- | --- | --- | --- |
| NFR-SEC-01 | Bảo mật | Mật khẩu mã hóa bcrypt; không bao giờ ghi log hay trả về mật khẩu. | Kiểm tra CSDL, rà soát code |
| NFR-SEC-02 | Bảo mật | Chống SQL Injection: mọi truy vấn dùng Eloquent/query builder có ràng buộc tham số, không nối chuỗi SQL từ dữ liệu người dùng. | Rà soát PR; thử payload SQLi ở ô tìm kiếm, lọc, đăng nhập |
| NFR-SEC-03 | Bảo mật | Chống XSS: dữ liệu xuất ra Blade dùng cú pháp escape {{ }}; mô tả sách không cho chèn HTML/script. | Thử payload <script> ở mọi ô nhập |
| NFR-SEC-04 | Bảo mật | Chống CSRF: mọi form POST/PUT/PATCH/DELETE (kể cả đăng xuất, hủy đơn) có CSRF token. | Gửi request thiếu token phải bị từ chối (419) |
| NFR-SEC-05 | Bảo mật | Kiểm tra quyền sở hữu: khách chỉ xem/sửa được đơn, địa chỉ, hồ sơ của mình (dùng Policy); trang quản trị yêu cầu vai trò admin. | Test phân quyền theo ma trận vai trò × trang; đổi ID trên URL |
| NFR-SEC-06 | Bảo mật | Không lưu thông tin thẻ/tài khoản ngân hàng của khách. Giới hạn tần suất đăng nhập và quên mật khẩu (BR-13). | Rà soát lược đồ CSDL |
| NFR-SEC-07 | Bảo mật | Khi triển khai: APP_DEBUG=false, APP_ENV=production; file .env không đưa lên Git. Upload kiểm tra loại và dung lượng, lưu tên ngẫu nhiên. | Danh sách kiểm tra triển khai; thử upload file .php đổi đuôi |
| NFR-PERF-01 | Hiệu năng | Trang danh sách và chi tiết sách tải xong dưới 3 giây trên mạng 4G (đo bằng Chrome DevTools, giới hạn mạng “Fast 4G”, xóa cache, với ~100 sách). | Đo 3 lần, lấy giá trị lớn nhất |
| NFR-PERF-02 | Hiệu năng | Ảnh bìa upload tối đa 2 MB; sau xử lý có cạnh dài ≤ 800 px và dung lượng nên ≤ 300 KB. Tránh truy vấn N+1 (dùng eager loading) ở trang danh sách. | Kiểm tra file sinh ra; bật query log |
| NFR-UI-01 | Giao diện | Responsive: hiển thị tốt ở 360 px (điện thoại), 768 px (máy tính bảng), ≥ 1280 px (máy tính); không cuộn ngang. Trang quản trị ưu tiên máy tính, vẫn dùng được trên máy tính bảng. | Kiểm thử bằng chế độ thiết bị của trình duyệt |
| NFR-UI-02 | Giao diện | Toàn bộ giao diện, thông báo lỗi bằng tiếng Việt có dấu; mã hóa UTF-8, CSDL utf8mb4. | Kiểm tra nhập/hiển thị ký tự có dấu |
| NFR-COMP-01 | Tương thích | Chạy đúng trên Chrome, Edge, Firefox, Safari bản mới (hai phiên bản chính gần nhất). | Test thủ công luồng mua hàng trên 4 trình duyệt |
| NFR-SEO-01 | SEO | URL thân thiện (/books/{slug}, /categories/{slug}); thẻ title (≤ 60 ký tự) và meta description (≤ 160 ký tự) riêng cho từng sách; có sitemap.xml liệt kê sách và danh mục đang hiển thị; robots.txt chặn /admin. | Xem mã nguồn trang; truy cập sitemap |
| NFR-USE-01 | Khả dụng | Đặt hàng tối đa 3 thao tác từ giỏ hàng (xem DH-01); thông báo lỗi nêu rõ nguyên nhân và cách khắc phục. | Duyệt theo kịch bản |
| NFR-REL-01 | Toàn vẹn dữ liệu | Tạo đơn, hủy đơn và đổi trạng thái có liên quan tồn kho chạy trong transaction; tồn kho không bao giờ âm. | Test song song/đồng thời |
| NFR-MNT-01 | Bảo trì | Mô hình MVC; thay đổi CSDL qua migration; Git: mỗi task một nhánh feature/<mã-task>, Pull Request cần ≥ 1 người review mới merge vào main; main luôn chạy được. Nên dùng chuẩn mã PSR-12 (Laravel Pint). | Rà soát lịch sử Git/PR |
| NFR-CAP-01 | Quy mô | Thiết kế cho ~100 đầu sách và vài chục người dùng đồng thời; không yêu cầu mở rộng quy mô. | — (giả định, xem A15) |
| NFR-DOC-01 | Tài liệu | Mỗi chức năng có ít nhất một test case; đủ tài liệu SRS, ERD, test case, biên bản sprint, hướng dẫn cài đặt. | Đối chiếu ma trận truy vết |


## 6. Giao diện người dùng

Danh sách màn hình để Dũng (UI/UX) làm mockup và để QA lập test case. Mẫu thiết kế cụ thể do mockup quyết định.

| Mã | Màn hình | Vai trò | Chức năng liên quan |
| --- | --- | --- | --- |
| M01 | Trang chủ (sách mới, bán chạy) | Tất cả | SP-01 |
| M02 | Danh sách sách + tìm kiếm + lọc | Tất cả | SP-01, SP-02, SP-03 |
| M03 | Chi tiết sách | Tất cả | SP-04, GH-01 |
| M04 | Giỏ hàng + mini-cart | Tất cả | GH-01, GH-02 |
| M05 | Đăng ký / Đăng nhập | Khách vãng lai | TK-01, TK-02 |
| M06 | Quên mật khẩu / Đặt lại mật khẩu | Khách vãng lai | TK-03 (Won't — Phiên bản sau) |
| M07 | Hồ sơ cá nhân + đổi mật khẩu | Khách hàng | TK-04 |
| M08 | Sổ địa chỉ | Khách hàng | TK-05 |
| M09 | Thanh toán | Khách hàng | DH-01 |
| M10 | Đặt hàng thành công (kèm QR nếu chuyển khoản) | Khách hàng | DH-02 |
| M11 | Lịch sử đơn + chi tiết đơn + hủy đơn | Khách hàng | DH-03, DH-04 |
| M12 | Dashboard | Admin | QT-03 |
| M13 | Quản lý danh mục | Admin | SP-05 |
| M14 | Quản lý sách (danh sách + form) | Admin | SP-06 |
| M15 | Quản lý đơn hàng (danh sách + chi tiết) | Admin | QT-01 |
| M16 | Quản lý tồn kho | Admin | QT-02 |
| M17 | Quản lý khách hàng | Admin | QT-04 |
| M19 | Trang lỗi 403 / 404 / 419 / 500 thân thiện | Tất cả | TK-06 |


## 7. Yêu cầu dữ liệu

Cột và khóa ngoại chi tiết nằm trong tài liệu ERD. SRS chốt các ràng buộc sau:
CSDL MySQL 8, engine InnoDB, bộ ký tự utf8mb4, collation utf8mb4_unicode_ci.
Các bảng: users, addresses, categories, books, book_covers (loại bìa sách: tên bìa, giá, tồn kho), carts, cart_items, orders, order_items, stock_movements (nhật ký kho), order_status_logs (nhật ký trạng thái đơn).
Duy nhất: users.email, categories.slug, books.slug, books.isbn (cho phép rỗng), orders.code.
Tiền lưu dạng số nguyên không âm (VND). Tồn kho là số nguyên không âm.
Khóa ngoại dùng chế độ RESTRICT (không xóa dây chuyền) với books→order_items và categories→books; order_items giữ book_id cùng snapshot tên và đơn giá.
orders giữ snapshot người nhận (tên, SĐT, địa chỉ), phí ship, phương thức thanh toán, trạng thái, ghi chú; không phụ thuộc vào bảng addresses sau khi tạo.
Dữ liệu ban đầu qua seeder: tài khoản Admin, danh mục, ~100 sách mẫu hoặc thật, cấu hình mặc định.

## 8. Tiêu chí nghiệm thu và truy vết


| Tiêu chí nghiệm thu (theo tài liệu mô tả) | Chứng minh bằng |
| --- | --- |
| 100% chức năng ở mục 4 hoạt động đúng mô tả, có test case | Toàn bộ chức năng trong phạm vi (TK-01..02, 04..06, SP-01..07, GH-01..02, DH-01..04, QT-01..04); ma trận truy vết yêu cầu → Issue → test case |
| Khách hoàn tất luồng đăng ký → tìm sách → giỏ hàng → đặt hàng → theo dõi đơn | Kịch bản end-to-end trên 2 trình duyệt, cả COD và chuyển khoản |
| Admin quản lý được sách, tồn kho, đơn hàng và xem dashboard | SP-05, SP-06, QT-01…QT-03 |
| Tồn kho luôn chính xác sau đặt và hủy đơn | BR-05, DH-02, DH-04, QT-01, NFR-REL-01; test đồng thời |
| Không có lỗi SQLi, XSS, CSRF, truy cập trái phép dữ liệu khách | NFR-SEC-01…07; báo cáo kiểm thử bảo mật ở Sprint 3 |
| Giao diện đúng trên điện thoại và máy tính | NFR-UI-01, NFR-COMP-01 |
| Đủ tài liệu và mã nguồn trên GitHub | NFR-DOC-01, NFR-MNT-01 |

Một yêu cầu được xem là hoàn thành khi: mã đã được review và merge vào main; có test case đã chạy đạt; đáp ứng mọi tiêu chí chấp nhận ở mục 4; không còn lỗi mức nghiêm trọng liên quan; và được demo tại Sprint Review.

## Phụ lục A. Vấn đề phát hiện trong tài liệu mô tả và quyết định đã chốt


| Mã | Vấn đề | Quyết định chốt | Cần ai xác nhận |
| --- | --- | --- | --- |
| A1 | Có “phí vận chuyển cố định do Admin cấu hình” nhưng không có chức năng cấu hình; giá trị chưa có. | Phí vận chuyển áp dụng mức cố định (mặc định 30.000 đ) cấu hình trong hệ thống, không cần màn hình cấu hình riêng. | Chủ shop |
| A2 | “QR tĩnh của shop” không nói lưu và thay đổi ở đâu. | Ảnh mã QR tĩnh của shop lưu cố định trong thư mục public của hệ thống (/images/qr-bank.png), hiển thị trực tiếp tại trang thanh toán thành công. | Chủ shop |
| A3 | Chưa nói tài khoản Admin đầu tiên được tạo thế nào. | Tạo bằng seeder; đổi mật khẩu ngay lần đầu; không có đăng ký Admin. | Nhóm |
| A4 | Quên mật khẩu cần gửi email nhưng ngân sách 0 đồng. | Dev: công cụ bắt email thử/ghi log. Demo: SMTP miễn phí (kiểm tra lại giới hạn và điều khoản trước khi dùng). | PM |
| A5 | Bảng địa chỉ có quận/huyện, trong khi cách chia đơn vị hành chính ở Việt Nam đã thay đổi gần đây. | Địa chỉ nhập tay dạng văn bản; quận/huyện không bắt buộc, không ràng buộc danh sách. | Chủ shop |
| A6 | “Bán chạy” và “doanh thu” chưa định nghĩa. | Theo BR-12. | Chủ shop |
| A7 | SP-01 (Sprint 1) có sắp xếp “bán chạy” nhưng đơn hàng mới có ở Sprint 2. | Tạo migration orders, order_items ngay Sprint 1 theo ERD; sắp xếp bán chạy truy vấn từ order_items, kiểm thử bằng dữ liệu mẫu. | Nhóm |
| A8 | Đơn chuyển khoản chưa thanh toán vẫn giữ tồn kho vô thời hạn. | Chấp nhận trong phiên bản này; Admin hủy thủ công. “Tự hủy đơn quá hạn” đưa vào backlog sau. | Giảng viên/Chủ shop |
| A9 | Hủy đơn sau khi đã nhận chuyển khoản và đơn “Đang giao” bị trả lại chưa có quy trình. | Hoàn tiền/nhận hàng trả xử lý ngoài hệ thống; ghi trong ghi chú đơn. | Chủ shop |
| A10 | Sách/danh mục bị ẩn khi đã nằm trong giỏ; xóa danh mục. | Theo BR-08, BR-09. | Nhóm |
| A11 | “Đặt hàng tối đa 3 bước” chưa định nghĩa bước. | 3 thao tác: Thanh toán → hoàn thiện thông tin → Đặt hàng (DH-01). | Nhóm |
| A12 | Chưa có số lần sai tối đa khi đăng nhập, ngưỡng sắp hết, cỡ trang, hạn link đặt lại mật khẩu. | Theo BR-13, BR-14, BR-17, BR-18. | Nhóm |
| A13 | Không có xác minh email, không có email thông báo đơn hàng. | Ngoài phạm vi phiên bản này; đưa vào backlog sau. | Giảng viên |
| A14 | Sprint 1 rất nặng (12 chức năng + SRS, ERD, mockup, dựng môi trường) khi nhiều người mới học Laravel; sprint kết thúc 10/11/2026. | Giữ nguyên phạm vi theo mô tả; nếu trễ, TK-03 và SP-03 được phép chuyển sang Sprint 2 vì không chặn luồng mua hàng. Quyết định ở Sprint Review. | PM |
| A15 | Chưa nói quy mô tải và nơi triển khai nghiệm thu. | Giả định ~100 sách, vài chục người dùng đồng thời; nghiệm thu chạy trên LEMP (WSL2 hoặc hosting miễn phí). | Giảng viên |


## Phụ lục B. Xác nhận tài liệu


| Vai trò | Họ tên | Trạng thái |
| --- | --- | --- |
| Chủ shop / Khách hàng | (chưa xác định) | Chờ xác nhận A5, A6, A8, A9 |
| Giảng viên hướng dẫn | TS. Bùi Thị Mai Anh TS. Vũ Thị Hương Giang | Chờ xác nhận A8, A13, A15 |
| Quản lý dự án | Nghiêm Minh Khôi | Chờ phê duyệt |
| Tác giả SRS | Nghiêm Minh Khôi | Chờ phê duyệt |
| QA | Lê Hải Bình | Chờ rà soát khả năng kiểm thử |