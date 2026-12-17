<?php
declare(strict_types=1);
// Authentication (bạn là ai?) và Authorization (bạn được làm gì?).

/** Ghi người dùng vào session sau khi password_verify thành công. */
function login_user(array $user): void
{
    session_regenerate_id(true);              // mã session mới: chống session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
}

/** Xoá ở cả hai đầu: dữ liệu server và cookie ở trình duyệt. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Người dùng đang đăng nhập (đọc lại từ DB mỗi request).
 * Nhờ vậy role luôn mới nhất: admin vừa bị hạ quyền thì request kế tiếp đã mất quyền.
 */
function current_user(PDO $pdo): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        logout_user();
        return $cache = null;
    }
    $_SESSION['role'] = $user['role'];
    return $cache = $user;
}

/** Canh cửa 1: chưa đăng nhập -> về login.php (303). */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect_to('login.php');
    }
    return $user;
}

/** Canh cửa 2: đã đăng nhập nhưng sai vai trò -> 403 Forbidden. */
function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['role'] !== $role) {
        render_error(403, 'Forbidden', 'Bạn đã đăng nhập nhưng không có quyền truy cập trang này.');
    }
    return $user;
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}

/** Quyền theo SỞ HỮU + VAI TRÒ: chủ tin hoặc admin. */
function can_manage_item(?array $user, array $item): bool
{
    return $user !== null
        && (is_admin($user) || (int)$item['user_id'] === (int)$user['id']);
}

/**
 * Hàm "gác cửa" cho sửa / xoá / đổi trạng thái tin.
 *  - id sai định dạng hoặc không có trong DB -> 404
 *  - có tin nhưng người dùng không phải chủ / admin -> 403
 * Trả về dòng tin đã được xác minh (dùng id này cho mọi câu SQL tiếp theo).
 */
function require_item_access(PDO $pdo, array $user, mixed $rawId): array
{
    $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $item = false;
    if ($id !== false) {
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
    }
    if (!$item) {
        render_error(404, 'Không tìm thấy', 'Tin đăng không tồn tại hoặc đã bị xoá.');
    }
    if (!can_manage_item($user, $item)) {
        render_error(403, 'Forbidden', 'Bạn không phải người đăng tin này nên không thể thực hiện thao tác.');
    }
    return $item;
}
