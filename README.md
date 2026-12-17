# FoundIt — Campus Lost & Found (PHPLab03)

PHP thuần + PDO + MySQL/MariaDB, không framework.

## Cách chạy
1. Tạo database: `mysql -u root -p < database/schema.sql` (hoặc dán file vào tab SQL của phpMyAdmin).
2. Sao chép `config.example.php` thành `config.php`, sửa thông số DB.
3. Đặt thư mục vào `htdocs` (XAMPP) hoặc chạy `php -S 127.0.0.1:8000` trong thư mục dự án.
4. Mở http://127.0.0.1:8000/index.php

Tài khoản mẫu: `admin / Admin@123`, `student / Student@123`, `lan / Lan@12345`.

## Chức năng
Danh sách + tìm kiếm + lọc + phân trang 8 tin/trang, chi tiết tin, đăng/sửa/xoá/đổi trạng thái tin kèm ảnh,
đăng ký/đăng nhập/đăng xuất/hồ sơ, "Tin của tôi", quản lý người dùng (admin).
Phân quyền hai lớp: vai trò (admin/user) và quyền sở hữu (chủ tin hoặc admin).
