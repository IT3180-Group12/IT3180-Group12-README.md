# Quy trình làm việc với Git

`main` là bản tích hợp chạy được để demo. Mỗi task trong Agile Plan có một Issue, một nhánh ngắn và một Pull Request. Nhóm 8 người có thể dùng quy trình này mà chưa cần nhánh `develop` hoặc nhánh lâu dài theo từng người.

## Từ nhận task đến PR

Ví dụ WBS 1.3.1, requirement TK-01:

```bash
git status
git switch main
git pull --ff-only origin main
git switch -c feature/1.3.1-tk01-register
```

Chỉ bắt đầu khi trạng thái làm việc rõ ràng; không đổi nhánh để bỏ mặc thay đổi chưa commit. Trong Issue ghi người làm, reviewer, requirement và Acceptance Criteria. Cùng task có nhiều người thì thống nhất ai sửa file nào và cách tích hợp.

Sau khi sửa code và kiểm tra:

```bash
git diff
git diff --check
git add app/Actions/Fortify/CreateNewUser.php
git diff --cached
git commit -m "feat(auth): validate registration input"
git push -u origin feature/1.3.1-tk01-register
```

Đường dẫn `git add` chỉ là ví dụ nếu starter kit có file đó và task sửa file đó. Stage **những file thực sự thuộc task**, có thể dùng `git add -p`; không chép một đường dẫn không tồn tại. Không đưa file cá nhân/secret vào PR.

Mở PR vào main, ghi `Closes #<Issue>`, kết quả test và ảnh demo nếu thay đổi UI. Có ít nhất 1 người khác review trước khi merge. Không xem việc tạo PR là hoàn thành task.

## Khi main có thay đổi trong lúc làm task

Commit phần đang làm nếu đã sẵn sàng, rồi trên nhánh feature:

```bash
git fetch origin
git merge origin/main
```

Nếu conflict: mở từng file, hiểu và chỉnh phần xung đột; chạy test/build lại; stage file đã xử lý và commit merge. Không chọn “Accept all” tùy tiện. Hướng dẫn này dùng merge để không phải force-push nhánh đã chia sẻ; nhóm có thể thống nhất rebase sau khi hiểu tác động.

## Reviewer cần xem gì

- Requirement và AC được đáp ứng bằng hành vi có thể kiểm tra.
- Đúng vị trí MVC; không query/write DB trong Blade.
- Auth/Policy ở server, dữ liệu client được validate; role không mass assign từ form đăng ký.
- Schema có migration mới hợp lý; không sửa/xóa migration mà nhóm đã chạy chung.
- Lock-file diff có chủ đích, không đổi versions do cài đặt tùy tiện.
- Không có `.env`, upload, dump DB, secret, code sao chép trong Users.
- Test lỗi/ngoại lệ quan trọng đã được chạy; test DB không chạm dữ liệu demo/production.
- Giao diện dùng token màu theme, không có màu tự chọn hay `dark:` cho màu ([quy ước](docs/design/conventions-ui-i18n.md)).
- Chữ hiển thị bọc `__()` và có bản dịch trong `lang/vi.json`; đã thử EN/VI.

Sau khi reviewer đồng ý, người được nhóm giao quyền merge dùng Squash and merge nếu nhóm chọn giữ lịch sử ngắn. Giữ quy ước này nhất quán. Các thành viên cập nhật main bằng `pull --ff-only`.

## Quy ước tên và commit

- Nhánh: `feature/<wbs>-<mo-ta>`, `fix/<wbs>-<loi>`, `docs/<wbs>-<tai-lieu>`.
- Không dấu, chữ thường, dùng dấu gạch nối. Đường dẫn file PHP giữ quy tắc class Laravel.
- Commit: `feat(auth): ...`, `fix(order): ...`, `docs(scm): ...`, `test(book): ...`, `chore(deps): ...`.
- Thay dependency mới phải có lý do, không tự nâng toàn bộ dependencies giữa Sprint.

## Definition of Done cho một task

Code và dữ liệu schema được review; AC được kiểm tra; không còn lỗi cản luồng chính; PR đã merge; hướng dẫn/tài liệu liên quan cập nhật; trên máy sạch có thể cài bằng README. Kết quả review và test lưu qua PR/biên bản, không chỉ đánh dấu Complete trong Excel.

Sử dụng nhãn Sprint trên Issue và tag phiên bản cho mốc demo sau khi kiểm tra. Không ghi đè tag đã phát hành; ghi nhận commit được demo.

## Repo private và branch protection

Nếu gói GitHub cho phép: yêu cầu PR, ít nhất một approval và resolve conversation trên main. Nếu private repo không có tính năng enforce, nhóm vẫn áp dụng review và chỉ người được giao merge thực hiện tích hợp; đây là quy ước quy trình chứ không phải bảo đảm kỹ thuật của GitHub.

Không thêm file CODEOWNERS với username đoán từ tên thành viên. Bổ sung username thật khi nhóm thống nhất người phụ trách review.
