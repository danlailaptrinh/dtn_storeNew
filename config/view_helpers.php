<?php
/**
 * Các hàm dùng chung cơ bản cho giao diện Client và Employee
 * (Session, URL, hiển thị an toàn, định dạng tiền, CSRF và trạng thái đơn hàng)
 */

// Khởi động SESSION nếu chưa bật
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'DTD STORE');
}

/**
 * Xác định đường dẫn thư mục gốc của website trên localhost
 */
function viewBaseUrl()
{
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptName === '' || $scriptName[0] !== '/') {
        return '';
    }

    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    $dir = preg_replace('#/(admin|employee|demo)$#', '', $dir) ?? $dir;

    return $dir === '/' ? '' : $dir;
}

/**
 * Chống lỗi XSS khi in dữ liệu ra HTML
 */
function viewE($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Tạo đường dẫn URL cho Client, Admin và Employee
 */
function viewUrl($route = '/')
{
    $base  = viewBaseUrl();
    $parts = explode('?', (string) $route, 2);
    $path  = ($parts[0] === '') ? '/' : $parts[0];
    $query = (isset($parts[1]) && $parts[1] !== '') ? '&' . $parts[1] : '';

    if (str_starts_with($path, '/admin')) {
        return $base . '/admin/index.php?route=' . rawurlencode($path) . $query;
    }

    if (str_starts_with($path, '/employee')) {
        return $base . '/employee/index.php?route=' . rawurlencode($path) . $query;
    }

    return $base . '/index.php?route=' . rawurlencode($path) . $query;
}

/**
 * Tạo đường dẫn tới file tài nguyên trong thư mục assets/
 */
function viewAsset($path)
{
    return viewBaseUrl() . '/assets/' . ltrim((string) $path, '/');
}

/**
 * Lấy đường dẫn hiển thị ảnh sản phẩm (nếu không tìm thấy sẽ dùng ảnh mặc định)
 */
function viewImage($path)
{
    $path = ltrim((string) $path, '/');

    // Nếu dữ liệu truyền vào vẫn là chuỗi JSON mảng ảnh thì lấy ảnh đầu tiên
    if (str_starts_with($path, '[') && str_ends_with($path, ']')) {
        $arr = json_decode($path, true);
        if (is_array($arr) && !empty($arr)) {
            $path = ltrim((string) $arr[0], '/');
        }
    }

    if ($path === '' || str_contains($path, '..')) {
        return viewAsset('images/no-image.svg');
    }

    $root = dirname(__DIR__);

    if (is_file($root . '/' . $path)) {
        return viewBaseUrl() . '/' . $path;
    }

    if (is_file($root . '/assets/images/' . $path)) {
        return viewAsset('images/' . $path);
    }

    if (is_file($root . '/assets/images/products/' . $path)) {
        return viewAsset('images/products/' . $path);
    }

    if (is_file($root . '/assets/uploads/products/' . $path)) {
        return viewAsset('uploads/products/' . $path);
    }

    return viewAsset('images/no-image.svg');
}

/**
 * Định dạng giá tiền theo kiểu Việt Nam (VD: 29.490.000₫)
 */
function viewPrice($amount)
{
    return number_format((float) $amount, 0, ',', '.') . '₫';
}

/**
 * Lấy hoặc tạo mới mã CSRF Token lưu trong SESSION
 */
function viewCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Tạo thẻ input ẩn chứa CSRF Token cho các form POST
 */
function viewCsrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . viewE(viewCsrfToken()) . '">';
}

/**
 * Kiểm tra mã CSRF Token gửi lên từ form POST
 */
function verifyCsrfToken($token)
{
    $saved = $_SESSION['csrf_token'] ?? '';

    return is_string($token)
        && $saved !== ''
        && hash_equals($saved, $token);
}

/**
 * Lưu thông báo tạm (Flash Message) vào SESSION để hiển thị sau khi chuyển trang
 */
function setFlash($type, $message)
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Đọc và xóa thông báo tạm từ SESSION
 */
function viewGetFlash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Lấy thông tin người dùng đang đăng nhập từ SESSION
 */
function viewGetUser()
{
    return (!empty($_SESSION['user']) && is_array($_SESSION['user']))
        ? $_SESSION['user']
        : null;
}

/**
 * Kiểm tra người dùng đã đăng nhập hay chưa
 */
function isLoggedIn()
{
    return viewGetUser() !== null;
}

/**
 * Bắt buộc đăng nhập trước khi vào các chức năng cá nhân / đặt hàng
 */
function requireClientLogin()
{
    if (!isLoggedIn()) {
        setFlash('danger', 'Vui lòng đăng nhập để tiếp tục.');
        header('Location: ' . viewUrl('/login'));
        exit;
    }
}

/**
 * Kiểm tra quyền truy cập theo vai trò (admin, employee, customer)
 * Chấp nhận 1 vai trò (string) hoặc danh sách nhiều vai trò (array)
 */
function requireRole($allowedRoles)
{
    requireClientLogin();

    $user        = viewGetUser();
    $currentRole = (string) ($user['role_name'] ?? '');
    $rolesList   = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];

    if (!in_array($currentRole, $rolesList, true)) {
        setFlash('danger', 'Bạn không có quyền truy cập khu vực này.');
        header('Location: ' . viewUrl('/'));
        exit;
    }
}

/**
 * Đếm tổng số lượng sản phẩm đang có trong giỏ hàng SESSION
 */
function viewCartCount()
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }

    return array_sum(array_map('intval', $_SESSION['cart']));
}

/**
 * Trả về nhãn tiếng Việt và màu sắc cho trạng thái đơn hàng
 */
function viewOrderStatusBadge($status)
{
    switch ($status) {
        case 'pending':
        case 'cho_xac_nhan':
            return ['label' => 'Chờ xác nhận', 'class' => 'bg-warning text-dark'];
        case 'confirmed':
            return ['label' => 'Đã xác nhận', 'class' => 'bg-info text-dark'];
        case 'shipping':
            return ['label' => 'Đang giao hàng', 'class' => 'bg-primary'];
        case 'delivered':
            return ['label' => 'Đã giao hàng', 'class' => 'bg-success'];
        case 'cancelled':
            return ['label' => 'Đã hủy', 'class' => 'bg-danger'];
        default:
            return ['label' => (string) $status, 'class' => 'bg-secondary'];
    }
}

/**
 * Trả về nhãn tiếng Việt và màu sắc cho trạng thái thanh toán
 */
function viewPaymentStatusBadge($status)
{
    switch ($status) {
        case 'unpaid':
        case 'cho_thanh_toan':
            return ['label' => 'Chưa thanh toán', 'class' => 'bg-secondary'];
        case 'paid':
            return ['label' => 'Đã thanh toán (COD)', 'class' => 'bg-success'];
        case 'simulated_confirmed':
            return ['label' => 'Đã xác nhận thanh toán mô phỏng', 'class' => 'bg-info text-dark'];
        case 'failed':
            return ['label' => 'Thất bại', 'class' => 'bg-danger'];
        default:
            return ['label' => 'Chưa thanh toán', 'class' => 'bg-secondary'];
    }
}
