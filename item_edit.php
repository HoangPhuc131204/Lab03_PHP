<?php
require __DIR__ . '/lib/bootstrap.php';
$me   = require_login($pdo);
$item = require_item_access($pdo, $me, $_GET['id'] ?? null);   // gác cửa ở ngay đầu: 404 / 403

$data   = [
    'title' => $item['title'], 'description' => $item['description'], 'location' => $item['location'],
    'category' => $item['category'], 'found_date' => $item['found_date'],
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    $newPhoto = null;                          // null = giữ ảnh cũ
    if (!$errors) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        }
        $newPhoto = $up['name'];
    }

    if (!$errors) {
        try {
            // WHERE id = ? dùng id của tin đã được kiểm tra quyền ($item['id']), không dùng giá trị thô từ form
            $stmt = $pdo->prepare(
                'UPDATE items SET title = ?, description = ?, category = ?, location = ?, found_date = ?, photo = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['title'], $data['description'], $data['category'], $data['location'],
                $data['found_date'], $newPhoto ?? $item['photo'], $item['id'],
            ]);
            if ($newPhoto !== null) {
                delete_upload('items', $item['photo']);   // UPDATE xong mới xoá ảnh cũ
            }
            flash('success', 'Đã cập nhật tin.');
            redirect_to('item.php?id=' . (int)$item['id']);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            delete_upload('items', $newPhoto);
            $errors['form'] = 'Không lưu được thay đổi. Vui lòng thử lại.';
        }
    }
}

$currentPhoto = $item['photo'];
$pageTitle = 'Sửa tin';
$submitLabel = 'Lưu thay đổi';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Sửa tin #<?= (int)$item['id'] ?></h1></section>
<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
