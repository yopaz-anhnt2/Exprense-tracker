# 💰 Sổ Thu Chi — Quản lý chi tiêu cá nhân

Ứng dụng quản lý thu/chi cá nhân gồm 2 phần:

| Thư mục | Công nghệ | Vai trò | Cổng mặc định |
|---------|-----------|---------|---------------|
| [`BE/`](BE) | Laravel 13 + Sanctum + MySQL | API backend | `8000` |
| [`FE/`](FE) | React 19 + Vite + React Router | Giao diện (mobile-first) | `5173` |

Tính năng: đăng ký / đăng nhập, thêm–sửa–xóa khoản thu/chi, quản lý danh mục, thống kê theo tháng.

---

## 1. Yêu cầu môi trường

| Phần mềm | Phiên bản tối thiểu | Kiểm tra |
|----------|---------------------|----------|
| PHP | 8.2+ (khuyến nghị 8.4) | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 18+ (khuyến nghị 20/22) | `node -v` |
| npm | 9+ | `npm -v` |
| MySQL | 8.0+ | `mysql --version` |

> PHP cần bật các extension: `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `ctype`, `json` (mặc định đã có trong hầu hết bản cài PHP).

---

## 2. Cài đặt Backend (Laravel)

```bash
cd BE

# 1. Cài dependencies
composer install

# 2. Tạo file môi trường + khóa ứng dụng
cp .env.example .env
php artisan key:generate

# 3. Tạo database rỗng trong MySQL
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS expense_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Cấu hình kết nối DB trong .env (xem mục bên dưới), rồi chạy migration
php artisan migrate

# 5. Khởi động server API
php artisan serve --port=8000
```

API sẵn sàng tại **http://localhost:8000/api**

### Cấu hình `.env` quan trọng (BE)

```dotenv
APP_URL=http://localhost:8000

# Kết nối MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=expense_tracker
DB_USERNAME=root
DB_PASSWORD=          # điền mật khẩu MySQL của bạn (để trống nếu không có)
```

> Sau khi sửa `.env`, chạy `php artisan config:clear` để chắc chắn cấu hình mới được nạp.

### Danh mục mặc định

Khi một user đăng ký, hệ thống tự tạo sẵn một bộ danh mục mặc định.
Danh sách này nằm ở [`BE/config/categories.php`](BE/config/categories.php) — sửa file đó để thêm/bớt, không cần đụng vào code.

---

## 3. Cài đặt Frontend (React)

```bash
cd FE

# 1. Cài dependencies
npm install

# 2. Tạo file môi trường
cp .env.example .env

# 3. Chạy dev server
npm run dev
```

Giao diện tại **http://localhost:5173**

### Cấu hình `.env` (FE)

```dotenv
# URL gốc của API backend
VITE_API_URL=http://localhost:8000/api
```

> Nếu đổi cổng/host của backend, sửa lại biến này rồi **khởi động lại** `npm run dev`
> (Vite chỉ đọc biến môi trường khi server khởi động).

---

## 4. Chạy toàn bộ ứng dụng

Mở **2 cửa sổ terminal**:

```bash
# Terminal 1 — Backend
cd BE && php artisan serve --port=8000

# Terminal 2 — Frontend
cd FE && npm run dev
```

Sau đó mở trình duyệt vào **http://localhost:5173**, đăng ký tài khoản và bắt đầu dùng.

> Giao diện được thiết kế mobile-first (khung căn giữa cỡ điện thoại). Để xem đẹp nhất, bật chế độ mobile trong DevTools hoặc thu nhỏ cửa sổ trình duyệt.

---

## 5. Tài liệu API

Base URL: `http://localhost:8000/api`
Xác thực: gửi header `Authorization: Bearer <token>` (token nhận được khi đăng ký/đăng nhập).

### Công khai (không cần token)

| Method | Endpoint | Mô tả | Body |
|--------|----------|-------|------|
| POST | `/register` | Đăng ký | `{ name, email, password }` |
| POST | `/login` | Đăng nhập | `{ email, password }` |

### Cần token

| Method | Endpoint | Mô tả |
|--------|----------|-------|
| GET | `/me` | Thông tin user hiện tại |
| POST | `/logout` | Đăng xuất (huỷ token) |
| GET | `/categories` | Danh sách danh mục (lọc `?type=income\|expense`) |
| POST | `/categories` | Tạo danh mục — `{ name, type, icon, color }` |
| PUT | `/categories/{id}` | Sửa danh mục |
| DELETE | `/categories/{id}` | Xóa danh mục |
| GET | `/transactions` | Danh sách giao dịch (lọc `?month=YYYY-MM`, `?type=`) |
| POST | `/transactions` | Tạo giao dịch — `{ type, amount, category_id, date, note }` |
| PUT | `/transactions/{id}` | Sửa giao dịch |
| DELETE | `/transactions/{id}` | Xóa giao dịch |
| GET | `/statistics?month=YYYY-MM` | Thống kê tháng (tổng thu, chi, số dư, theo danh mục) |

### Ví dụ nhanh với curl

```bash
# Đăng ký và lấy token
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Nam","email":"nam@test.com","password":"123456"}'

# Lấy thống kê tháng 6/2026
curl "http://localhost:8000/api/statistics?month=2026-06" \
  -H "Authorization: Bearer <TOKEN>"
```

---

## 6. Lệnh hữu ích

### Backend
```bash
php artisan migrate:fresh        # Xóa sạch & tạo lại toàn bộ bảng
php artisan config:clear         # Xóa cache config (sau khi sửa .env / config)
php artisan route:list           # Liệt kê tất cả route
```

### Frontend
```bash
npm run build                    # Build production (ra thư mục dist/)
npm run preview                  # Xem thử bản build production
npm run lint                     # Kiểm tra lint
```

---

## 7. Xử lý sự cố thường gặp

| Triệu chứng | Nguyên nhân & cách khắc phục |
|-------------|------------------------------|
| FE báo lỗi CORS / không gọi được API | Backend chưa chạy, hoặc `VITE_API_URL` sai. Kiểm tra BE ở cổng 8000 và biến `.env` của FE. |
| `could not find driver` khi migrate | Thiếu extension `pdo_mysql`. Bật trong `php.ini`. |
| `SQLSTATE[HY000] [1049] Unknown database` | Chưa tạo database `expense_tracker` trong MySQL (xem bước 3). |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL server chưa chạy, hoặc sai `DB_HOST`/`DB_PORT`. |
| `Access denied for user` | Sai `DB_USERNAME`/`DB_PASSWORD` trong `.env`. |
| Đổi `.env` của FE không có tác dụng | Vite chỉ đọc lúc khởi động — dừng và chạy lại `npm run dev`. |
| Token hết hạn / 401 | Đăng nhập lại để lấy token mới (FE tự chuyển về trang đăng nhập). |
