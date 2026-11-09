# Từ máy Mac chưa có PHP đến repo Book Store dùng chung

Hướng dẫn cho Bình, hiện có Git, GitHub Desktop và VS Code; chưa có PHP, Composer, Node/npm hay MySQL. Tất cả lệnh ở đây dành cho **macOS Terminal dùng zsh**. Không dùng apt, service hay đường dẫn PHP-FPM của Ubuntu trên Mac.

Luồng duy nhất: tạo GitHub private rỗng → Homebrew → PHP/Node/MySQL → Composer → Laravel → ghép cấu hình → chạy thử → GitHub Desktop push → mời thành viên.

Đây là hướng dẫn để Bình thực hiện, không phải các cài đặt đã được tác giả chạy trên máy Bình. Cấu trúc Laravel ở ngay gốc repo được giữ nguyên. Không cần mua công cụ hoặc dùng chung tài khoản.

## 0. Các công cụ làm gì

| Công cụ | Vai trò |
|---|---|
| Git | Lưu lịch sử và nhánh, máy đã có |
| GitHub Desktop | Đăng nhập, commit và push bằng giao diện, máy đã có |
| VS Code | Mở, sửa file dự án, máy đã có |
| Homebrew | Cài và quản lý phần mềm trên Mac |
| PHP 8.3 | Chạy code Laravel |
| Composer 2 | Cài Laravel và thư viện PHP |
| Node 24, npm | Build frontend Vite/Tailwind, npm đi kèm Node |
| MySQL 8.4 | CSDL local, thuộc họ MySQL 8; nhóm cần ghi rõ bản 8.4 trong tài liệu môi trường |

Chạy bằng php artisan serve trước. Nginx/PHP-FPM trên Linux dành cho bước triển khai LEMP, không cần tự cài thêm Nginx Mac để hoàn thành hướng dẫn này. Phát triển trên macOS không phải là đã kiểm chứng triển khai Linux.

Mỗi bước có lệnh kiểm tra. Chờ lệnh kết thúc và xuất hiện dấu nhắc trước khi sang bước tiếp. Nếu có lỗi, đọc bước tương ứng; không dán tiếp cả bài khi bước trước chưa thành công. Không gõ lại phần dấu nhắc Terminal như `%` hoặc `(base)`.

## 1. Tạo repo GitHub private ngay trước khi cài môi trường

Trình duyệt → GitHub đăng nhập → dấu + → New repository:

- Owner: tài khoản của Bình.
- Name: IT3180-Group12-BookStore.
- Private.
- Không chọn Add README, không thêm gitignore/license ở bước này.
- Create repository.

Ghi URL repo. Từ đây OWNER trong ví dụ là username thật của Bình. Remote này đang trống; **chưa clone** để installer tạo thư mục local mới.

Mở GitHub Desktop → Settings/Preferences → Accounts → Sign in GitHub.com, đăng nhập trên trình duyệt. Trong Git settings điền tên và email GitHub (hoặc noreply của GitHub). Mỗi thành viên dùng tài khoản riêng.

## 2. Mở Terminal và nhận biết máy

Command+Space → Terminal → Enter. Chạy:

```bash
sw_vers -productVersion
uname -m
git --version
```

`arm64` là Apple Silicon, `x86_64` thường là Intel hoặc Terminal chạy Rosetta. Nếu Mac Apple Silicon nhưng Terminal báo x86_64, kiểm tra tùy chọn Open using Rosetta của Terminal; nên dùng Terminal native để tránh cài lẫn hai Homebrew.

Tại thời điểm soạn hướng dẫn, Homebrew hỗ trợ chính thức tốt nhất Apple Silicon và macOS 15 trở lên; Intel/OS cũ có thể không có gói binary và cài lâu hoặc không được hỗ trợ. Nếu installer báo nền tảng không hỗ trợ, không đổi đường dẫn hệ thống để cố chạy. Xem https://docs.brew.sh/Installation.

