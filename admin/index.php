<?php
/**
 * File khởi chạy và điều hướng phía Quản trị viên (Admin)
 * Phong cách switch-case đơn giản giống DuAnMau
 */

include_once __DIR__ . '/../config/view_helpers.php';
include_once __DIR__ . '/../config/pdo.php';

$route  = $_GET['route'] ?? '/admin';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!is_string($route) || strlen($route) > 200) {
    http_response_code(400);
    exit('Đường dẫn không hợp lệ');
}

// 1. Xử lý đăng xuất từ trang Admin
if ($route === '/logout') {
    if ($method === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        setFlash('success', 'Đã đăng xuất thành công.');
    }
    header('Location: ' . viewUrl('/'));
    exit;
}

// 2. Bắt buộc đăng nhập với vai trò Admin
requireRole('admin');

// 3. Điều hướng các đường dẫn cố định bằng switch-case
switch ($route) {
    // --- TỔNG QUAN (DASHBOARD) ---
    case '/admin':
    case '/admin/':
        include_once __DIR__ . '/controller/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;

    // --- QUẢN LÝ DANH MỤC ---
    case '/admin/categories':
        include_once __DIR__ . '/controller/CategoryController.php';
        $controller = new CategoryController();
        $controller->index();
        break;

    case '/admin/categories/create':
        include_once __DIR__ . '/controller/CategoryController.php';
        $controller = new CategoryController();
        $controller->create();
        break;

    case '/admin/categories/store':
        include_once __DIR__ . '/controller/CategoryController.php';
        $controller = new CategoryController();
        $controller->store();
        break;

    case '/admin/categories/delete':
        include_once __DIR__ . '/controller/CategoryController.php';
        $controller = new CategoryController();
        $controller->delete();
        break;

    // --- QUẢN LÝ SẢN PHẨM ---
    case '/admin/products':
        include_once __DIR__ . '/controller/ProductController.php';
        $controller = new ProductController();
        $controller->index();
        break;

    case '/admin/products/create':
        include_once __DIR__ . '/controller/ProductController.php';
        $controller = new ProductController();
        $controller->create();
        break;

    case '/admin/products/store':
        include_once __DIR__ . '/controller/ProductController.php';
        $controller = new ProductController();
        $controller->store();
        break;

    case '/admin/products/delete':
        include_once __DIR__ . '/controller/ProductController.php';
        $controller = new ProductController();
        $controller->delete();
        break;

    // --- QUẢN LÝ BIẾN THỂ ---
    case '/admin/variants/delete':
        include_once __DIR__ . '/controller/ProductVariantController.php';
        $controller = new ProductVariantController();
        $controller->delete();
        break;

    // --- QUẢN LÝ NGƯỜI DÙNG & NHÂN VIÊN ---
    case '/admin/users':
    case '/admin/user':
        include_once __DIR__ . '/controller/UserController.php';
        $controller = new UserController();
        $controller->index();
        break;

    case '/admin/users/create':
        include_once __DIR__ . '/controller/UserController.php';
        $controller = new UserController();
        $controller->create();
        break;

    case '/admin/users/store':
        include_once __DIR__ . '/controller/UserController.php';
        $controller = new UserController();
        $controller->store();
        break;

    case '/admin/users/update-role':
        include_once __DIR__ . '/controller/UserController.php';
        $controller = new UserController();
        $controller->updateRole();
        break;

    case '/admin/users/toggle-status':
        include_once __DIR__ . '/controller/UserController.php';
        $controller = new UserController();
        $controller->toggleStatus();
        break;

    // --- QUẢN LÝ ĐƠN HÀNG ---
    case '/admin/orders':
        include_once __DIR__ . '/controller/OrderController.php';
        $controller = new OrderController();
        $controller->index();
        break;

    // --- QUẢN LÝ ĐÁNH GIÁ ---
    case '/admin/reviews':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->index();
        break;

    case '/admin/reviews/toggle-status':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->toggleStatus();
        break;

    case '/admin/reviews/delete':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->delete();
        break;

    case '/admin/reviews/reply-update':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->updateReply();
        break;

    case '/admin/reviews/reply-delete':
        include_once __DIR__ . '/controller/ReviewController.php';
        $controller = new ReviewController();
        $controller->deleteReply();
        break;

    // --- CÁC ĐƯỜNG DẪN CÓ THAM SỐ ID ĐỘNG ---
    default:
        $parts   = explode('/', trim($route, '/'));
        $handled = false;

        if (($parts[0] ?? '') === 'admin') {
            $section = $parts[1] ?? '';

            // 1. Danh mục: /admin/categories/edit/{id}, /admin/categories/update/{id}
            if ($section === 'categories' && count($parts) === 4 && ctype_digit($parts[3]) && (int) $parts[3] > 0) {
                $id = (int) $parts[3];
                include_once __DIR__ . '/controller/CategoryController.php';
                $controller = new CategoryController();
                if ($parts[2] === 'edit') {
                    $controller->edit($id);
                    $handled = true;
                } elseif ($parts[2] === 'update') {
                    $controller->update($id);
                    $handled = true;
                }
            }

            // 2. Sản phẩm: edit/{id}, update/{id}, {id}/images[/upload|/primary|/delete], {id}/variants[/store]
            elseif ($section === 'products') {
                if (count($parts) === 4 && in_array($parts[2], ['edit', 'update'], true) && ctype_digit($parts[3]) && (int) $parts[3] > 0) {
                    $id = (int) $parts[3];
                    include_once __DIR__ . '/controller/ProductController.php';
                    $controller = new ProductController();
                    if ($parts[2] === 'edit') {
                        $controller->edit($id);
                    } else {
                        $controller->update($id);
                    }
                    $handled = true;
                } elseif (isset($parts[2]) && ctype_digit($parts[2]) && (int) $parts[2] > 0) {
                    $id  = (int) $parts[2];
                    $sub = $parts[3] ?? '';

                    if ($sub === 'images') {
                        include_once __DIR__ . '/controller/ProductController.php';
                        $controller = new ProductController();
                        $action     = $parts[4] ?? '';
                        if ($action === '') {
                            $controller->images($id);
                            $handled = true;
                        } elseif ($action === 'upload') {
                            $controller->uploadImages($id);
                            $handled = true;
                        } elseif ($action === 'primary') {
                            $controller->setPrimaryImage($id);
                            $handled = true;
                        } elseif ($action === 'delete') {
                            $controller->deleteImage($id);
                            $handled = true;
                        }
                    } elseif ($sub === 'variants') {
                        include_once __DIR__ . '/controller/ProductVariantController.php';
                        $controller = new ProductVariantController();
                        $action     = $parts[4] ?? '';
                        if ($action === '') {
                            $controller->index($id);
                            $handled = true;
                        } elseif ($action === 'store') {
                            $controller->store($id);
                            $handled = true;
                        }
                    }
                }
            }

            // 3. Biến thể: /admin/variants/edit/{id}, /admin/variants/update/{id}
            elseif ($section === 'variants' && count($parts) === 4 && ctype_digit($parts[3]) && (int) $parts[3] > 0) {
                $id = (int) $parts[3];
                include_once __DIR__ . '/controller/ProductVariantController.php';
                $controller = new ProductVariantController();
                if ($parts[2] === 'edit') {
                    $controller->edit($id);
                    $handled = true;
                } elseif ($parts[2] === 'update') {
                    $controller->update($id);
                    $handled = true;
                }
            }

            // 4. Người dùng: /admin/users/{id}
            elseif (($section === 'users' || $section === 'user') && count($parts) === 3 && ctype_digit($parts[2]) && (int) $parts[2] > 0) {
                include_once __DIR__ . '/controller/UserController.php';
                $controller = new UserController();
                $controller->detail((int) $parts[2]);
                $handled = true;
            }

            // 5. Đơn hàng: /admin/orders/{id}, /admin/orders/{id}/{status|payment|assign}
            elseif ($section === 'orders' && isset($parts[2]) && ctype_digit($parts[2]) && (int) $parts[2] > 0) {
                $id = (int) $parts[2];
                include_once __DIR__ . '/controller/OrderController.php';
                $controller = new OrderController();
                if (count($parts) === 3) {
                    $controller->detail($id);
                    $handled = true;
                } elseif (count($parts) === 4) {
                    if ($parts[3] === 'status') {
                        $controller->updateStatus($id);
                        $handled = true;
                    } elseif ($parts[3] === 'payment') {
                        $controller->updatePayment($id);
                        $handled = true;
                    } elseif ($parts[3] === 'assign') {
                        $controller->assign($id);
                        $handled = true;
                    }
                }
            }
        }

        // Không tìm thấy route phù hợp -> hiển thị trang 404 trong giao diện Admin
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
                    <p class="text-muted small mb-4">Đường dẫn <code><?= viewE($route) ?></code> không tồn tại trong hệ thống quản trị.</p>
                    <a href="<?= viewUrl('/admin') ?>" class="btn btn-dtd">Quay về Tổng quan</a>
                </div>
            </div>
            <?php
            include __DIR__ . '/view/layout/footer.php';
        }
        break;
}
