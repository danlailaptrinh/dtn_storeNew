<?php
/**
 * File khởi chạy và điều hướng phía Khách hàng (Client)
 * Phong cách switch-case đơn giản giống DuAnMau
 */

include_once __DIR__ . '/config/view_helpers.php';
include_once __DIR__ . '/config/pdo.php';

if (!defined('APP_PATH')) {
    define('APP_PATH', __DIR__ . '/view');
}

// Lấy đường dẫn hiện tại từ tham số GET ?route=...
$route  = $_GET['route'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!is_string($route) || strlen($route) > 200) {
    http_response_code(400);
    exit('Đường dẫn không hợp lệ');
}

// Điều hướng các đường dẫn cố định bằng switch-case
switch ($route) {
    // 1. Trang chủ
    case '/':
    case '':
        include_once __DIR__ . '/controller/HomeController.php';
        $controller = new HomeController();
        $controller->index();
        break;

    // 2. Danh sách, tìm kiếm & lọc sản phẩm
    case '/products':
        include_once __DIR__ . '/controller/ProductController.php';
        $controller = new ProductController();
        $controller->index();
        break;

    // 3. Đăng nhập, đăng ký, đăng xuất
    case '/login':
        include_once __DIR__ . '/controller/AuthController.php';
        $controller = new AuthController();
        if ($method === 'POST') {
            $controller->login();
        } else {
            $controller->loginForm();
        }
        break;

    case '/register':
        include_once __DIR__ . '/controller/AuthController.php';
        $controller = new AuthController();
        if ($method === 'POST') {
            $controller->register();
        } else {
            $controller->registerForm();
        }
        break;

    case '/logout':
        include_once __DIR__ . '/controller/AuthController.php';
        $controller = new AuthController();
        $controller->logout();
        break;

    // 4. Quản lý thông tin tài khoản cá nhân
    case '/account':
        include_once __DIR__ . '/controller/AccountController.php';
        $controller = new AccountController();
        $controller->profile();
        break;

    case '/account/edit':
        include_once __DIR__ . '/controller/AccountController.php';
        $controller = new AccountController();
        $controller->edit();
        break;

    case '/account/update':
        include_once __DIR__ . '/controller/AccountController.php';
        $controller = new AccountController();
        $controller->update();
        break;

    // 5. Giỏ hàng
    case '/cart':
        include_once __DIR__ . '/controller/CartController.php';
        $controller = new CartController();
        $controller->index();
        break;

    case '/cart/add':
        include_once __DIR__ . '/controller/CartController.php';
        $controller = new CartController();
        $controller->add();
        break;

    case '/cart/update':
        include_once __DIR__ . '/controller/CartController.php';
        $controller = new CartController();
        $controller->update();
        break;

    case '/cart/remove':
        include_once __DIR__ . '/controller/CartController.php';
        $controller = new CartController();
        $controller->remove();
        break;

    // 6. Đặt hàng & Lịch sử đơn hàng
    case '/checkout':
        include_once __DIR__ . '/controller/OrderController.php';
        $controller = new OrderController();
        $controller->checkout();
        break;

    case '/checkout/place':
        include_once __DIR__ . '/controller/OrderController.php';
        $controller = new OrderController();
        $controller->place();
        break;

    case '/orders':
        include_once __DIR__ . '/controller/OrderController.php';
        $controller = new OrderController();
        $controller->history();
        break;

    // 7. Các đường dẫn có tham số động (slug danh mục, slug sản phẩm, ID đơn hàng)
    default:
        $parts = explode('/', trim($route, '/'));

        // Xem sản phẩm theo danh mục: /category/{slug}
        if ($parts[0] === 'category' && count($parts) === 2 && $parts[1] !== '') {
            include_once __DIR__ . '/controller/ProductController.php';
            $controller = new ProductController();
            $controller->category($parts[1]);
            break;
        }

        // Xem chi tiết sản phẩm: /product/{slug}
        if ($parts[0] === 'product' && count($parts) === 2 && $parts[1] !== '') {
            include_once __DIR__ . '/controller/ProductController.php';
            $controller = new ProductController();
            $controller->detail($parts[1]);
            break;
        }

        // Gửi đánh giá sản phẩm: /product/{slug}/review
        if ($parts[0] === 'product' && count($parts) === 3 && $parts[1] !== '' && $parts[2] === 'review') {
            include_once __DIR__ . '/controller/ReviewController.php';
            $controller = new ReviewController();
            $controller->store($parts[1]);
            break;
        }

        // Các thao tác chi tiết đơn hàng theo ID: /orders/{id}[/qr|/qr-confirm|/success|/cancel]
        if ($parts[0] === 'orders' && isset($parts[1]) && ctype_digit($parts[1]) && (int) $parts[1] > 0) {
            $orderId = (int) $parts[1];
            include_once __DIR__ . '/controller/OrderController.php';
            $controller = new OrderController();

            if (count($parts) === 2) {
                $controller->detail($orderId);
                break;
            }

            if (count($parts) === 3) {
                switch ($parts[2]) {
                    case 'qr':
                        $controller->qrPayment($orderId);
                        break 2;
                    case 'qr-confirm':
                        $controller->confirmQr($orderId);
                        break 2;
                    case 'success':
                        $controller->success($orderId);
                        break 2;
                    case 'cancel':
                        $controller->cancel($orderId);
                        break 2;
                }
            }
        }

        // Không khớp đường dẫn nào -> trang 404
        http_response_code(404);
        include APP_PATH . '/errors/404.php';
        break;
}
