# Tài liệu dự án

Lưu một bản chính thức của từng tài liệu, đặt mã requirement và phiên bản khi cần. Không sao chép cùng một file vào 8 thư mục Users.

| Vùng | Tài liệu nên đặt |
|---|---|
| requirements/ | Mô tả dự án, SRS, backlog và các quyết định phạm vi |
| architecture/ | ERD nguồn và bản xuất, mô hình MVC, luồng đặt/hủy đơn |
| planning/ | Bản Agile Plan chính thức, rủi ro, phân công |
| testing/ | Test Cases theo TK/SP/GH/DH/QT, kết quả chạy với commit tham chiếu |
| reviews/ | Biên bản Sprint Review/Retrospective, quyết định kỹ thuật |

Nhóm tạo các folder này khi đưa tài liệu vào. Git không lưu folder rỗng; có thể thêm README giải thích nội dung. Với file Word/Excel, hạn chế nhiều người sửa cùng lúc vì khó merge; Issue/PR ghi rõ người phụ trách cập nhật bản chính.

Test Case nên có: ID, requirement, dữ liệu giả, bước chạy, kết quả mong đợi, kết quả thực tế, commit/môi trường đã chạy. Không ghi Pass nếu chưa thực hiện.
