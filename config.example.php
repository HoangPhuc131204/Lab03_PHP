<?php
// Thông số của ứng dụng. Sửa phần 'db' cho đúng máy của bạn.
// Sao chép file này thành config.php rồi điền thông số thật (config.php đã nằm trong .gitignore).
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'foundit',
        'user' => 'root',
        'pass' => '',          // XAMPP mặc định: root, mật khẩu rỗng
    ],
    'upload_max_bytes' => 2 * 1024 * 1024,   // 2 MB
    'per_page'         => 8,                 // số tin mỗi trang
];
