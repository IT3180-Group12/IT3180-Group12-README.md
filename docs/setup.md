# Quy trình tạo repo Book Store từ đầu

## 1. Quyết định cấu trúc

- Repository: `IT3180-Group12-BookStore`, thuộc tài khoản GitHub của Bình, Private.
- Laravel nằm ngay gốc repository: `artisan`, `composer.json`, `app/`, `resources/`, `routes/` nằm cùng cấp README.
- Một ứng dụng chung; tài liệu nằm trong `docs/`, cấu hình Nginx trong `infra/nginx/`.
- `Users/` là ghi chú của 8 thành viên. Code chính thức được chia qua nhánh/PR.
- Dùng Laravel 13, PHP 8.3, MySQL 8, Blade/Livewire/Tailwind; Session cho web, vai trò customer/admin.
- Chỉ một người bootstrap. Các thành viên còn lại clone bộ khung chung, không tự sinh 8 app.

## 2. Bình tạo repo private trên GitHub

GitHub → dấu + → New repository:

| Trường | Giá trị |
|---|---|
| Owner | Tài khoản của Bình |
| Repository name | IT3180-Group12-BookStore |
| Description | Website bán sách – IT3180 – Nhóm 12 |
| Visibility | Private |
| Add README | Không chọn |
| .gitignore | Không chọn |
| License | Chưa chọn |

Bấm Create repository. Remote rỗng đã được tạo: nhóm có thể bắt đầu tổ chức dự án. Bước này chưa cần PHP hay Laravel.

Ghi lại URL HTTPS thật. Các ví dụ dùng `OWNER`; thay bằng username của Bình. Không mặc định username từ một repository cũ.

## 3. Chuẩn bị Git và đăng nhập

Các lệnh Git dùng được trên macOS hoặc WSL/Ubuntu. Nếu dùng Windows, chạy lệnh PHP/Composer trong WSL2 Ubuntu theo môi trường nhóm.

```bash
git --version
gh --version
gh auth login --hostname github.com --git-protocol https --web
gh auth setup-git
gh auth status
```

Nếu chưa có GitHub CLI, cài từ https://cli.github.com/ rồi đăng nhập bằng tài khoản riêng. Làm theo mã xác nhận và trình duyệt của CLI. Không ghi token vào README hoặc URL remote.

## 4. Tạo bộ khung Laravel local

Luồng này **không clone remote rỗng trước**: Laravel installer cần tạo thư mục mới. Sau khi sinh app, ta nối thư mục đó với remote ở bước 8. Các thành viên khác sẽ clone sau.

Kiểm tra môi trường:

```bash
php -v
composer --version
node --version
npm --version
mysql --version
```

Thống nhất PHP 8.3, Composer 2, MySQL 8 và Node 24 LTS. Với Ubuntu 24.04 chưa có môi trường:

```bash
sudo apt update
sudo apt install git unzip curl nginx mysql-server composer php8.3-cli php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath
sudo service mysql start
sudo service php8.3-fpm start
sudo service nginx start
```

Node 24 theo https://nodejs.org/en/download. Trên macOS cài PHP/Composer/Node phù hợp theo hướng dẫn Laravel hoặc công cụ quản lý gói của máy; các lệnh apt/service chỉ dành cho Ubuntu. GitHub owner không bắt buộc dùng cùng hệ điều hành với các thành viên.

Từ thư mục chứa các dự án, chọn một tên local chưa tồn tại:

```bash
mkdir -p ~/Projects
cd ~/Projects
composer global require laravel/installer
export PATH="$(composer global config bin-dir --absolute):$PATH"
laravel new IT3180-Group12-BookStore
```

Không chạy lệnh cuối nếu thư mục tên đó đã có dữ liệu. Nếu đã lỡ clone remote rỗng thành thư mục đó, giữ nó riêng và chọn một thư mục mới để installer sinh app; không ghi đè hoặc xóa thư mục chưa kiểm tra.

Chọn trong installer:

- Starter kit **Livewire**.
- Xác thực tích hợp Laravel/Fortify, không chọn WorkOS.
- Không bật Teams.
- Database MySQL; bỏ qua chạy migration nếu database chưa sẵn sàng.
- PHPUnit để thống nhất kiểm thử.
- npm.
- Nếu hỏi khởi tạo Git, có thể chọn không; bước 8 sẽ tạo Git. Nếu installer đã tạo Git thì dùng lại.

```bash
cd IT3180-Group12-BookStore
php artisan --version
composer show laravel/framework
```

