# PV HDSD ERP — Laravel 13 API Backend

Backend REST API + Storage (Laravel 13 + Sanctum + MySQL) cho hệ thống tài liệu HDSD phần mềm ERP (`pv-hdsd-erp`).

## 1. Cấu hình Local

- **Database MySQL:** `be_huong_dan_erp` (host `127.0.0.1:3306`, user `root`, password rỗng — cấu hình trong `.env`).
- **Tài khoản Admin mặc định (seed từ `.env`):**
  - Username: `ntnhan`
  - Password: `Nhan6483@4836483`

### Chạy server local

Chạy nhanh bằng script có sẵn (tự bỏ qua lỗi `auto_prepend_file` của Herd `php.ini` nếu có):

```bat
serve.cmd
```

Hoặc chạy trực tiếp bằng PHP CLI:

```bash
php -d auto_prepend_file="" -S 127.0.0.1:8000 -t public server.php
```

> Lưu ý: nếu máy bạn đã sửa xong `auto_prepend_file` trong `C:\Users\VTOS\.config\herd\bin\php83\php.ini` thì có thể chạy `php artisan serve` như bình thường.

## 2. Reset DB & Khôi phục dữ liệu mẫu + Storage (Seeder)

Toàn bộ dữ liệu hiện tại của FE (`companies`, `menus`, `articles`) và toàn bộ 17 file ảnh/PDF/Word đã được lưu cố định trong:
- `database/seeders/data/`
- `database/seeders/uploads/`

Khi cần xóa sạch làm lại hoặc reset dữ liệu về trạng thái ban đầu:

```bash
php -d auto_prepend_file="" artisan migrate:fresh --seed
```

Hoặc bấm nút **Khôi phục dữ liệu mẫu (Seeder)** ngay trên trang Admin FE (`/admin/import-export`).

## 3. Triển khai lên Shared PHP Hosting (cPanel / DirectAdmin)

1. Upload toàn bộ source Laravel lên hosting, trỏ Document Root vào thư mục `public/` (hoặc cấu hình `.htaccess` redirect vào `public/`).
2. Cập nhật `.env` với thông tin MySQL trên hosting và `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.your-domain.com`.
3. Chạy `php artisan migrate --force --seed` (hoặc import SQL từ local `be_huong_dan_erp` qua phpMyAdmin).
4. **Storage:** Ảnh & file đính kèm được lưu trong `storage/app/public/uploads/` và được phục vụ qua route `GET /uploads/{path}` (hoạt động bình thường kể cả khi hosting tắt hàm `symlink()`).
5. Ở Next.js FE, cập nhật biến môi trường `LARAVEL_API_URL=https://api.your-domain.com`.

## 4. Danh sách API chính

- `GET /api/health` — Kiểm tra trạng thái API
- `POST /api/auth/login` — Đăng nhập, trả về Sanctum Bearer token
- `GET /api/auth/me` — Kiểm tra phiên đăng nhập
- `POST /api/auth/logout` — Đăng xuất
- `GET /api/public/companies` — Danh sách công ty đang hiển thị
- `GET /api/public/companies/{slug}` — Chi tiết công ty + menu + bài viết đã xuất bản
- `GET /api/admin/dashboard` — Thống kê dashboard
- `GET|POST /api/admin/companies`, `GET|PUT|DELETE /api/admin/companies/{id}` — Quản lý công ty
- `GET|PUT /api/admin/companies/{companyId}/menu` — Quản lý cây menu
- `GET|POST /api/admin/articles`, `GET|PUT|DELETE /api/admin/articles/{id}`, `POST /api/admin/articles/{id}/duplicate` — Quản lý bài viết
- `GET /api/admin/media`, `POST /api/admin/media/upload`, `DELETE /api/admin/media/{id}`, `DELETE /api/admin/media/by-path` — Quản lý & upload ảnh/file đính kèm
- `GET /api/admin/export/json`, `GET /api/admin/export/zip`, `POST /api/admin/import/json`, `POST /api/admin/import/zip`, `POST /api/admin/reseed` — Sao lưu / nhập dữ liệu / reset Seeder
- `GET /uploads/{path}` — Phục vụ trực tiếp ảnh và file đính kèm từ `storage/app/public/uploads`
