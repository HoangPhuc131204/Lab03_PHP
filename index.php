<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);

// 1) Đọc tham số GET
$q        = trim((string)($_GET['q'] ?? ''));
$category = (string)($_GET['category'] ?? '');
$status   = (string)($_GET['status'] ?? 'open');
$page     = max(1, (int)($_GET['page'] ?? 1));

// 2) category / status KHÔNG đi vào SQL dưới dạng chuỗi người dùng: so với whitelist, giá trị lạ -> mặc định
if (!isset(CATEGORIES[$category])) {
    $category = '';
}
if (!in_array($status, ['open', 'returned', 'all'], true)) {
    $status = 'open';
}

// 3) Ghép WHERE: mọi giá trị đều qua placeholder
$conds  = [];
$params = [];
if ($q !== '') {
    // thoát % _ \ để người dùng gõ ký tự đặc biệt vẫn được hiểu là chữ thường
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $conds[] = '(i.title LIKE :q1 OR i.location LIKE :q2)';   // PDO thật: không dùng lại cùng tên placeholder
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
if ($category !== '') {
    $conds[] = 'i.category = :category';
    $params[':category'] = $category;
}
if ($status !== 'all') {
    $conds[] = 'i.status = :status';
    $params[':status'] = $status;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

// 4) Đếm tổng -> tính số trang
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items i $where");
$stmt->execute($params);
$total   = (int)$stmt->fetchColumn();
$perPage = $config['per_page'];
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;

// 5) Lấy đúng một trang: LIMIT/OFFSET bind bằng PARAM_INT; sắp xếp cố định (không nhận từ người dùng)
$sql = "SELECT i.id, i.title, i.category, i.location, i.found_date, i.status, i.photo, u.username
        FROM items i JOIN users u ON u.id = i.user_id
        $where ORDER BY i.found_date DESC, i.id DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$filters = ['q' => $q, 'category' => $category, 'status' => $status];   // giữ bộ lọc khi chuyển trang
$pageTitle = 'Đồ thất lạc trong campus';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Đồ thất lạc trong campus</h1>
    <p class="muted"><?= $total ?> tin đăng<?= $q !== '' ? ' khớp với “' . e($q) . '”' : '' ?></p>
  </div>
  <?php if ($me): ?><a class="btn" href="item_create.php">+ Đăng tin</a><?php endif; ?>
</section>

<form class="panel toolbar" method="get" action="index.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên món đồ hoặc nơi nhặt...">
  <select name="category">
    <option value="">Tất cả danh mục</option>
    <?php foreach (CATEGORIES as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $category === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <?php foreach (['open' => 'Đang chờ chủ', 'returned' => 'Đã trả lại', 'all' => 'Tất cả trạng thái'] as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Lọc</button>
</form>

<?php if (!$items): ?>
  <div class="panel empty">Không có tin nào phù hợp.</div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $it): ?>
      <article class="card">
        <a class="thumb" href="item.php?id=<?= (int)$it['id'] ?>">
          <img src="<?= e(upload_url('items', $it['photo'])) ?>" alt="<?= e($it['title']) ?>">
        </a>
        <div class="card-body">
          <span class="cat"><?= e(CATEGORIES[$it['category']] ?? $it['category']) ?></span>
          <h3><a href="item.php?id=<?= (int)$it['id'] ?>"><?= e($it['title']) ?></a></h3>
          <p class="muted small">📍 <?= e($it['location']) ?> · <?= e(format_date($it['found_date'])) ?></p>
          <p class="small">
            <span class="badge badge-<?= e($it['status']) ?>"><?= e(STATUSES[$it['status']]) ?></span>
            <span class="muted">· đăng bởi <?= e($it['username']) ?></span>
          </p>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e(page_url($filters, $i)) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
