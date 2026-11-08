# Căn cứ và tài liệu tham khảo

Kiểm tra ngày 08/11/2026. Các phiên bản cài thực tế cần được ghi lại bằng lock files sau bootstrap.

## Nguồn nhóm cung cấp

- `Mo-ta-du-an.docx`: mục 4 mã TK/SP/GH/DH/QT; mục 7 công nghệ và MVC; mục 8 dữ liệu; mục 9 quy trình Git/Agile; mục 10 tên đầy đủ 8 thành viên.
- `4 - Kế hoạch dự án theo nguyên tắc Agile.xlsx`, sheet `Agile Project Plan - BLANK`, E10:M10: WBS 1.1.3. M14 từng ghi `SourceCodes/public`. Quyết định mới nhất là Laravel ở gốc repo, web root chuyển thành `public/`; cần cập nhật đường dẫn tương ứng trong kế hoạch. File Excel gốc chưa được sửa.
- Các nguồn cũ của cuộc trao đổi chỉ là bối cảnh. Đề xuất lần này dựa vào hai file mới, không giả định cấu trúc PHP thuần của repo cũ vẫn là đích triển khai.

## Tài liệu chính thức

- [Laravel 13 Directory Structure](https://laravel.com/docs/13.x/structure): vị trí app, routes, resources, database và public.
- [Laravel 13 Starter Kits](https://laravel.com/docs/13.x/starter-kits): khởi tạo app Livewire và authentication tích hợp.
- [Laravel 13 composer.json](https://github.com/laravel/laravel/blob/13.x/composer.json): yêu cầu PHP và dependencies. Bộ mẫu hiện công bố PHP ^8.3.
- [Laravel Livewire Starter Kit](https://github.com/laravel/livewire-starter-kit): căn cứ bootstrap, giữ code sinh bởi starter kit. Khi tải phải xác nhận major Laravel và commit lock files.
- [Laravel 13 Deployment](https://laravel.com/docs/13.x/deployment): web root public, PHP-FPM và quyền ghi storage/bootstrap cache. File Nginx trong bộ mẫu là bản điều chỉnh cho đường dẫn dự án, không chép nguyên mẫu production.
- [Laravel Filesystem](https://laravel.com/docs/13.x/filesystem): disk public và storage link.
- [Laravel Authorization](https://laravel.com/docs/13.x/authorization): Policy/Gate và kiểm tra quyền server.
- [Git gitignore](https://git-scm.com/docs/gitignore): ignore chỉ ảnh hưởng file chưa được theo dõi; không tự xóa file đã commit.
- [Composer Basic Usage](https://getcomposer.org/doc/01-basic-usage.md): install theo composer.lock và commit lock cho application.
- [npm ci](https://docs.npmjs.com/cli/v11/commands/npm-ci): cài theo lock file, yêu cầu lock tồn tại và khớp package.json.
- [GitHub Protected Branches](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches): tính khả dụng phụ thuộc loại repo/gói GitHub.

Quy tắc thư mục docs/Users, tên nhánh, Node 24 và mức review trong hướng dẫn là đề xuất tổ chức của nhóm, không phải yêu cầu bắt buộc của Laravel.
