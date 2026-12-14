# Sales Management — Hệ thống quản lý bán hàng

Đồ án môn **Phát triển ứng dụng web mã nguồn mở**. Hệ thống hỗ trợ mua sắm trực tuyến, quản lý đơn hàng, nhân viên và kho hàng.

> Dự án phục vụ học tập, không phải cửa hàng chính thức. Thanh toán COD là quy trình mô phỏng; chưa tích hợp thanh toán hoặc vận chuyển thực tế.

## 1. Công nghệ

| Thành phần | Công nghệ |
|---|---|
| Backend | PHP 8.3, mysqli, Apache |
| Database | MySQL 8.4, utf8mb4 |
| Frontend | HTML, CSS Design System, Bootstrap 5.3.8, JavaScript |
| Biểu đồ | Chart.js 4 |
| Xác thực | PHP Session, password_hash/password_verify, phân quyền theo vai trò |
| Môi trường | Docker Desktop, Docker Compose |
| Quản lý phiên bản | Git, GitHub |

## 2. Chức năng hệ thống

### Khách hàng
- Trang chủ, danh mục, tìm kiếm, lọc và phân trang sản phẩm.
- Chi tiết sản phẩm, hình ảnh, đánh giá và sản phẩm yêu thích.
- Đăng ký, đăng nhập, đăng xuất, cập nhật hồ sơ và đổi mật khẩu.
- Giỏ hàng, mã giảm giá, đặt hàng COD.
- Lịch sử, chi tiết, theo dõi, hủy đơn đủ điều kiện, mua lại, in thông tin đơn hàng và yêu cầu đổi trả.
- Hỗ trợ mua sắm qua FAQ.

### Quản trị viên
- Dashboard, thống kê đơn hàng, doanh thu và cảnh báo tồn kho.
- Quản lý sản phẩm, danh mục, khách hàng, đơn hàng và đơn vị vận chuyển.
- Quản lý khuyến mãi, đánh giá, đổi trả; báo cáo theo thời gian, xuất CSV và in báo cáo.
- Quản lý tài khoản nhân viên, tìm kiếm, lọc vai trò, khóa/mở khóa và đặt lại mật khẩu.
- Quản lý tồn kho và chứng từ nhập xuất.

### Nhân viên bán hàng
- Không gian làm việc riêng; quản lý đơn hàng, khách hàng, đổi trả và cập nhật trạng thái đơn.

### Nhân viên kho
- Không gian làm việc riêng; xem tồn kho, cảnh báo hàng sắp hết.
- Lập phiếu nhập/xuất thủ công theo từng sản phẩm; lưu chứng từ, người lập, thời gian và tồn trước/sau.
- Không cho xuất vượt tồn kho. Cập nhật tồn và ghi phiếu trong cùng transaction.
- Không lập phiếu xuất thêm cho đơn bán đã tự trừ tồn kho.

| Quyền | Admin | Bán hàng | Kho | Khách |
|---|:---:|:---:|:---:|:---:|
| Mua hàng và đơn cá nhân | — | — | — | ✓ |
| Dashboard quản trị | ✓ | — | — | — |
| Không gian nhân viên | ✓ | ✓ | ✓ | — |
| Đơn hàng, khách hàng, đổi trả | ✓ | ✓ | — | — |
| Xem tồn kho, lập phiếu nhập xuất | ✓ | — | ✓ | — |
| Sửa tồn trực tiếp qua stock.php | ✓ | — | — | — |
| Sản phẩm, danh mục, vận chuyển, khuyến mãi | ✓ | — | — | — |
| Báo cáo và quản lý nhân viên | ✓ | — | — | — |

## 3. Cấu trúc thư mục

```text
php-mysql-sales-template/
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── migrations/
│       ├── upgrade-existing.sql
│       ├── 2026-12-commerce-upgrade.sql
│       ├── v4-roles.sql
│       └── v5.sql
├── docker/php/Dockerfile
├── public/
│   ├── admin/                 # Quản trị và nhân viên
│   ├── api/                   # API danh mục, sản phẩm
│   ├── assets/                # CSS, JavaScript
│   ├── uploads/               # Hình ảnh sản phẩm
│   ├── index.php
│   ├── products.php
│   ├── product-detail.php
│   ├── cart.php
│   ├── checkout.php
│   ├── orders.php
│   └── account.php
├── src/
│   ├── config/                # Database, session, auth, roles
│   └── includes/              # Header, navbar, footer
├── docs/
├── .env.example
├── .gitignore
├── compose.yaml
└── README.md
```