Xác nhận Laravel 13.x. Nếu sinh major khác, thống nhất lại thay vì âm thầm đổi công nghệ. Giữ code auth/config được starter kit sinh, không tạo User model hoặc auth routes trùng.

Nếu installer chưa cài frontend dependencies, chạy `npm install`. Tạo `.nvmrc` chứa một dòng `24`; ghi phiên bản npm của người bootstrap vào PR. Commit `composer.lock` và `package-lock.json`; không trộn npm/yarn/pnpm.

## 5. Chép bộ mẫu bổ sung

Đứng tại gốc Laravel vừa sinh. Giả sử ZIP đã giải nén thành `~/Downloads/bookstore-mvc-root-kit`:

```bash
cp -R ~/Downloads/bookstore-mvc-root-kit/repo-template/. .
ls -la
```

Thay đường dẫn theo nơi giải nén thật. Dấu `/.` giúp chép cả file ẩn. Bộ này chủ đích thay README và ignore mặc định bằng quy ước của nhóm, bổ sung .github/docs/infra/Users. Giữ các file `.gitignore` bên trong storage và bootstrap/cache do Laravel sinh.

Kiểm tra cùng một cấp có:

```text
.gitignore  README.md  CONTRIBUTING.md
artisan  composer.json  package.json
app/  bootstrap/  config/  database/
resources/  routes/  public/  storage/  tests/
.github/  docs/  infra/  Users/
```

Không tạo thêm thư mục bọc ứng dụng. Các Models/Controllers/Services nghiệp vụ chỉ thêm theo task, không tạo mọi class rỗng từ đầu. Nginx sau này trỏ vào `public/`.

Nếu starter kit sinh workflow trong `.github/workflows/`, kiểm tra từng workflow trước khi bật status check bắt buộc. Bộ này chưa chứng minh CI đã chạy.

## 6. Tạo database và cấu hình local

Trên Ubuntu:

```bash
sudo mysql
```

Trong MySQL, thay mật khẩu mẫu bằng mật khẩu riêng:

```sql
CREATE DATABASE bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bookstore'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_LOCAL_PASSWORD';
GRANT ALL PRIVILEGES ON bookstore.* TO 'bookstore'@'127.0.0.1';
-- Database riêng cho test: php artisan test sẽ xóa sạch DB này mỗi lần chạy
CREATE DATABASE bookstore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON bookstore_test.* TO 'bookstore'@'127.0.0.1';
EXIT;
```

Nếu user/database đã có, kiểm tra và tái sử dụng hoặc chọn tên khác; không drop dữ liệu. Trên macOS dùng tài khoản quản trị MySQL của máy thay vì mặc định sudo mysql.

Nếu app chưa có `.env`, copy `.env.example` thành `.env`. Nếu đã có thì sửa file hiện tại. Điền biến như README:

```dotenv
APP_NAME="Book Store"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=vi
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bookstore
DB_USERNAME=bookstore
DB_PASSWORD="MAT_KHAU_RIENG_CUA_MAY"
SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

Giữ APP_KEY do installer sinh. Chỉ dùng `php artisan key:generate` nếu APP_KEY còn trống hoặc trên bản clone mới, không thay key của môi trường đã có dữ liệu mã hóa.

Cập nhật `.env.example` cùng các tên biến/giá trị mặc định không nhạy cảm, nhưng APP_KEY và DB_PASSWORD phải trống. Không chép `.env` thật đè lên file mẫu.

```bash
php artisan config:clear
php artisan migrate
php artisan storage:link
npm run build
php artisan route:list
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

Mở http://localhost:8000, thử đăng ký/đăng nhập của starter kit. Đây là app khung, chưa phải các chức năng sách/giỏ/đơn của dự án. MAIL_MAILER=log không gửi email thật; chưa thể nghiệm thu email reset mật khẩu.

Test chạy trên MySQL, database `bookstore_test` (khai báo trong `phpunit.xml`, user/mật khẩu lấy từ `.env`). Mỗi lần chạy test, DB này bị xóa và tạo lại; dữ liệu trong `bookstore` không bị đụng tới. Không chạy `php artisan config:cache` trên máy dev: config đã cache sẽ bỏ qua `phpunit.xml` (`tests/TestCase.php` có chốt chặn và sẽ báo lỗi nếu gặp trường hợp này). Trên GitHub, CI dùng DB `testing_db` trong container MySQL riêng. Seeder admin/sách là task riêng, không có sẵn chỉ vì dùng starter kit.

