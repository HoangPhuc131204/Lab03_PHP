<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);

// id không hợp lệ hoặc không tồn tại -> 404 (không warning)
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = false;
if ($id !== false) {
    $stmt = $pdo->prepare(
        'SELECT i.*, u.username, u.full_name, u.email
         FROM items i JOIN users u ON u.id = i.user_id WHERE i.id = ?'
    );
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
if (!$item) {
    render_error(404, 'Không tìm thấy', 'Tin đăng không tồn tại hoặc đã bị xoá.');
}

$canManage = can_manage_item($me, $item);   // chỉ để hiện/ẩn nút; server vẫn kiểm tra lại ở từng file xử lý
$pageTitle = $item['title'];
require __DIR__ . '/partials/header.php';
?>
<p><a href="index.php">← Danh sách tin</a></p>
<section class="detail">
  <div class="detail-photo"><img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>"></div>
  <div class="panel detail-info">
    <span class="cat"><?= e(CATEGORIES[$item['category']] ?? $item['category']) ?></span>
    <h1><?= e($item['title']) ?></h1>
    <p><span class="badge badge-<?= e($item['status']) ?>"><?= e(STATUSES[$item['status']]) ?></span></p>
    <dl class="facts">
      <dt>Nơi nhặt được</dt><dd><?= e($item['location']) ?></dd>
      <dt>Ngày nhặt được</dt><dd><?= e(format_date($item['found_date'])) ?></dd>
      <dt>Người đăng</dt><dd><?= e($item['full_name']) ?> (@<?= e($item['username']) ?>)</dd>
      <dt>Liên hệ</dt>
      <dd><?= $me ? e($item['email']) : '<span class="muted">Đăng nhập để xem email liên hệ</span>' ?></dd>
    </dl>
    <div class="desc"><?= nl2br(e($item['description'])) ?></div>
    <?php if ($canManage): ?>
      <div class="actions">
        <a class="btn ghost sm" href="item_edit.php?id=<?= (int)$item['id'] ?>">Sửa</a>
        <form method="post" action="item_status.php" class="inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn sm"><?= $item['status'] === 'open' ? '✓ Đánh dấu đã trả' : '↺ Mở lại tin' ?></button>
        </form>
        <form method="post" action="item_delete.php" class="inline" onsubmit="return confirm('Xoá tin này?');">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn sm danger">Xoá</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