Nếu có `(base)` như ảnh, đó là môi trường Conda đang kích hoạt. Nó không phải lỗi; để giảm trộn PATH, có thể chạy `conda deactivate` trong Terminal này trước khi cài. Không cần gỡ Conda.

## 3. Cài Homebrew

Kiểm tra trước:

```bash
brew --version
```

Nếu hiện Homebrew, bỏ qua lệnh cài. Nếu command not found, dùng lệnh chính thức từ https://brew.sh/:

```bash
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
```

Đọc thông tin installer. Khi hỏi Password, nhập mật khẩu đăng nhập Mac rồi Enter; Terminal không hiện dấu sao khi nhập là bình thường. Nếu hỏi xác nhận, làm theo prompt. Nếu yêu cầu Xcode Command Line Tools, để installer cài; không cần tải toàn bộ Xcode chỉ để có Git.

Sau khi cài, **chạy đúng các lệnh trong phần Next steps mà installer in ra** để thêm Homebrew vào PATH. Nó tự cho đường dẫn phù hợp máy. Apple Silicon thường là /opt/homebrew; Intel thường là /usr/local. Không sao chép đường dẫn của máy khác.

Đóng và mở lại Terminal, chạy:

```bash
brew --version
brew --prefix
```

Cả hai phải hoạt động trước bước sau. Không chạy `sudo brew install`.

## 4. Cài PHP, Node và MySQL

```bash
brew install php@8.3 node@24 mysql@8.4
```

Chờ tải xong. Gói versioned được chỉ rõ để tránh lệnh brew install mysql lấy major mới ngoài MySQL 8. npm được cài cùng Node. Không cài thêm PHP từ nguồn khác trong cùng hướng dẫn.

Thêm đường dẫn các gói vào terminal hiện tại:

```bash
export PATH="$(brew --prefix php@8.3)/bin:$(brew --prefix node@24)/bin:$(brew --prefix mysql@8.4)/bin:$HOME/.local/bin:$PATH"
```

PATH là danh sách thư mục để Terminal tìm lệnh. Để giữ cấu hình cho lần mở Terminal sau:

1. Chạy `touch ~/.zshrc` trong Terminal để bảo đảm file cấu hình có tồn tại.
2. Mở VS Code → File → Open File → Command+Shift+G → nhập `~/.zshrc` → mở file.
3. Giữ nguyên nội dung sẵn có, thêm đúng dòng export ở trên vào cuối file, bên dưới cấu hình Conda nếu có. Không thêm cùng dòng nhiều lần.
4. Command+S để lưu.
5. Terminal chạy `source ~/.zshrc` hoặc mở một cửa sổ mới.

Kiểm tra:

```bash
php -v
node -v
npm -v
mysql --version
```

Mong đợi PHP 8.3.x, Node v24.x, npm có version, MySQL 8.4.x. Nếu command not found thì kiểm tra brew install và PATH. Không chuyển bước khi chưa nhận đúng phiên bản. Có thể dùng `which php`, `which node`, `which mysql` để biết lệnh đang đến từ đâu.

## 5. Cài Composer từ nguồn chính thức

Hướng dẫn dùng installer chính thức và checksum mới nhất, không hard-code checksum sẽ hết hạn. Xem https://getcomposer.org/doc/faqs/how-to-install-composer-programmatically.md.

Tạo vùng tải riêng, không tải installer vào repository:

```bash
mkdir -p ~/Downloads/bookstore-tools
cd ~/Downloads/bookstore-tools
curl -fsSLo composer-setup.php https://getcomposer.org/installer
curl -fsSLo composer-installer.sig https://composer.github.io/installer.sig
mkdir -p ~/.local/bin
```

Nếu hai lệnh curl báo lỗi tải, dừng ở đây. Sau khi tải thành công, chạy **cả khối sau**:

