<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);
require_post();                              // GET -> 405
verify_csrf();                               // thiếu/sai token -> 403
$item = require_item_access($pdo, $me, $_POST['id'] ?? null);   // 404 / 403 (chủ tin hoặc admin)

$newStatus = $item['status'] === 'open' ? 'returned' : 'open';  // đổi qua lại open <-> returned
$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$newStatus, $item['id']]);

flash('success', $newStatus === 'returned' ? 'Đã đánh dấu tin là “Đã trả lại”.' : 'Đã mở lại tin (đang chờ chủ).');
redirect_to('item.php?id=' . (int)$item['id']);