## 7. Kiểm tra Git và secrets

Dừng server local bằng Ctrl+C khi cần. Vẫn đứng tại gốc repo:

```bash
git init
git branch -M main
git config user.name "Lê Hải Bình"
git config user.email "EMAIL_GITHUB_CUA_BINH"
git remote -v
```

`git init` tạo repo nếu chưa có hoặc dùng lại Git do installer tạo; các lệnh này chỉ áp dụng thư mục dự án vừa tạo. `branch -M main` thống nhất tên nhánh khởi tạo. Không chạy trên một repo phát triển khác.

```bash
git check-ignore -v --no-index .env vendor/autoload.php node_modules/example.js public/build/manifest.json
git check-ignore --no-index .env.example composer.lock package-lock.json
git status --short
git add .
git diff --cached --name-only
git diff --cached --stat
```

Lệnh ignore thứ nhất phải có output; lệnh thứ hai không được in tên file nào (exit code 1 là bình thường khi không có file bị ignore). Không có .env/vendor/node_modules/log/upload thật trong danh sách staged.

Không ignore toàn bộ database, mọi SQL hoặc mọi ảnh. Migration/seed sạch và ảnh demo có nguồn vẫn cần commit. Ignore không tự bỏ file đã được theo dõi; nếu secret đã push, cần đổi/thu hồi secret chứ không chỉ xóa file ở commit sau.

## 8. Push lần đầu lên repo của Bình

Dùng đúng remote private đã tạo ở bước 2:

```bash
git commit -m "chore(scm): initialize Book Store Laravel workspace"
git remote add origin https://github.com/OWNER/IT3180-Group12-BookStore.git
git push -u origin main
```

Thay OWNER bằng username thật. Nếu `git remote -v` đã có origin, kiểm tra nó trước, không add lặp. Không force-push để xử lý khác biệt lịch sử.

Tải lại trang GitHub: README, app, docs và Users xuất hiện; có nhãn Private; không có .env/vendor/node_modules. Nếu remote đã có commit vì đã chọn README trên web, không làm theo push rỗng này một cách máy móc: giữ bản local, fetch và tích hợp lịch sử sau khi kiểm tra.

## 9. Mời 7 thành viên

Repo GitHub → Settings → Access → Collaborators → Add people → username thật của từng thành viên → gửi lời mời.

Mỗi người phải Accept invitation bằng tài khoản của mình. Không chia sẻ tài khoản/token/mật khẩu của Bình. Sau khi nhận lời mời, các thành viên clone và push nhánh vào cùng repository.

Nhóm thống nhất Bình phụ trách tích hợp/merge sau review. Đây là quy ước nhóm; collaborator có quyền gì do GitHub cung cấp còn phụ thuộc loại repo/cấu hình. Nếu gói GitHub hỗ trợ bảo vệ main private, yêu cầu PR và ít nhất 1 approval. Nếu chưa hỗ trợ enforce, vẫn dùng PR/review và ghi nhận giới hạn đó.

## 10. Các thành viên clone

Mỗi người đăng nhập GitHub CLI trên máy của mình rồi chạy:

```bash
mkdir -p ~/Projects
cd ~/Projects
git clone https://github.com/OWNER/IT3180-Group12-BookStore.git
cd IT3180-Group12-BookStore
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Tạo database/user local theo mục 6, điền .env riêng rồi:

```bash
php artisan config:clear
php artisan migrate
php artisan storage:link
npm run build
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

Chỉ clone, không chạy laravel new trên bản clone. Sau này không dùng composer update như bước cài đặt thường ngày. Không gửi database local/.env của nhau lên Git.

## 11. Kiểm tra cộng tác bằng một PR nhỏ

Nhờ một thành viên clone thành công ghi kết quả cài đặt vào README của họ dưới Users, ví dụ:

```bash
git switch main
git pull --ff-only origin main
git switch -c docs/check-clone
```

Sau khi sửa file của đúng người đó:

```bash
git add Users/TenThanhVien/README.md
git commit -m "docs(scm): record clean clone setup"
git push -u origin docs/check-clone
```

Thay TenThanhVien bằng folder thật. Trên GitHub: Pull requests → New pull request → base main, compare docs/check-clone → Create pull request. Bình xem diff, hỏi/sửa nếu cần và merge sau khi đồng ý. Thành viên cập nhật:

```bash
git switch main
git pull --ff-only origin main
```