```bash
php -r '$expected = trim(file_get_contents("composer-installer.sig")); if (!hash_equals($expected, hash_file("sha384", "composer-setup.php"))) { fwrite(STDERR, "Installer checksum mismatch\n"); exit(1); } echo "Installer verified\n";' && php composer-setup.php --install-dir="$HOME/.local/bin" --filename=composer
```

Phần `&&` chỉ cho chạy installer khi checksum đúng. Nếu báo mismatch, không chạy installer thủ công; tải lại từ nguồn chính thức hoặc kiểm tra kết nối.

Kiểm tra:

```bash
composer --version
composer diagnose
```

Mong đợi Composer 2.x. Composer diagnose có thể nhắc thiếu khóa GPG cho tự cập nhật; đọc từng mục, không đồng nhất mọi warning với việc cài thất bại. Nếu có lỗi PHP/HTTPS thì xử lý trước khi tải Laravel.

## 6. Bật MySQL và tạo database

Khởi động MySQL bằng Homebrew:

```bash
brew services start mysql@8.4
brew services list
```

Mong đợi mysql@8.4 ở trạng thái started. Đây là dịch vụ nền; không cần giữ một cửa sổ MySQL chạy liên tục. Homebrew mới cài mặc định root local chưa có mật khẩu; chạy cấu hình bảo mật:

```bash
mysql_secure_installation
```

Đọc từng prompt. Nếu hỏi mật khẩu root hiện tại của bản mới cài chưa đặt mật khẩu thì Enter; sau đó đặt mật khẩu root riêng và lưu trong password manager. Nếu hỏi xóa anonymous users, cấm root đăng nhập remote, xóa test database và nạp lại quyền thì chọn Yes cho máy local mới. Câu hỏi thực tế có thể khác theo bản MySQL. Không nhập mật khẩu mẫu trong tài liệu thành mật khẩu thật.

Đăng nhập tài khoản quản trị:

```bash
mysql -u root -p
```

Nhập mật khẩu root vừa đặt. Khi thấy dấu nhắc `mysql>`, nhập SQL. **Thay CHANGE_ME_LOCAL_PASSWORD trước khi chạy** bằng mật khẩu riêng cho app; tránh dấu nháy đơn trong mật khẩu để không gây lỗi cú pháp ví dụ:

```sql
CREATE DATABASE bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bookstore'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_LOCAL_PASSWORD';
GRANT ALL PRIVILEGES ON bookstore.* TO 'bookstore'@'127.0.0.1';
-- Database riêng cho test: php artisan test sẽ xóa sạch DB này mỗi lần chạy
CREATE DATABASE bookstore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON bookstore_test.* TO 'bookstore'@'127.0.0.1';
EXIT;
```

Ứng dụng dùng user bookstore, không dùng root. User này chỉ được cấp quyền trên database bookstore. Nếu thông báo đã tồn tại thì kiểm tra/tái sử dụng đúng thông tin, không drop database để né lỗi.

Kiểm tra tài khoản app:

```bash
mysql -h 127.0.0.1 -u bookstore -p bookstore
```

Nhập mật khẩu user bookstore (khác với root), vào được thì chạy `EXIT;` để trở về Terminal. Nhận biết prompt: SQL chạy ở mysql>, lệnh Git/PHP chạy ở Terminal thường.

## 7. Cài Laravel installer và sinh ứng dụng

```bash
composer global require laravel/installer
export PATH="$(composer global config bin-dir --absolute):$PATH"
laravel --version
```

Thêm dòng export thứ hai ở trên vào cuối ~/.zshrc như bước 4 để lần mở terminal sau vẫn tìm thấy Laravel; giữ dòng PATH PHP/Node/MySQL ở trước dòng này.

Tạo ứng dụng ở thư mục mới:

```bash
mkdir -p ~/Projects
cd ~/Projects
laravel new IT3180-Group12-BookStore
```

Nếu thư mục tên đó đã tồn tại, không xóa hoặc ghi đè. Chọn một tên local khác hoặc kiểm tra nó trước. Repo GitHub ở bước 1 vẫn rỗng; chưa cần clone vì installer đang tạo app local.

