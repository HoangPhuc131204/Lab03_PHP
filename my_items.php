<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

// user_id lấy từ SESSION, không nhận từ URL -> không xem được "tin của tôi" của người khác
$stmt = $pdo->prepare(
    'SELECT id, title, category, location, found_date, status, photo
     FROM items WHERE user_id = ? ORDER BY found_date DESC, id DESC'
);
$stmt->execute([$me['id']]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'open'), 0)     AS open_cnt,
            COALESCE(SUM(status = 'returned'), 0) AS returned_cnt
     FROM items WHERE user_id = ?"
);
$stmt->execute([$me['id']]);
$stats = $stmt->fetch();

$pageTitle = 'Tin của tôi';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div><h1>Tin của tôi</h1><p class="muted">Các tin do bạn đăng (@<?= e($me['username']) ?>)</p></div>
  <a class="btn" href="item_create.php">+ Đăng tin</a>
</section>

<section class="stats">
  <div class="panel stat"><strong><?= (int)$stats['total'] ?></strong><span>Tổng số tin</span></div>
  <div class="panel stat"><strong><?= (int)$stats['open_cnt'] ?></strong><span>Đang chờ chủ</span></div>
  <div class="panel stat"><strong><?= (int)$stats['returned_cnt'] ?></strong><span>Đã trả lại</span></div>
</section>

<?php if (!$items): ?>
  <div class="panel empty">Bạn chưa đăng tin nào. <a href="item_create.php">Đăng tin đầu tiên</a></div>
<?php else: ?>
  <div class="panel table-wrap">
  <table class="table">
    <thead><tr><th></th><th>Tiêu đề</th><th>Nơi nhặt</th><th>Ngày</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><img class="mini" src="<?= e(upload_url('items', $it['photo'])) ?>" alt=""></td>
        <td><a href="item.php?id=<?= (int)$it['id'] ?>"><strong><?= e($it['title']) ?></strong></a><br>
            <span class="muted small"><?= e(CATEGORIES[$it['category']] ?? $it['category']) ?></span></td>
        <td><?= e($it['location']) ?></td>
        <td class="small"><?= e(format_date($it['found_date'])) ?></td>
        <td><span class="badge badge-<?= e($it['status']) ?>"><?= e(STATUSES[$it['status']]) ?></span></td>
        <td><a class="btn sm ghost" href="item_edit.php?id=<?= (int)$it['id'] ?>">Sửa</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
