-- FoundIt — Campus Lost & Found (PHPLab03)
-- Chạy toàn bộ file này trong phpMyAdmin (tab SQL) hoặc:
--   mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS foundit
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foundit;
SET NAMES utf8mb4;   -- bắt buộc khi import bằng mysql CLI để tiếng Việt không bị lỗi mã hoá

DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;

-- Bảng người dùng: KHÔNG có cột password, chỉ lưu bản băm.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  avatar        VARCHAR(100) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bảng tin nhặt được. photo NOT NULL: mỗi tin bắt buộc có ảnh.
CREATE TABLE items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  category    VARCHAR(20)  NOT NULL,
  location    VARCHAR(100) NOT NULL,
  found_date  DATE NOT NULL,
  status      ENUM('open','returned') NOT NULL DEFAULT 'open',
  photo       VARCHAR(100) NOT NULL,           -- tên file ngẫu nhiên trong uploads/items
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(id),
  -- Index phục vụ danh sách: WHERE status = ? ORDER BY found_date DESC ; lọc category ; "Tin của tôi"
  INDEX idx_items_status_date (status, found_date),
  INDEX idx_items_category (category),
  INDEX idx_items_user (user_id)
) ENGINE=InnoDB;

-- Tài khoản mẫu (chỉ dùng để học). admin được tạo bằng SQL, không qua form đăng ký:
--   admin   / Admin@123     (role admin)
--   student / Student@123   (role user)
--   lan     / Lan@12345     (role user)
INSERT INTO users (username, email, full_name, password_hash, role) VALUES
 ('admin',   'ctsv@foundit.local',    'Phòng Công tác Sinh viên', '$2y$10$0voM7aeEdr.px83ySOnqsOx4F6EndFfIhE1FqB0nkl6tOuyTM0yFi', 'admin'),
 ('student', 'student@foundit.local', 'Nguyễn Văn An',            '$2y$10$efmNjGOduIAPQ.TIv5610e2KE5sA3/yTZ6L38D7sA24zjiPe/LncW', 'user'),
 ('lan',     'lan@foundit.local',     'Trần Thị Lan',             '$2y$10$loMk0/lQ5XSRjP2g/gxQW./oLeAv5B2Dnzg77wXuNLBgZkOzV9YHq', 'user');

-- Dữ liệu mẫu: 10 tin (9 open + 1 returned) -> trang chủ có 2 trang. Ảnh: uploads/items/seed_*.jpg
INSERT INTO items (user_id, title, description, category, location, found_date, status, photo) VALUES
 (3, 'Tai nghe không dây hồng',   'Tai nghe chụp tai màu hồng, còn trong hộp sạc. Đang gửi tại phòng bảo vệ.', 'electronics', 'Thư viện tầng 1',    '2026-12-01', 'open',     'seed_earbuds.jpg'),
 (3, 'Áo khoác xanh rêu',         'Áo khoác gió xanh rêu size M, có logo nhỏ ở ngực trái.',                    'clothing',    'Nhà thi đấu',        '2026-11-29', 'open',     'seed_jacket.jpg'),
 (2, 'Sạc laptop 65W',            'Sạc laptop đầu tròn 65W, dây quấn gọn, còn mới.',                           'electronics', 'Phòng máy C3.05',    '2026-11-28', 'open',     'seed_charger.jpg'),
 (3, 'Bình nước giữ nhiệt xanh',  'Bình giữ nhiệt màu xanh dương, dung tích khoảng 500ml, có dán sticker.',    'other',       'Phòng học A2.01',    '2026-11-27', 'open',     'seed_bottle.jpg'),
 (2, 'Ô gấp màu tím',             'Ô gấp tự động màu tím, cán đen, còn mới.',                                  'other',       'Hội trường B',       '2026-11-26', 'open',     'seed_umbrella.jpg'),
 (2, 'Chùm chìa khoá 3 chiếc',    'Chùm chìa khoá gồm 3 chiếc và một móc kim loại.',                           'other',       'Bãi xe máy cổng 2',  '2026-11-24', 'open',     'seed_keys.jpg'),
 (3, 'Thẻ sinh viên khoa CNTT',   'Thẻ sinh viên khoa CNTT, đã gửi về phòng Công tác Sinh viên.',              'documents',   'Thư viện tầng 2',    '2026-11-22', 'open',     'seed_card.jpg'),
 (2, 'Ví da màu nâu có thẻ ATM',  'Ví da nâu bên trong có thẻ ATM và giấy tờ. Liên hệ để xác nhận.',           'wallet',      'Căng tin khu A',     '2026-11-20', 'open',     'seed_wallet.jpg'),
 (3, 'Balo đen có móc gấu',       'Balo đen, móc khoá hình gấu nâu, bên trong có vài quyển vở.',               'clothing',    'Sân bóng rổ',        '2026-11-18', 'open',     'seed_backpack.jpg'),
 (2, 'Điện thoại màn hình nứt',   'Điện thoại ốp lưng đen, màn hình nứt góc trái. Đã trả lại chủ nhân.',       'electronics', 'Ghế đá trước toà C', '2026-11-15', 'returned', 'seed_phone.jpg');
