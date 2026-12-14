## 0. Tầm nhìn sản phẩm (Product Vision)

> **Đưa một shop sách nhỏ từ bán qua tin nhắn/fanpage lên website riêng: khách tự tìm và đặt sách dễ dàng, chủ shop quản lý đơn hàng và tồn kho chính xác ở một nơi.**

### 0.1 Tuyên bố tầm nhìn

**Dành cho** người đọc sách 18–40 tuổi trên toàn quốc và chủ shop sách quy mô nhỏ (~100 đầu sách),
**những người** đang mua bán qua tin nhắn Zalo/Facebook — phải hỏi từng cuốn còn hàng không, chốt đơn thủ công, dễ nhầm lẫn và khó theo dõi,
**README.md là** một website bán sách online gồm cửa hàng cho khách và trang quản trị cho chủ shop,
**giúp** khách tự xem, tìm, đặt sách và theo dõi đơn bất cứ lúc nào; giúp chủ shop quản lý sách, tồn kho và đơn hàng tập trung,
**khác với** việc bán qua mạng xã hội,
**sản phẩm của chúng tôi** kiểm tra tồn kho ngay khi đặt hàng, lưu lại thông tin đơn tại thời điểm mua, và hỗ trợ thanh toán COD hoặc chuyển khoản QR mà không cần nhắn tin qua lại.

### 0.2 Người dùng mục tiêu

| Nhóm | Nhu cầu chính | Sản phẩm đáp ứng bằng |
| --- | --- | --- |
| Khách hàng (18–40 tuổi) | Biết ngay sách còn hàng, giá bao nhiêu; đặt nhanh; biết đơn đang ở đâu | Danh mục, tìm kiếm, lọc (SP); giỏ hàng (GH); đặt hàng, theo dõi và hủy đơn (DH) |
| Chủ shop (Admin) | Không bán quá số sách đang có; xử lý đơn theo trình tự; nắm doanh thu | Quản lý sách, loại bìa, tồn kho, danh mục, đơn hàng, dashboard (QT, SP-05..07) |

### 0.3 Giá trị cốt lõi

| Giá trị | Thể hiện trong sản phẩm |
| --- | --- |
| Tồn kho luôn đúng | Trừ kho trong transaction khi đặt hàng, hoàn kho khi hủy; mọi thay đổi ghi lịch sử kho |
| Đơn hàng minh bạch | Mã đơn riêng (BR-10), trạng thái đi đúng trình tự (BR-11), thông tin đơn được lưu lại tại thời điểm đặt (BR-06) |
| Mua hàng ít bước | Giỏ hàng giữ được khi đăng nhập, đặt hàng một trang, chọn COD hoặc chuyển khoản QR |
| Quản trị tập trung | Một trang quản trị có sidebar cho sách, danh mục, đơn hàng và số liệu tổng quan |

### 0.4 Phạm vi phiên bản 1.0

- **Trong phạm vi:** như SRS mục 1.2 — xem/tìm/lọc sách, giỏ hàng, đặt hàng, theo dõi đơn, tài khoản khách, thanh toán COD và QR tĩnh, quản trị danh mục/sách/đơn/tồn kho, dashboard, giao diện responsive.
- **Không làm ở phiên bản này:** cổng thanh toán online, kết nối đơn vị vận chuyển, ứng dụng di động, mã giảm giá, khách hàng thân thiết, nhiều người bán (xem các mục FUT).

### 0.5 Tiêu chí thành công

Phiên bản 1.0 được coi là đạt tầm nhìn khi:

1. Khách hoàn thành trọn luồng **tìm sách → thêm giỏ → đặt hàng → xem đơn** mà không cần liên hệ shop.
2. Không có đơn nào làm tồn kho âm hoặc bán quá số lượng, kể cả khi nhiều khách cùng đặt (kiểm chứng bằng test đồng thời).
3. Chủ shop xử lý một đơn từ *Chờ xác nhận* đến *Hoàn thành* hoàn toàn trên trang quản trị.
4. Mọi chức năng Must trong Product Backlog đạt tiêu chí chấp nhận ở SRS mục 4 và có test case tương ứng.