Trong installer chọn:

- Livewire starter kit.
- Xác thực Laravel/Fortify, không chọn WorkOS.
- Không Teams.
- PHPUnit.
- MySQL.
- npm.
- Không chạy migration ngay nếu chưa điền .env đúng. Nếu installer tự thử migration và lỗi vì database mặc định, kiểm tra app đã tạo rồi sửa .env ở bước 9, không chạy laravel new đè lại.
- Nếu hỏi Git có thể chọn No; ta sẽ khởi tạo ở bước 11. Nếu installer đã tạo Git, dùng lại.

```bash
cd ~/Projects/IT3180-Group12-BookStore
php artisan --version
composer show laravel/framework
```

Xác nhận Laravel 13.x. Các lệnh tiếp theo liên quan app chạy ngay ở đây, nơi có artisan/composer.json. Composer tải Laravel và thư viện, không cần tìm file Laravel để tải thủ công.

## 8. Ghép bộ cấu hình MVC của nhóm

Tải BookStore-MVC-MacOS-Kit.zip, giải nén bằng Finder; giả sử nó tạo folder ~/Downloads/bookstore-mvc-root-kit. Đứng ở gốc app mới:

```bash
cp -R ~/Downloads/bookstore-mvc-root-kit/repo-template/. .
ls -la
```

Điều chỉnh đường dẫn giải nén thực tế. Đây là thao tác chủ đích thay README/ignore mặc định bằng bản nhóm, bổ sung docs/Users/infra/.github. Các file khung Laravel khác giữ nguyên; không xóa .gitignore con trong storage/cache.

Nếu muốn xem trong VS Code: File → Open Folder → chọn ~/Projects/IT3180-Group12-BookStore. Không cần cài extension trả phí; VS Code chỉ là trình sửa, PHP/Composer/Node nằm ngoài editor.

GitHub Desktop → Repository → Open in Visual Studio Code cũng được nếu đã đặt VS Code làm external editor.

## 9. Điền .env và .env.example

Trong VS Code, mở .env ở gốc. Nếu chưa có, copy .env.example thành .env. Sửa các khóa tương ứng, không thêm một khóa nhiều lần:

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
DB_PASSWORD="MAT_KHAU_USER_BOOKSTORE_CUA_MAY"

