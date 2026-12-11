<?php
/**
 * Controller Xử lý đơn hàng được phân công phía Nhân viên (Employee)
 */
include_once __DIR__ . '/../model/Order.php';
include_once __DIR__ . '/../model/Review.php';

class OrderController
{
    /**
     * Hiển thị danh sách đơn hàng được phân công cho nhân viên hiện tại
     */
    public function index()
    {
        $currentUser = viewGetUser();
        $employeeId  = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        $assignmentStatus = trim((string) ($_GET['assignment_status'] ?? ''));
        if (!in_array($assignmentStatus, ['', 'dang_xu_ly', 'ket_thuc'], true)) {
            $assignmentStatus = '';
        }

        $filters = [
            'keyword'           => trim((string) ($_GET['keyword'] ?? '')),
            'status'            => trim((string) ($_GET['status'] ?? '')),
            'assignment_status' => $assignmentStatus,
        ];

        $limit       = 10;
        $totalItems  = countEmployeeOrders($employeeId, $filters['keyword'], $filters['status'], $filters['assignment_status']);
        $totalPages  = max(1, (int) ceil($totalItems / $limit));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $limit;

        $orders     = getEmployeeOrders($employeeId, $filters['keyword'], $filters['status'], $limit, $offset, $filters['assignment_status']);
        $pageTitle  = 'Đơn hàng được giao | ' . APP_NAME;
        $activeMenu = 'orders';

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/orders/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị chi tiết 1 đơn hàng được phân công cho nhân viên
     */
    public function detail($orderId)
    {
        $currentUser = viewGetUser();
        $employeeId  = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        $data = getEmployeeOrderDetail($orderId, $employeeId);
        if (!$data) {
            setFlash('danger', 'Không tìm thấy đơn hàng hoặc đơn hàng này không thuộc trách nhiệm của bạn.');
            header('Location: ' . viewUrl('/employee/orders'));
            exit;
        }

        $order        = $data['order'];
        $details      = $data['details'];
        $orderReviews = (($order['status'] ?? '') === 'delivered')
            ? getEmployeeReviewsByOrderId($orderId, $employeeId)
            : [];
        $pageTitle    = 'Xử lý đơn #' . $order['order_code'] . ' | ' . APP_NAME;
        $activeMenu   = 'orders';

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/orders/detail.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Nhân viên cập nhật tiến độ xử lý đơn hàng (/employee/orders/{id}/status)
     */
    public function updateStatus($orderId)
    {
        $detailUrl = viewUrl('/employee/orders/' . (int) $orderId);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $detailUrl);
            exit;
        }

        $currentUser = viewGetUser();
        $employeeId  = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);
        $newStatus   = trim((string) ($_POST['status'] ?? ''));

        $result = updateOrderStatusByEmployee($orderId, $employeeId, $newStatus);
        setFlash($result['success'] ? 'success' : 'danger', $result['message']);

        header('Location: ' . $detailUrl);
        exit;
    }
}