## 4. Cài đặt hệ thống lần đầu trên Windows

### 4.1. Yêu cầu

Windows 10/11, Docker Desktop với Linux containers (WSL 2 nếu dùng backend WSL), trình duyệt, VS Code và Git nếu cần quản lý mã nguồn. Không cần cài PHP, Apache hoặc MySQL riêng trên Windows.

- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [Git](https://git-scm.com/download/win)
- [Visual Studio Code](https://code.visualstudio.com/)

Mở Docker Desktop và đợi Engine hoạt động. Kiểm tra trong PowerShell:

```powershell
docker version
docker compose version
git --version
```

### 4.2. Lấy mã nguồn

Giải nén ZIP hoặc clone repository GitHub của đồ án:

```powershell
git clone https://github.com/ThieuGia975/php-mysql-sales-template/tree/main
cd REPOSITORY
```

Nếu dùng ZIP, mở thư mục đã giải nén bằng VS Code. Terminal phải đứng tại thư mục chứa `compose.yaml`:

```powershell
Get-Location
Test-Path .\compose.yaml
```

Kết quả phải là `True`. Nếu không, tìm đúng thư mục con:

```powershell
Get-ChildItem -Recurse -File -Filter compose.yaml
```

### 4.3. Cấu hình môi trường

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

Nội dung mẫu cho database mới (đổi mật khẩu minh họa trước khi sử dụng):

```dotenv
MYSQL_ROOT_PASSWORD=root
MYSQL_DATABASE=ql_banhang
MYSQL_USER=appuser
MYSQL_PASSWORD=apppassword
```

```powershell
docker compose config --quiet
```

### 4.4. Build và khởi động

```powershell
docker compose up -d --build
docker compose ps -a
docker compose logs --tail=50 db
```

Đợi MySQL sẵn sàng nhận kết nối. Hai service `web` và `db` phải ở trạng thái Up. Lần đầu có thể mất vài phút để tải image và khởi tạo dữ liệu.

| Service | Cổng trên Windows | Cổng container |
|---|---|---|
| web | 8080 | 80 |
| db | 127.0.0.1:3307 | 3306 |

PHP kết nối MySQL qua hostname `db`, cổng 3306 trong mạng Docker. Công cụ MySQL trên Windows dùng `127.0.0.1:3307`.

Volume mới tự chạy `schema.sql`, `seed.sql`, `v4-roles.sql`, `v5.sql` theo thứ tự mount trong Compose. Không chạy lại migration một cách không cần thiết.

### 4.5. Kiểm tra MySQL

```powershell
docker compose exec db mysql --default-character-set=utf8mb4 -u root -p
```

Nhập mật khẩu root trong `.env`. Tại dấu nhắc `mysql>`:

```sql
SHOW DATABASES;
USE ql_banhang;
SHOW TABLES;
DESCRIBE customers;
DESCRIBE orders;
DESCRIBE staff_accounts;
DESCRIBE stock_movements;
exit;
```

### 4.6. Truy cập website

- Cửa hàng: http://localhost:8080/
- Đăng nhập khách hàng: http://localhost:8080/login.php
- Đăng nhập Admin và nhân viên: http://localhost:8080/admin/login.php

## 5. Tài khoản demo

| Vai trò | Email | Mật khẩu demo |
|---|---|---|
| Admin | admin@applecommerce.local | `ChangeMe123!` |
| Khách hàng | customer@applecommerce.local | `Customer123!` |
| Bán hàng | staff@applecommerce.local | `Staff123!` |
| Kho | warehouse@applecommerce.local | `Warehouse123!` |

Các tài khoản được khai báo trong migration V4. Mật khẩu hiện có không bị ghi đè khi chạy lại migration. Dùng cửa sổ ẩn danh hoặc đăng xuất trước khi chuyển vai trò. Đổi mật khẩu demo trước khi triển khai công khai.

Mã ưu đãi mẫu `WELCOME10`: giảm 10% cho đơn từ 500.000 đồng, tối đa 150.000 đồng, theo dữ liệu mẫu đến 31/12/2027 và giới hạn lượt sử dụng.

## 6. Nâng cấp database cũ mà không mất dữ liệu

Giữ nguyên thư mục dự án Compose, tên project, volume và `.env` nếu muốn dùng lại dữ liệu. Thư mục mới có thể tạo volume mới. Kiểm tra `docker compose ls` và `docker volume ls` trước khi nâng cấp. Sao lưu cả ảnh tải lên trong `public/uploads/`.

### 6.1. Sao lưu trước khi thay mã nguồn

Chạy từ dự án cũ đang hoạt động:

```powershell
docker compose exec db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --no-tablespaces "$MYSQL_DATABASE" > /tmp/backup-before-v5.sql'
```

Chỉ tiếp tục nếu lệnh thành công. Lưu bản sao ngoài repository:

```powershell
docker compose cp db:/tmp/backup-before-v5.sql "$HOME/backup-before-v5.sql"
Get-Item "$HOME/backup-before-v5.sql"
```

Kiểm tra bản sao lưu có nội dung và lưu an toàn; không đưa lên GitHub.

### 6.2. Cập nhật mã nguồn và migration

Sao lưu mã nguồn cũ. Cập nhật `public/`, `src/`, `database/` và `compose.yaml` theo V5; giữ `.env`, `.git` và ảnh riêng. Kiểm tra Compose rồi chạy `docker compose up -d --build`. Dừng web trong lúc migration để hạn chế ghi dữ liệu đồng thời:

```powershell
docker compose stop web
docker compose exec db ls -l /migrations
docker compose exec db mysql --default-character-set=utf8mb4 -u root -p
```

Trong MySQL, chọn đúng database. Với database gốc chưa nâng cấp, chạy từng file và kiểm tra lỗi trước khi chuyển sang file tiếp theo:

```sql
USE ql_banhang;
SET NAMES utf8mb4;
SOURCE /migrations/upgrade-existing.sql;
SOURCE /migrations/v4-roles.sql;
SOURCE /migrations/v5.sql;
```

Nếu đã ở V4/V4.1 đầy đủ, chỉ cần migration V5. Không chạy lại `schema.sql` hoặc `seed.sql` trên database đang sử dụng. Nếu migration lỗi, dừng và kiểm tra; DDL MySQL có thể đã áp dụng một phần.

```sql
SELECT OrderID, TotalAmount, Status FROM orders;
SELECT CustomerID, CustomerName, Email FROM customers;
SELECT StaffID, FullName, Email, Role, IsActive FROM staff_accounts;
DESCRIBE stock_movements;
exit;
```

```powershell
docker compose up -d web
```

V5 sửa các tổng tiền bằng 0 có giá trị chi tiết dương sau giảm giá, không ghi đè toàn bộ tổng tiền đơn hàng. Ví dụ 8.500.000 + 2 × 450.000 = 9.400.000 đồng trước giảm giá.

## 7. Đường dẫn chức năng

Các đường dẫn dưới đây tính từ `http://localhost:8080`.

| Chức năng | Đường dẫn |
|---|---|
| Sản phẩm | `/products.php` |
| Giỏ hàng | `/cart.php` |
| Thanh toán | `/checkout.php` |
| Đơn hàng cá nhân | `/orders.php` |
| Hồ sơ | `/account.php` |
| Yêu thích | `/wishlist.php` |
| Hỗ trợ | `/support.php` |
| Dashboard Admin | `/admin/index.php` |
| Sản phẩm | `/admin/products/index.php` |
| Danh mục | `/admin/categories/index.php` |
| Đơn hàng | `/admin/orders/index.php` |
| Vận chuyển | `/admin/shippers/index.php` |
| Khách hàng | `/admin/customers.php` |
| Nhân viên | `/admin/staff.php` |
| Không gian nhân viên | `/admin/staff-home.php` |
| Tồn kho | `/admin/inventory.php` |
| Lập phiếu và lịch sử kho | `/admin/stock-movements.php` |
| Khuyến mãi | `/admin/coupons.php` |
| Đánh giá | `/admin/reviews.php` |
| Đổi trả | `/admin/returns.php` |
| Báo cáo | `/admin/reports.php` |

## 8. Vận hành và xử lý lỗi

```powershell
docker compose ps -a                 # Trang thai
docker compose logs --tail=100 db    # Nhat ky MySQL
docker compose logs --tail=100 web   # Nhat ky PHP/Apache
docker compose restart web           # Khoi dong lai web
docker compose stop                  # Tam dung
docker compose up -d                  # Chay lai
docker compose down                   # Go container, giu named volume
```

**Không chạy `docker compose down -v` nếu muốn giữ database.**

| Lỗi | Cách xử lý |
|---|---|
| `no configuration file provided` | Vào thư mục chứa compose.yaml |
| `MYSQL_* variable is not set` | Tạo/kiểm tra .env và chạy config --quiet |
| `service db is not running` | Chạy compose up, xem ps -a và logs db |
| `port is already allocated` | Kiểm tra docker ps; dừng dự án cũ đang chiếm cổng hoặc đổi cổng host |
| `Access denied` | Kiểm tra tài khoản và mật khẩu thực tế của volume; đổi .env không tự đổi mật khẩu MySQL đã khởi tạo |
| `Unknown column Email` | Kiểm tra customers và áp dụng migration còn thiếu sau sao lưu |
| `Call to undefined function e()` | Kiểm tra app.php và require_once trước khi gọi hàm; kiểm tra mã trong container |
| `Failed to open file` khi SOURCE | Kiểm tra mount /migrations và đúng container; không dùng đường dẫn /tmp cũ |
| Sidebar che nội dung | Kiểm tra đã cập nhật layout/CSS V5, tải lại Ctrl+F5 |
| Không đăng nhập demo | Kiểm tra tài khoản tồn tại, IsActive của nhân viên, đúng trang đăng nhập và mật khẩu; migration không ghi đè mật khẩu cũ |
| Tên tiếng Việt bị lỗi | Kiểm tra utf8mb4; V5 sửa tên demo bị lỗi, không tự sửa mọi dữ liệu cũ |

Nếu cần chép migration vào container khi chưa có mount:

```powershell
docker compose cp database/migrations/v5.sql db:/tmp/v5.sql
docker compose exec db ls -l /tmp/v5.sql
```

Sau đó kết nối MySQL trong chính container db, chọn đúng database và chạy `SOURCE /tmp/v5.sql;` nếu các migration tiền đề đã hoàn tất.

## 9. Kiểm thử sau cài đặt

```powershell
docker compose exec web sh -c 'find /var/www/html /var/www/src -name "*.php" -exec php -l {} \;'
```

- [ ] Web và db hoạt động; không có lỗi PHP khi mở trang chủ.
- [ ] Đăng nhập được cả bốn tài khoản demo.
- [ ] Tìm kiếm, lọc, xem sản phẩm, giỏ hàng và mã giảm giá.
- [ ] Đặt hàng, kiểm tra tổng tiền và tồn kho; xem chi tiết, hủy đơn đủ điều kiện.
- [ ] Admin cập nhật trạng thái, xem báo cáo và quản lý nhân viên.
- [ ] Nhân viên kho nhập/xuất thử một sản phẩm, đối chiếu tồn trước/sau và lịch sử.
- [ ] Xuất vượt tồn bị từ chối; không xuất kho lần hai cho đơn bán.
- [ ] Nhân viên không truy cập được chức năng ngoài quyền.
- [ ] Kiểm tra tiếng Việt, sidebar và giao diện trên màn hình nhỏ.

## 10. Quản lý mã nguồn GitHub

Kiểm tra repository và nhánh trước khi commit:

```powershell
git status
git branch --show-current
git remote -v
git check-ignore .env
```

Ví dụ commit riêng README:

```powershell
git add -- README.md
git diff --cached -- README.md
git commit --only -m "docs: add complete Apple Commerce V5 installation guide" -- README.md
git push
```

Nếu nhánh chưa có upstream, dùng `git push -u origin HEAD`. Không commit `.env`, bản sao lưu database, mật khẩu thật hoặc dữ liệu cá nhân. Nếu `.env` đã được Git theo dõi, bỏ theo dõi bằng `git rm --cached -- .env`, commit thay đổi và đổi mật khẩu đã lộ.

## 11. Giới hạn và hướng phát triển

- Chưa tích hợp VNPay/MoMo, email OTP, API vận chuyển hoặc chatbot AI.
- Phiếu kho thủ công chỉ chứa một sản phẩm; lịch sử chưa bao phủ mọi biến động từ bán hàng, hủy đơn và điều chỉnh tồn trực tiếp.
- Tài khoản nhân viên `staff_accounts` chưa liên kết với hồ sơ `employees`; chưa có chấm công, ca làm hoặc quản lý mua hàng nhà cung cấp đầy đủ.
- Cần rà soát bảo mật các CRUD cũ, HTTPS, upload, phân quyền và đổi mật khẩu demo trước triển khai thực tế.
- Chưa xác nhận kiểm thử tích hợp Docker/MySQL và giao diện trên máy người dùng; checklist trên là các bước cần thực hiện, không phải kết quả đã đạt.

## 12. Tài liệu bổ sung

Xem thư mục `docs/` để tham khảo Design System, hướng dẫn nâng cấp và ghi chú V4/V5. Hướng dẫn cài đặt trong README này sử dụng Docker Compose trực tiếp, không yêu cầu `run-windows.ps1`.
