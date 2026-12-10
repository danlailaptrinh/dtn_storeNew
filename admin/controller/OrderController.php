<?php
/**
 * Controller Quản lý Đơn hàng phía Admin
 * Hỗ trợ: xem danh sách, lọc, xem chi tiết, cập nhật trạng thái đơn, cập nhật thanh toán COD, phân công nhân viên
 */
include_once __DIR__ . '/../model/Order.php';

class OrderController
{
    /**
     * Hiển thị danh sách đơn hàng có tìm kiếm, lọc và phân trang
     */
    public function index()
    {
        $filters = [
            'keyword'        => trim((string) ($_GET['keyword'] ?? '')),
            'status'         => trim((string) ($_GET['status'] ?? '')),
            'payment_status' => trim((string) ($_GET['payment_status'] ?? '')),
            'assignment'     => trim((string) ($_GET['assignment'] ?? '')),
        ];

        $limit       = 10;
        $totalItems  = countAdminOrders($filters['keyword'], $filters['status'], $filters['payment_status'], $filters['assignment']);
        $totalPages  = max(1, (int) ceil($totalItems / $limit));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $limit;

        $orders      = getAdminOrders($filters['keyword'], $filters['status'], $filters['payment_status'], $filters['assignment'], $limit, $offset);
        $pageTitle   = 'Quản lý đơn hàng | ' . APP_NAME;
        $activeMenu  = 'orders';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/orders/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị chi tiết đơn hàng
     */
    public function detail($id)
    {
        $data = getAdminOrderById($id);
        if (!$data) {
            setFlash('danger', 'Không tìm thấy đơn hàng.');
            header('Location: ' . viewUrl('/admin/orders'));
            exit;
        }

        $order             = $data['order'];
        $details           = $data['details'];
        $assignmentHistory = $data['assignmentHistory'];
        $employees         = $data['employees'];

        $pageTitle   = 'Chi tiết đơn #' . $order['order_code'] . ' | ' . APP_NAME;
        $activeMenu  = 'orders';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/orders/detail.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Cập nhật trạng thái xử lý đơn hàng (/admin/orders/{id}/status)
     */
    public function updateStatus($id)
    {
        $detailUrl = viewUrl('/admin/orders/' . (int) $id);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $detailUrl);
            exit;
        }

        $newStatus   = trim((string) ($_POST['status'] ?? ''));
        $currentUser = viewGetUser();
        $adminId     = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        $result = updateOrderStatusByAdmin($id, $newStatus, $adminId, 'Admin cập nhật trạng thái');
        setFlash($result['success'] ? 'success' : 'danger', $result['message']);

        header('Location: ' . $detailUrl);
        exit;
    }

    /**
     * Cập nhật trạng thái thanh toán COD (/admin/orders/{id}/payment)
     */
    public function updatePayment($id)
    {
        $detailUrl = viewUrl('/admin/orders/' . (int) $id);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $detailUrl);
            exit;
        }

        $newPaymentStatus = trim((string) ($_POST['payment_status'] ?? ''));
        $result           = updateCodPaymentStatus($id, $newPaymentStatus);

        setFlash($result['success'] ? 'success' : 'danger', $result['message']);
        header('Location: ' . $detailUrl);
        exit;
    }

    /**
     * Phân công hoặc chuyển giao đơn hàng cho nhân viên (/admin/orders/{id}/assign)
     */
    public function assign($id)
    {
        $detailUrl = viewUrl('/admin/orders/' . (int) $id);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $detailUrl);
            exit;
        }

        $employeeId  = (int) ($_POST['employee_id'] ?? 0);
        $note        = trim((string) ($_POST['note'] ?? ''));
        $currentUser = viewGetUser();
        $adminId     = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        if ($employeeId <= 0) {
            setFlash('danger', 'Vui lòng chọn nhân viên phụ trách.');
            header('Location: ' . $detailUrl);
            exit;
        }

        $result = assignOrderToEmployee($id, $employeeId, $adminId, $note);
        setFlash($result['success'] ? 'success' : 'danger', $result['message']);

        header('Location: ' . $detailUrl);
        exit;
    }
}
