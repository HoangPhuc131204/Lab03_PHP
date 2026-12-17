<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);
require_post();                              // không xoá bằng link GET -> 405
verify_csrf();                               // thiếu/sai token -> 403
$item = require_item_access($pdo, $me, $_POST['id'] ?? null);   // 404 / 403: ẩn nút chưa đủ

$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');         // luôn có WHERE id = ?
$stmt->execute([$item['id']]);

if ($stmt->rowCount() === 1) {
    delete_upload('items', $item['photo']);  // xoá dòng DB xong mới xoá file: không còn file mồ côi
    flash('success', 'Đã xoá tin #' . (int)$item['id'] . ' và ảnh kèm theo.');
} else {
    flash('error', 'Không xoá được tin.');
}
redirect_to('index.php');
