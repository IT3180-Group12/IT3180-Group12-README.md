
# Product Backlog – Website bán sách online README.md


| Hạng mục | Nội dung |
| --- | --- |
| Phiên bản | 1.0 – bản chốt (baseline), 08/11/2026 |
| Product Owner | Chủ shop; PM: Nghiêm Minh Khôi |
| Tài liệu gốc | SRS v1.0 (mã yêu cầu TK/SP/GH/DH/QT, BR, NFR) |
| Quy mô | 36 mục trong phạm vi (22 chức năng + 6 hạng mục nền tảng + 5 hạng mục chất lượng/triển khai + 3 mục kiểm thử) và 13 mục cho phiên bản sau |


## 1. Quy ước

ID trùng mã yêu cầu trong SRS để dùng làm tên Issue GitHub và nhánh feature/<ID>. Mục nền tảng dùng tiền tố TECH, chất lượng/triển khai dùng NF, kiểm thử dùng TEST, phiên bản sau dùng FUT.
Ưu tiên (MoSCoW): Must = bắt buộc cho luồng mua hàng và vận hành; Should = quan trọng nhưng không chặn luồng chính; Could = nên có; Won’t = không làm trong phiên bản này.
SP (story point): thang Fibonacci 1-2-3-5-8; là ước lượng sơ bộ cho nhóm mới học Laravel, sẽ chốt lại bằng Planning Poker ở buổi Sprint Planning. Mục > 8 SP phải tách nhỏ.
Thứ tự dòng trong mỗi bảng là thứ tự ưu tiên thực hiện. Tiêu chí chấp nhận đầy đủ xem trong SRS mục 4; cột “Điều kiện hoàn thành chính” chỉ nêu ý quan trọng nhất.

## 2. Tổng quan theo sprint


| Sprint | Thời gian | Mục tiêu | Tổng SP ước lượng |
| --- | --- | --- | --- |
| Sprint 1 | 27/10 – 10/11/2026 | Môi trường, thiết kế, tài khoản, quản lý và xem sách | 46 |
| Sprint 2 | 11/11 – 25/11/2026 | Quản lý loại bìa sách, giỏ hàng, thanh toán, đặt hàng, hủy đơn | 40 |
| Sprint 3 | 25/11 – 08/12/2026 | Endpoint quản trị, sản phẩm, đơn hàng, profile, kiểm thử, nghiệm thu | 50 |
| Tổng | 6 tuần |  | 136 |

**Lưu ý:** Kế hoạch sprint đã được chuẩn hóa theo Agile Plan final với tổng 136 SP (Sprint 1: 46 SP, Sprint 2: 40 SP, Sprint 3: 50 SP). TK-03 (Quên mật khẩu) được chuyển sang Won't (FUT-13). QT-05 được loại bỏ (dùng cấu hình tĩnh). Biến thể sản phẩm được xác định là Quản lý loại bìa sách (bìa mềm/bìa cứng, SP-07 ở Sprint 2). Bộ test case Sprint 1 (TEST-01) được đưa vào thực hiện ngay trong Sprint 1.

## 3. Backlog chi tiết


### 3.1 Epic E0 – Nền tảng và tài liệu (Sprint 1)


| ID | Mục | Ưu tiên | SP | Phụ trách | Điều kiện hoàn thành chính |
| --- | --- | --- | --- | --- | --- |
| TECH-01 | Chốt tài liệu SRS và Product Backlog (1.1.1) | Must | 3 | Nghiêm Minh Khôi | Tài liệu được nhóm review và chốt baseline |
| TECH-02 | Dựng LEMP Stack (Ubuntu, Nginx, MySQL, PHP) (1.1.2) | Must | 3 | Cả nhóm | Script kiểm tra chạy không lỗi 502; cả 8 máy chạy được |
| TECH-03 | Tổ chức kho Git chuẩn MVC, .gitignore, README (1.1.3) | Must | 2 | Lê Hải Bình | Nhánh làm việc + thư mục Users cho 8 thành viên |
| TECH-04 | Thiết kế ERD cho toàn hệ thống (1.2.1) | Must | 3 | Phạm Huy Bình | ERD làm chuẩn chung giữa Frontend và Backend |
| TECH-05 | Script khởi tạo CSDL MySQL + dữ liệu test (1.2.2) | Must | 3 | Trần Hữu Bảo | migrate:fresh --seed chạy sạch |
| TECH-06 | Thiết kế UI Mockup, HTML/CSS cơ sở (1.2.3) | Must | 2 | Phạm Vũ Trí Dũng | Tài nguyên tĩnh trong public; layout dùng chung |