Các task chức năng dùng `feature/<wbs>-<mo-ta>`, một Issue/nhánh/PR, ít nhất 1 người khác review. Bình cũng dùng nhánh và nhờ người khác review khi tự làm chức năng. Không bắt đầu bằng 8 nhánh vĩnh viễn theo tên người.

## 12. Demo đúng LEMP trên Ubuntu/WSL

Có thể dùng clone demo riêng ở /var/www/book-store; alias local này không cần giống tên repo. Nếu đích đã có dữ liệu, kiểm tra trước, không clone đè.

```bash
sudo mkdir -p /var/www/book-store
sudo chown "$(id -un):www-data" /var/www/book-store
git clone https://github.com/OWNER/IT3180-Group12-BookStore.git /var/www/book-store
cd /var/www/book-store
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Điền DB, APP_URL=http://bookstore.local rồi migrate/build và cấp quyền ghi đúng chỗ:

```bash
php artisan config:clear
php artisan migrate
php artisan storage:link
npm run build
sudo chgrp -R www-data /var/www/book-store
sudo chmod 640 /var/www/book-store/.env
sudo find /var/www/book-store/storage /var/www/book-store/bootstrap/cache -type d -exec chmod 2775 {} \;
sudo find /var/www/book-store/storage /var/www/book-store/bootstrap/cache -type f -exec chmod 664 {} \;
```

Source cần quyền đọc cho PHP-FPM, storage/bootstrap cache cần ghi. Không dùng chmod 777 toàn repo. Với clone mặc định source thường là file 644/thư mục 755; nếu máy khác thì kiểm tra quyền đọc đường dẫn bằng namei.

```bash
sudo cp infra/nginx/bookstore.local.conf /etc/nginx/sites-available/bookstore.local
sudo ln -s /etc/nginx/sites-available/bookstore.local /etc/nginx/sites-enabled/bookstore.local
sudo nginx -t
sudo service php8.3-fpm restart
sudo service nginx reload
```

Không copy đè cấu hình đã có; kiểm tra/so sánh trước. Nếu symlink đã tồn tại, không tạo lại. Socket trong mẫu phải khớp /run/php của máy. Chỉ reload khi nginx -t thành công.

Thêm `127.0.0.1 bookstore.local` vào hosts của hệ điều hành chạy browser. Trên Windows: C:\Windows\System32\drivers\etc\hosts; Ubuntu/macOS: /etc/hosts. Nếu Windows không truy cập được WSL bằng localhost, kiểm tra localhost forwarding trước.

Nginx root phải là **/var/www/book-store/public**. Mẫu HTTP này dành cho demo local; khi đưa Internet phải có HTTPS và APP_DEBUG=false. Sau pull không tạo lại APP_KEY.

## 13. Điều kiện hoàn tất bootstrap

- Có một .git ở gốc; artisan và app nằm cùng cấp README.
- Hai máy khác nhau có thể clone, cài và chạy theo README.
- Lock files và migrations được commit, secrets/runtime/dependencies không được commit.
- Có đầy đủ 8 folder Users, không có bản sao ứng dụng trong đó.
- Một PR thử nghiệm đã được review/merge.
- Người phụ trách đã cập nhật đường dẫn kế hoạch sang cấu trúc ở gốc.
- Không coi việc bootstrap thành công là hoàn thành toàn bộ Sprint 1.

## 14. Lỗi thường gặp

| Lỗi | Hướng kiểm tra |
|---|---|
| artisan không tìm thấy | Đứng tại gốc repo, nơi có file artisan. |
| Composer báo PHP không phù hợp | Kiểm tra php -v, PATH và yêu cầu trong composer.lock. |
| vendor/autoload.php thiếu | Chạy composer install. |
| npm ci thiếu lock | Người bootstrap phải tạo và commit package-lock.json bằng npm install. |
| MySQL access denied | Thử mysql -h 127.0.0.1 -u bookstore -p bookstore, kiểm tra quyền/password. |
| Thiếu bảng sessions | Kiểm tra đúng DB rồi chạy migration. |
| Vite manifest missing | npm ci và npm run build; hoặc npm run dev khi phát triển. |
| 502 Bad Gateway | PHP-FPM có chạy không, socket có đúng không. |
| 403 / Permission denied | Quyền đọc public, quyền ghi storage/cache; không dùng chmod 777. |
| 419 khi submit | CSRF, Session, domain/APP_URL; không tắt CSRF. |
| Ảnh upload không hiện | storage:link và URL theo disk public. |
| Member thấy 404 ở repo | Đã đăng nhập đúng tài khoản và Accept invitation chưa. |