SESSION_DRIVER=database
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
```

Mật khẩu là user bookstore đã tạo, không phải root/Mac/GitHub. Giữ APP_KEY mà installer sinh; chỉ chạy php artisan key:generate nếu key đang trống. Không tạo lại key sau mỗi lần chạy app.

Sửa .env.example để cùng các tên biến và giá trị mặc định không nhạy cảm, nhưng APP_KEY= và DB_PASSWORD= phải trống. Giữ các khóa khác starter kit cần. Không copy .env thật đè lên file mẫu.

APP_DEBUG=true chỉ dành local. MAIL_MAILER=log chỉ ghi email giả vào log, chưa gửi email reset thật.

## 10. Chạy app và kiểm tra

Đứng ở gốc app:

```bash
composer install
npm install
php artisan config:clear
php artisan migrate
php artisan storage:link
npm run build
php artisan route:list
```

Lần bootstrap đầu dùng npm install để tạo hoặc cập nhật package-lock.json theo lựa chọn nhóm; các thành viên clone sau dùng npm ci. Nếu key trống, chạy key:generate trước khi mở website.

- migrate tạo bảng theo migration trong MySQL bookstore.
- storage:link tạo liên kết cho file public upload.
- npm run build sinh assets frontend.
- route:list liệt kê URL app đã khai báo.

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal in URL và giữ server chạy. Mở http://localhost:8000; thử đăng ký, đăng nhập, đăng xuất của starter kit. Đây là xác nhận app khung, không phải hoàn thành các chức năng của dự án.

Muốn chạy lệnh khác thì mở Terminal tab mới bằng Command+T và cd về đúng app. Muốn dừng server, quay lại tab server và Ctrl+C; muốn chạy lại dùng lệnh serve.

Test chạy trên MySQL, database `bookstore_test` (khai báo trong `phpunit.xml`); DB này bị xóa và tạo lại mỗi lần chạy test, dữ liệu trong `bookstore` không bị đụng tới. Không chạy `php artisan config:cache` trên máy dev, vì config đã cache sẽ bỏ qua `phpunit.xml`.

Nếu báo Vite manifest missing, kiểm tra npm install/build. Nếu có public/hot sót lại từ Vite đã dừng, kiểm tra trước khi bỏ file marker local đó; không xóa cả public. Khi đang sửa UI có thể chạy npm run dev ở tab riêng, nhưng lần đầu dùng bản build tĩnh cho dễ kiểm tra.

## 11. Khởi tạo Git và nối repo private

Từ đúng thư mục app:

```bash
pwd
git init
git branch -M main
git remote -v
```

pwd cần kết thúc bằng IT3180-Group12-BookStore. git init dùng lại repo do installer sinh nếu có. Những lệnh này chỉ dành app mới, không chạy ở thư mục home hoặc repo môn học khác.

Nếu chưa có origin:

```bash
git remote add origin https://github.com/OWNER/IT3180-Group12-BookStore.git
git remote -v
```

Thay OWNER bằng tài khoản thật, không nhập token vào URL. Nếu đã có origin thì kiểm tra nó, không thêm lần nữa. Gắn remote chưa cần đăng nhập Terminal; bước push dùng GitHub Desktop.

Kiểm tra ignore:

```bash
git check-ignore -v --no-index .env vendor/autoload.php node_modules/example.js public/build/manifest.json
git check-ignore --no-index .env.example composer.lock package-lock.json
```

Lệnh đầu có output, lệnh sau không in file nào (exit 1 là bình thường). .env.example và lock files phải được phép commit. Root .gitignore không tự bỏ secret đã nằm trong lịch sử; nếu đã push secret cần đổi/thu hồi.

## 12. Commit và push bằng GitHub Desktop

1. Mở GitHub Desktop, bảo đảm Accounts đăng nhập tài khoản sở hữu repo.
2. File → Add Local Repository → Choose → chọn ~/Projects/IT3180-Group12-BookStore → Add Repository.
3. Kiểm tra Current Branch = main. Xem Changes/diff và danh sách checkbox.
4. Không có .env, vendor, node_modules, runtime log hoặc upload thật. Có app, README, docs, Users, composer.lock, package-lock.json.
5. Nếu installer đã có commit, Desktop có thể chỉ hiện các file vừa ghép; xem History để biết code khung đã được commit chưa.
6. Điền Summary: chore(scm): initialize Book Store workspace. Bấm Commit to main nếu có thay đổi chưa commit.
7. Bấm Publish branch hoặc Push origin để đẩy main lên origin đã gắn. Không chọn tạo một repository trùng tên khi remote đã tồn tại.
8. Nếu Desktop chỉ hiện Publish repository, kiểm tra Repository Settings → Remote có đúng URL remote đã tạo không. Không force-push hoặc xóa repo để né lỗi.
9. Mở trang GitHub, refresh: code và README xuất hiện, nhãn Private vẫn còn.

Nếu chưa tạo repo trên web ở bước 1, Desktop có thể Publish repository mới với Keep this code private được chọn; nhưng đó là luồng thay thế, không làm cả hai. Hướng dẫn chính đã chọn remote rỗng từ đầu.

Nếu không có thay đổi trong Changes vì installer đã commit hết, không tạo file giả chỉ để commit; vẫn push các commit hiện có và kiểm tra History.

## 13. Mời 7 thành viên và kiểm tra clone

GitHub repo → Settings → Collaborators → Add people → username thật → gửi lời mời. Mỗi người Accept invitation bằng tài khoản riêng.

Trong GitHub Desktop của họ: File → Clone Repository → chọn repo được mời hoặc nhập URL → chọn nơi lưu → Clone. Sau đó đọc README, cài môi trường tương ứng OS và chạy composer install/npm ci, tạo .env/database riêng, migrate và build. Không chạy laravel new trên repo clone.

Nhờ một người clone và gửi PR nhỏ cập nhật README của chính họ dưới Users. Bình review và merge. Chỉ sau khi kiểm tra này thành công mới chia task chức năng đại trà.

Một task = một Issue + nhánh feature/<wbs>-<mo-ta> + PR + ít nhất một reviewer. Bình cũng cần người khác review khi tự viết chức năng. Không chia ứng dụng thành 8 bản code theo tên thành viên.

## 14. Cách dùng hằng ngày

1. Bật MySQL nếu dịch vụ đang dừng: brew services start mysql@8.4.
2. GitHub Desktop Fetch origin/Pull origin để lấy main mới trước khi bắt đầu task. Xử lý công việc local đang dở trước khi đổi nhánh.
3. Tạo nhánh cho task, mở VS Code.
4. Từ root app chạy php artisan serve; khi sửa frontend, có thể thêm npm run dev ở tab khác.
5. Sau pull có dependency/schema mới: composer install, npm ci, php artisan migrate, npm run build theo thay đổi được review.
6. Kiểm thử, commit đúng file, push nhánh, Create Pull Request.
7. Không chạy migrate:fresh trên database cần giữ; không chạy seed tùy tiện sau mỗi pull.

Terminal macOS và Terminal tích hợp VS Code cùng chạy lệnh trên máy; nếu editor chưa nhận PATH mới, thoát hẳn VS Code rồi mở lại.

## 15. Khi nào làm LEMP

LEMP cuối cùng là Linux + Nginx + MySQL + PHP. Mac dùng PHP development server để code và kiểm tra local. Khi nghiệm thu triển khai, nhóm dùng Ubuntu/WSL2/server Linux theo docs/setup.md và infra/nginx/bookstore.local.conf. Cấu hình socket /run/php/php8.3-fpm.sock trong file đó là của Ubuntu, không dùng nguyên trên Mac.

Không cần cài Windows/WSL lên Mac để tạo repo hoặc code Laravel. Nếu báo cáo yêu cầu bằng chứng triển khai Linux, chụp/ghi kết quả từ môi trường Linux thật mà nhóm đã chạy.

## 16. Checklist cuối

- [ ] php -v là 8.3.x, composer --version là 2.x.
- [ ] node -v là 24.x, npm có version.
- [ ] MySQL 8.4 started, user bookstore kết nối được.
- [ ] artisan --version là Laravel 13.x.
- [ ] App root đúng MVC, không có ứng dụng lồng trong Users.
- [ ] migrate/build chạy thành công và localhost hiển thị.
- [ ] .env bị ignore, file mẫu/lock được commit.
- [ ] GitHub private đã nhận main qua Desktop.
- [ ] Ít nhất một thành viên clone/cài và gửi PR thành công.

## Nguồn chính thức

- https://brew.sh/ và https://docs.brew.sh/Installation
- https://formulae.brew.sh/formula/php@8.3
- https://formulae.brew.sh/formula/node@24
- https://formulae.brew.sh/formula/mysql@8.4
- https://getcomposer.org/download/
- https://getcomposer.org/doc/faqs/how-to-install-composer-programmatically.md
- https://laravel.com/docs/13.x/starter-kits
- https://docs.github.com/en/desktop/adding-and-cloning-repositories/adding-a-repository-from-your-local-computer-to-github-desktop
- https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/repository-access-and-collaboration/inviting-collaborators-to-a-personal-repository

Kiểm tra hướng dẫn kỹ thuật ngày 08/11/2026. Chưa xác minh các cài đặt thực tế trên máy Bình.