### 3.2 Epic E1 – Tài khoản (Sprint 1)


| ID | User story | Ưu tiên | SP | Phụ trách | Điều kiện hoàn thành chính |
| --- | --- | --- | --- | --- | --- |
| TK-01 / TK-02 | Là người dùng, tôi muốn đăng ký, đăng nhập, đăng xuất (có ghi nhớ) để sử dụng tài khoản an toàn (1.3.1) | Must | 5 | Lê Hải Bình, Trần Hữu Bảo | Email trùng bị chặn; mật khẩu bcrypt; khóa 5 phút sau 5 lần sai (BR-13); ghi nhớ tối đa 30 ngày |
| TK-06 | Là hệ thống, tôi muốn kiểm soát phiên qua Session, phân quyền admin/visitor để chặn truy cập trái phép (1.3.2) | Must | 3 | Phạm Huy Bình | Ma trận vai trò × trang được test; /admin/* chỉ dành cho admin |
| TK-04 | Là khách hàng, tôi muốn cập nhật hồ sơ cá nhân và đổi mật khẩu để giữ thông tin chính xác (1.3.3) | Must | 3 | Nguyễn Duy Thắng | Sửa họ tên, SĐT; đổi mật khẩu yêu cầu mật khẩu hiện tại |
| TK-05 | Là khách hàng, tôi muốn quản lý sổ địa chỉ nhận hàng và đặt địa chỉ mặc định để đặt hàng nhanh (1.3.3) | Must | 3 | Nguyễn Duy Thắng | Tối đa 1 mặc định; không xem/sửa được địa chỉ người khác (BR-15) |


### 3.3 Epic E2 – Sách và Danh mục (Sprint 1)


| ID | User story | Ưu tiên | SP | Phụ trách | Điều kiện hoàn thành chính |
| --- | --- | --- | --- | --- | --- |
| SP-05 | Là Admin, tôi muốn CRUD Danh mục (thêm, sửa, ẩn/hiện danh mục hàng hóa) để tổ chức sách gọn gàng (1.4.1) | Must | 5 | Nghiêm Minh Khôi | Không xóa được danh mục đang có sách (BR-09); ràng buộc khóa ngoại chặt chẽ |
| SP-06 | Là Admin, tôi muốn CRUD Sản phẩm (thêm mới, sửa thông tin, upload ảnh, đổi trạng thái hiển thị, phân loại NXB, Thể loại) (1.4.2) | Must | 5 | Nguyễn Thanh Sang, Phạm Vũ Trí Dũng | Kiểm tra đầy đủ dữ liệu; ảnh ≤ 2 MB; cấu hình quyền ghi upload; không có nút xóa sách (BR-08) |
| SP-01..04 | Là khách, tôi muốn xem danh sách sách có phân trang/sắp xếp, tìm kiếm, lọc theo danh mục và xem chi tiết sản phẩm (1.4.3) | Must | 3 | Nguyễn Thanh Sang, Phạm Vũ Trí Dũng | 12 sách/trang; tìm kiếm; lọc danh mục; URL /books/{slug}; ảnh tối ưu |
| TEST-01 | Thiết kế & chạy bộ Test Cases cho CRUD 1 (Auth, Danh mục, Sản phẩm), họp Sprint 1 Review (1.4.4) | Must | 3 | Phan Hoàng Phúc Thái | Đảm bảo 100% chức năng CRUD có Test Cases; Demo sớm cho Client |


### 3.4 Epic E3 – Giỏ hàng và Đặt hàng (Sprint 2)


| ID | User story | Ưu tiên | SP | Phụ trách | Điều kiện hoàn thành chính |
| --- | --- | --- | --- | --- | --- |
| SP-07 | Là Admin & Khách, tôi muốn quản lý loại bìa sách (bìa mềm, bìa cứng) và kiểm tra tồn kho thời gian thực (2.1.1) | Must | 5 | Nguyễn Thanh Sang | Chọn loại bìa cập nhật giá và tồn kho; hết hàng thì không thêm được |
| GH-01 / GH-02 | Là khách, tôi muốn CRUD Giỏ hàng (thêm, sửa, xóa, đồng bộ Session/DB khi đăng nhập) (2.1.2) | Must | 5 | Nguyễn Thanh Sang, Lê Hải Bình | Không vượt tồn kho; gộp giỏ phiên vào tài khoản không làm mất hàng |
| GH-01 (UI) | Là khách, tôi muốn giao diện Giỏ hàng tương tác cập nhật mượt mà và Mini-cart trên menu (2.1.3) | Must | 3 | Phạm Huy Bình | Cập nhật số lượng tức thì; số lượng trên mini-cart luôn khớp giỏ |
| DH-02 | Là hệ thống, tôi muốn luồng Checkout dùng MySQL Transaction: lưu đơn, chi tiết và trừ tồn kho (2.2.1) | Must | 5 | Phan Hoàng Phúc Thái | Khóa bản ghi khi trừ kho; 2 khách mua cuốn cuối chỉ 1 thành công; rollback khi lỗi |
| DH-01 (Pay) | Là khách hàng, tôi muốn thanh toán khi nhận hàng (COD) hoặc chuyển khoản qua mã QR tĩnh (2.2.2) | Must | 5 | Lê Hải Bình, Trần Hữu Bảo | QR hiển thị nội dung là mã đơn; trang thành công hướng dẫn rõ ràng |
| DH-01 (UI) | Là khách hàng, tôi muốn trang Thanh toán (chọn địa chỉ, ghi chú) và trang Đặt hàng thành công (2.2.3) | Must | 5 | Nghiêm Minh Khôi | ≤ 3 thao tác từ giỏ hàng; địa chỉ mặc định chọn sẵn; phí ship hiển thị đúng |
| DH-03 | Là khách hàng, tôi muốn xem Lịch sử mua hàng, Tra cứu đơn và Theo dõi trạng thái đơn (2.3.1) | Must | 3 | Phạm Huy Bình | Chỉ thấy đơn của mình; snapshot tên sách, loại bìa, giá và địa chỉ đúng BR-06 |
| DH-04 | Là khách hàng, tôi muốn Hủy đơn hàng khi đang “Chờ xác nhận” và hoàn trả tồn kho (2.3.2) | Must | 4 | Cả nhóm | Hoàn đúng số lượng tồn kho trong transaction; không hủy được đơn trạng thái khác |
| TEST-02 | Cập nhật & chạy bộ Test Cases cho CRUD 2 (Giỏ hàng, Đặt hàng), Demo & Họp Sprint 2 Review (2.3.3) | Must | 5 | Lê Hải Bình | Đủ ca COD, QR, hủy đơn, hết hàng, đồng thời; đạt tiêu chí DoD Sprint 2 |


### 3.5 Epic E4 – Quản trị


| ID | User story / Mục | Ưu tiên | SP | Phụ trách | Điều kiện hoàn thành chính |
| --- | --- | --- | --- | --- | --- |
| QT-01..03 | Là Admin, tôi muốn endpoint quản trị: quản lý & cập nhật trạng thái đơn (BR-11), quản lý tồn kho & cảnh báo sắp hết (BR-17), dashboard doanh thu/bán chạy (BR-12) (3.1) | Must | 10 | Phạm Huy Bình | Chỉ chuyển trạng thái hợp lệ; nhập kho atomic; dashboard khớp số liệu tính tay; không lộ thông tin nhạy cảm |
| QT-04 | Là Admin, tôi muốn endpoint quản lý danh sách khách hàng và lịch sử mua hàng để theo dõi kinh doanh (3.3) | Could | 10 | Trần Hữu Bảo | Danh sách khách hàng kèm tổng chi tiêu; tuyệt đối không hiển thị mật khẩu hay mã băm |


### 3.6 Epic E5 – Chất lượng, kiểm thử và triển khai


| ID | Mục | Ưu tiên | SP | Phụ trách | Điều kiện hoàn thành chính |
| --- | --- | --- | --- | --- | --- |
| SP-01..04 / NF-01..04 | Endpoint hiển thị sản phẩm: hoàn thiện sắp xếp bán chạy thật, tối ưu SEO (URL thân thiện, sitemap, meta) và hiệu năng tải trang < 3s (3.2) | Must | 10 | Nghiêm Minh Khôi | Sitemap đầy đủ sách/danh mục; robots chặn /admin; ảnh nén chuẩn NFR-PERF-01/02; tải trang < 3s trên Fast 4G |
| TK-04..05 / NF-02 | Endpoint profile người dùng: hoàn thiện cập nhật hồ sơ, sổ địa chỉ và giao diện responsive trên mọi thiết bị và 4 trình duyệt (3.4) | Must | 10 | Phạm Vũ Trí Dũng | Hiển thị chuẩn tại 360px, 768px, 1280px trên Chrome, Edge, Firefox, Safari; không vỡ layout |
| TEST-03 / NF-03..06 | Kiểm thử toàn diện (bảo mật SQLi/XSS/CSRF, phân quyền), checklist triển khai LEMP (APP_DEBUG=false), biên bản nghiệm thu đồ án (3.5) | Must | 10 | Lê Hải Bình | Không còn lỗi bảo mật nghiêm trọng; ma trận truy vết 100% chức năng; nghiệm thu trọn luồng thành công |


### 3.7 Epic E6 – Phiên bản sau (Won’t/Could, chưa ước lượng)


| ID | Mục | Nguồn |
| --- | --- | --- |
| FUT-01 | Cổng thanh toán online (VNPay, MoMo…) | Ngoài phạm vi, mô tả mục 2.2 |
| FUT-02 | Kết nối API vận chuyển: tính phí, tạo vận đơn | Ngoài phạm vi |
| FUT-03 | Ứng dụng di động Android/iOS | Ngoài phạm vi |
| FUT-04 | Đánh giá, bình luận sách | Ngoài phạm vi |
| FUT-05 | Mã giảm giá | Ngoài phạm vi |
| FUT-06 | Chương trình khách hàng thân thiết | Ngoài phạm vi |
| FUT-07 | Marketplace nhiều người bán | Ngoài phạm vi |
| FUT-08 | Tự hủy đơn chuyển khoản quá hạn để nhả tồn kho | SRS A8 |
| FUT-09 | Xác minh email khi đăng ký và gửi email thông báo đơn hàng | SRS A13 |
| FUT-10 | Luồng trả hàng và hoàn tiền | SRS A9 |
| FUT-11 | Khóa/mở khóa tài khoản khách hàng | SRS QT-04 |
| FUT-12 | Nhật ký nhập kho chi tiết và báo cáo tồn kho | SRS QT-02 |
| FUT-13 | TK-03 Quên mật khẩu (gửi link đặt lại mật khẩu qua email) | Dời từ Sprint 1 theo Agile Plan final (Won't) |


## 4. Phụ thuộc chính giữa các mục


#### TECH-01 → mọi mục khác; TECH-04/TECH-05 (ERD, migration, seeder) → TK, SP, DH.
TK-06 → SP-05, SP-06, các mục QT, DH; TK-01/TK-02 → GH-01/GH-02, DH-01.
SP-06 → SP-07 (Loại bìa sách) → GH-01 (giỏ hàng gắn loại bìa).
SP-06 → SP-01..04, GH-01 (cần dữ liệu sách và tồn kho).
TK-04/TK-05, GH-01 → DH-01 → DH-02 → DH-03, DH-04 → QT-01 → QT-03.
DH-02 cung cấp dữ liệu thật cho sắp xếp 'bán chạy' (SP-01) và dashboard; trước đó dùng dữ liệu mẫu.


#### TK-06 → SP-05, SP-06, các mục QT, DH; TK-02 → GH-02, DH-01.


#### SP-06 → SP-01, SP-04, GH-01 (cần dữ liệu sách và tồn kho).


#### TK-04/TK-05, GH-01 → DH-01 → DH-02 → DH-03, DH-04 → QT-01 → QT-03.


#### DH-02 cung cấp dữ liệu thật cho sắp xếp “bán chạy” (SP-01) và dashboard; trước đó dùng dữ liệu mẫu.


## 5. Definition of Ready và Definition of Done

Definition of Ready (mục được đưa vào sprint): có user story và tiêu chí chấp nhận rõ (SRS mục 4); đã ước lượng SP ≤ 8; phụ thuộc đã rõ; có mockup nếu có giao diện; đã có người nhận.
Definition of Done (mục được xem là xong): mã đã merge vào main qua Pull Request có ít nhất 1 người review; test case đã chạy đạt; đáp ứng mọi tiêu chí chấp nhận và quy tắc BR/NFR liên quan; không còn lỗi nghiêm trọng mở; migration chạy được trên CSDL trống; Issue được đóng; đã demo ở Sprint Review.

## 6. Quản lý thay đổi backlog

Backlog được tinh chỉnh cuối mỗi sprint; mục mới phải có ID, ưu tiên và SP trước khi vào sprint.
Thay đổi phạm vi (thêm/bớt chức năng) do PM đề xuất và được Chủ shop/giảng viên đồng ý; đồng thời cập nhật SRS và đổi số phiên bản. Tiêu chí nghiệm thu yêu cầu 100% chức năng mục 4, nên việc cắt chức năng Should/Could chỉ là phương án dự phòng khi đã được đồng ý.
Thứ tự ưu tiên dự phòng nếu thiếu thời gian: QT-04 → SP-03 → GH-02 → QT-03.