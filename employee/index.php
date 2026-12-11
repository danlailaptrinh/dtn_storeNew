<?php
/**
 * File khởi chạy và điều hướng phía Nhân viên (Employee)
 * Phong cách switch-case đơn giản giống DuAnMau
 */

include_once __DIR__ . '/../config/view_helpers.php';
include_once __DIR__ . '/../config/pdo.php';

// Chỉ cho phép Nhân viên (hoặc Admin) truy cập khu vực Employee
requireRole(['admin', 'employee']);

$route = $_GET['route'] ?? '/employee';
if (!is_string($route) || strlen($route) > 200) {
    http_response_code(400);
    exit('Đường dẫn không hợp lệ');
}

switch ($route) {
    // 1. Tổng quan công việc nhân viên
    case '/employee':
    case '/employee/':
        include_once __DIR__ . '/controller/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;

    // 2. Danh sách đơn hàng được phân công cho nhân viên
    case '/employee/orders':
        include_once __DIR__ . '/controller/OrderController.php';
        $controller = new OrderController();
        $controller->index();
        break;

    // 3. Danh sách & trả lời đánh giá khách hàng thuộc đơn nhân viên phụ trách
    case '/employee/reviews':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->index();
        break;

    case '/employee/reviews/reply':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->reply();
        break;

    case '/employee/reviews/reply-delete':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->deleteReply();
        break;

    // 4. Các đường dẫn đơn hàng có ID động
    default:
        $parts   = explode('/', trim($route, '/'));
        $handled = false;

        // Chi tiết đơn hàng: /employee/orders/{id}
        if (($parts[0] ?? '') === 'employee' && ($parts[1] ?? '') === 'orders' && isset($parts[2]) && ctype_digit($parts[2]) && (int) $parts[2] > 0) {
            $orderId = (int) $parts[2];
            include_once __DIR__ . '/controller/OrderController.php';
            $controller = new OrderController();

            if (count($parts) === 3) {
                $controller->detail($orderId);
                $handled = true;
            } elseif (count($parts) === 4 && $parts[3] === 'status') {
                $controller->updateStatus($orderId);
                $handled = true;
            }
        }

        if (!$handled) {
            http_response_code(404);
            $activeMenu  = '';
            $currentUser = viewGetUser();
            $pageTitle   = '404 - Không tìm thấy trang | ' . APP_NAME;
            include __DIR__ . '/view/layout/header.php';
            ?>
            <div class="card border-0 shadow-sm my-3">
                <div class="card-body p-4 p-md-5 text-center">
                    <span class="badge bg-danger mb-3 px-3 py-2">HTTP 404</span>
                    <h1 class="h4 fw-bold mb-2">Không tìm thấy trang yêu cầu</h1>
                    <p class="text-muted small mb-4">Đường dẫn <code><?= viewE($route) ?></code> không tồn tại trong khu vực Nhân viên.</p>
                    <a href="<?= viewUrl('/employee') ?>" class="btn btn-primary">Quay về Tổng quan công việc</a>
                </div>
            </div>
            <?php
            include __DIR__ . '/view/layout/footer.php';
        }
        break;
}
