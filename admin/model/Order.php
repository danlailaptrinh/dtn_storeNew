<?php
/**
 * Model Quản lý Đơn hàng phía Admin
 * Bảng sử dụng: orders, order_details, payments, order_assignments, order_status_history, users, product_variants
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Xây dựng điều kiện lọc đơn hàng dùng chung cho getAdminOrders và countAdminOrders
 */
function buildAdminOrderWhere($keyword, $status, $paymentStatus, $assignment)
{
    $where  = "WHERE 1 = 1";
    $params = [];

    if ($keyword !== '') {
        $where   .= " AND (o.order_code LIKE ? OR o.recipient_name LIKE ? OR o.recipient_phone LIKE ?)";
        $like     = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($status !== '') {
        $where   .= " AND o.status = ?";
        $params[] = $status;
    }

    if ($paymentStatus !== '') {
        $where   .= " AND COALESCE(p.status, 'unpaid') = ?";
        $params[] = $paymentStatus;
    }

    if ($assignment === 'assigned') {
        $where .= " AND oa.assignment_id IS NOT NULL";
    } elseif ($assignment === 'unassigned') {
        $where .= " AND oa.assignment_id IS NULL";
    }

    return [$where, $params];
}

/**
 * Lấy danh sách đơn hàng phía Admin (có lọc và phân trang)
 */
function getAdminOrders($keyword = '', $status = '', $paymentStatus = '', $assignment = '', $limit = 10, $offset = 0)
{
    $limit  = max(1, (int) $limit);
    $offset = max(0, (int) $offset);

    [$where, $params] = buildAdminOrderWhere($keyword, $status, $paymentStatus, $assignment);

    $sql = "SELECT
                o.order_id AS id,
                o.order_code,
                o.recipient_name AS receiver_name,
                o.recipient_phone AS receiver_phone,
                o.total_amount,
                o.status,
                o.ordered_at AS created_at,
                COALESCE(p.method, 'cod') AS payment_method,
                COALESCE(p.status, 'unpaid') AS payment_status,
                u.full_name AS active_employee_name
            FROM orders o
            LEFT JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
            LEFT JOIN order_assignments oa
                ON oa.order_id = o.order_id AND oa.status = 'dang_xu_ly'
            LEFT JOIN users u
                ON u.user_id = oa.employee_id
            $where
            ORDER BY o.ordered_at DESC, o.order_id DESC
            LIMIT $limit OFFSET $offset";

    return pdo_query($sql, $params);
}

/**
 * Đếm tổng số đơn hàng khớp bộ lọc để tính phân trang
 */
function countAdminOrders($keyword = '', $status = '', $paymentStatus = '', $assignment = '')
{
    [$where, $params] = buildAdminOrderWhere($keyword, $status, $paymentStatus, $assignment);

    $sql = "SELECT COUNT(o.order_id)
            FROM orders o
            LEFT JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
            LEFT JOIN order_assignments oa
                ON oa.order_id = o.order_id AND oa.status = 'dang_xu_ly'
            $where";

    return (int) pdo_query_value($sql, $params);
}

/**
 * Lấy toàn bộ dữ liệu cho trang Chi tiết đơn hàng Admin:
 * - Thông tin đơn hàng, khách hàng, thanh toán, nhân viên đang phụ trách
 * - Danh sách sản phẩm trong đơn
 * - Lịch sử phân công nhân viên
 * - Danh sách nhân viên đang hoạt động để chọn phân công
 */
function getAdminOrderById($orderId)
{
    $sqlOrder = "SELECT
                    o.order_id AS id,
                    o.order_code,
                    o.recipient_name AS receiver_name,
                    o.recipient_phone AS receiver_phone,
                    o.shipping_address,
                    o.total_amount,
                    o.status,
                    o.ordered_at AS created_at,
                    o.note,
                    u_cust.full_name AS customer_name,
                    u_cust.email AS customer_email,
                    COALESCE(p.method, 'cod') AS payment_method,
                    COALESCE(p.status, 'unpaid') AS payment_status,
                    p.qr_content AS transfer_content,
                    p.paid_at AS payment_confirmed_at,
                    p.note AS payment_note,
                    oa.employee_id AS active_employee_id,
                    u_emp.full_name AS active_employee_name,
                    u_emp.email AS active_employee_email
                 FROM orders o
                 INNER JOIN users u_cust ON u_cust.user_id = o.user_id
                 LEFT JOIN payments p ON p.payment_id = (
                     SELECT MAX(p2.payment_id)
                     FROM payments p2
                     WHERE p2.order_id = o.order_id
                 )
                 LEFT JOIN order_assignments oa
                     ON oa.order_id = o.order_id AND oa.status = 'dang_xu_ly'
                 LEFT JOIN users u_emp
                     ON u_emp.user_id = oa.employee_id
                 WHERE o.order_id = ?
                 LIMIT 1";

    $order = pdo_query_one($sqlOrder, (int) $orderId);
    if (!$order) {
        return null;
    }

    // Danh sách sản phẩm snapshot trong đơn
    $sqlDetails = "SELECT
                       od.order_detail_id AS id,
                       od.variant_id,
                       od.product_name,
                       od.category_name,
                       od.configuration,
                       od.unit_price,
                       od.quantity,
                       od.line_total AS subtotal,
                       od.product_image,
                       CONCAT(pv.ram, 'GB') AS ram,
                       CONCAT(pv.storage, 'GB') AS storage,
                       pv.color
                   FROM order_details od
                   LEFT JOIN product_variants pv ON pv.variant_id = od.variant_id
                   WHERE od.order_id = ?
                   ORDER BY od.order_detail_id ASC";
    $details = pdo_query($sqlDetails, (int) $orderId);

    // Lịch sử phân công nhân viên
    $sqlHistory = "SELECT
                       oa.assignment_id AS id,
                       oa.assigned_at,
                       oa.ended_at AS unassigned_at,
                       oa.note,
                       CASE WHEN oa.status = 'dang_xu_ly' THEN 1 ELSE 0 END AS is_active,
                       u_emp.full_name AS employee_name,
                       u_emp.email AS employee_email,
                       u_admin.full_name AS assigned_by_name
                   FROM order_assignments oa
                   INNER JOIN users u_emp ON u_emp.user_id = oa.employee_id
                   INNER JOIN users u_admin ON u_admin.user_id = oa.assigned_by_id
                   WHERE oa.order_id = ?
                   ORDER BY oa.assigned_at DESC, oa.assignment_id DESC";
    $assignmentHistory = pdo_query($sqlHistory, (int) $orderId);

    // Danh sách nhân viên đang hoạt động (role_id = 2)
    $sqlEmployees = "SELECT user_id AS id, full_name, email
                     FROM users
                     WHERE role_id = 2 AND status IN ('1', 'hoat_dong')
                     ORDER BY full_name ASC";
    $employees = pdo_query($sqlEmployees);

    return [
        'order'             => $order,
        'details'           => $details,
        'assignmentHistory' => $assignmentHistory,
        'employees'         => $employees,
    ];
}

/**
 * Admin cập nhật trạng thái xử lý đơn hàng trong Transaction
 * - Kiểm tra quy tắc chuyển trạng thái hợp lệ
 * - Tự động hoàn trả tồn kho (chỉ 1 lần) nếu chuyển sang 'cancelled'
 * - Tự động kết thúc phân công nếu đơn hoàn tất hoặc đã hủy
 * - Ghi log vào bảng order_status_history
 */
function updateOrderStatusByAdmin($orderId, $newStatus, $adminId, $note = '')
{
    $allowedNextMap = [
        'pending'   => ['confirmed', 'shipping', 'delivered', 'cancelled'],
        'confirmed' => ['shipping', 'delivered', 'cancelled'],
        'shipping'  => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("SELECT order_id, status FROM orders WHERE order_id = ? FOR UPDATE");
        $stmt->execute([(int) $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không tìm thấy đơn hàng.'];
        }

        $oldStatus = $order['status'];
        $allowed   = $allowedNextMap[$oldStatus] ?? [];

        if (!in_array($newStatus, $allowed, true)) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không thể chuyển trạng thái đơn hàng theo hướng này.'];
        }

        // Cập nhật trạng thái mới cho đơn hàng
        pdo_execute("UPDATE orders SET status = ? WHERE order_id = ?", $newStatus, (int) $orderId);

        // Nếu hủy đơn (từ trạng thái chưa hủy) thì hoàn lại tồn kho
        if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
            $items = pdo_query("SELECT variant_id, quantity FROM order_details WHERE order_id = ?", (int) $orderId);
            foreach ($items as $item) {
                pdo_execute(
                    "UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE variant_id = ?",
                    (int) $item['quantity'],
                    (int) $item['variant_id']
                );
            }
        }

        // Nếu đơn đã kết thúc (đã giao hoặc đã hủy) thì đóng phân công đang hoạt động
        if (in_array($newStatus, ['delivered', 'cancelled'], true)) {
            pdo_execute(
                "UPDATE order_assignments SET status = 'ket_thuc', ended_at = NOW() WHERE order_id = ? AND status = 'dang_xu_ly'",
                (int) $orderId
            );
        }

        // Ghi lịch sử thay đổi trạng thái
        pdo_execute(
            "INSERT INTO order_status_history (order_id, updated_by_id, old_status, new_status, note)
             VALUES (?, ?, ?, ?, ?)",
            (int) $orderId,
            (int) $adminId,
            $oldStatus,
            $newStatus,
            $note !== '' ? $note : null
        );

        $conn->commit();
        return ['success' => true, 'message' => 'Cập nhật trạng thái đơn hàng thành công!'];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi cập nhật trạng thái đơn hàng (Admin): ' . $e->getMessage());
        return ['success' => false, 'message' => 'Cập nhật trạng thái thất bại.'];
    }
}

/**
 * Admin cập nhật trạng thái thanh toán cho đơn COD (unpaid <-> paid)
 */
function updateCodPaymentStatus($orderId, $newPaymentStatus)
{
    if (!in_array($newPaymentStatus, ['unpaid', 'paid'], true)) {
        return ['success' => false, 'message' => 'Trạng thái thanh toán không hợp lệ.'];
    }

    $order = pdo_query_one("SELECT order_id, total_amount, status FROM orders WHERE order_id = ? LIMIT 1", (int) $orderId);
    if (!$order) {
        return ['success' => false, 'message' => 'Không tìm thấy đơn hàng.'];
    }

    $payment = pdo_query_one("SELECT * FROM payments WHERE order_id = ? ORDER BY payment_id DESC LIMIT 1", (int) $orderId);

    if ($payment && $payment['method'] !== 'cod') {
        return ['success' => false, 'message' => 'Chỉ có thể cập nhật thanh toán thủ công cho đơn COD.'];
    }

    if ($order['status'] === 'cancelled' && $newPaymentStatus === 'paid') {
        return ['success' => false, 'message' => 'Đơn hàng đã hủy nên không thể xác nhận thu tiền COD.'];
    }

    if ($payment) {
        if ($newPaymentStatus === 'paid') {
            pdo_execute(
                "UPDATE payments SET status = 'paid', paid_at = NOW(), note = 'Admin xác nhận đã thu tiền COD' WHERE payment_id = ?",
                (int) $payment['payment_id']
            );
        } else {
            pdo_execute(
                "UPDATE payments SET status = 'unpaid', paid_at = NULL, note = 'Admin đặt lại trạng thái chưa thanh toán COD' WHERE payment_id = ?",
                (int) $payment['payment_id']
            );
        }
    } else {
        // Nếu đơn cũ chưa có dòng thanh toán thì tạo mới bản ghi COD
        $paidAt = ($newPaymentStatus === 'paid') ? date('Y-m-d H:i:s') : null;
        pdo_execute(
            "INSERT INTO payments (order_id, method, amount, status, paid_at, is_simulated, note)
             VALUES (?, 'cod', ?, ?, ?, 0, 'Tạo bản ghi thanh toán COD từ Admin')",
            (int) $orderId,
            (float) $order['total_amount'],
            $newPaymentStatus,
            $paidAt
        );
    }

    return ['success' => true, 'message' => 'Cập nhật trạng thái thanh toán COD thành công!'];
}

/**
 * Admin phân công hoặc chuyển giao đơn hàng cho nhân viên trong Transaction
 */
function assignOrderToEmployee($orderId, $employeeId, $adminId, $note = '')
{
    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        $order = pdo_query_one("SELECT order_id, status FROM orders WHERE order_id = ? LIMIT 1", (int) $orderId);
        if (!$order) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không tìm thấy đơn hàng.'];
        }

        if (in_array($order['status'], ['delivered', 'cancelled'], true)) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không thể phân công đơn hàng đã kết thúc.'];
        }

        // Kiểm tra nhân viên tồn tại, đúng vai trò employee và đang hoạt động
        $employee = pdo_query_one(
            "SELECT user_id FROM users WHERE user_id = ? AND role_id = 2 AND status IN ('1', 'hoat_dong') LIMIT 1",
            (int) $employeeId
        );
        if (!$employee) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Nhân viên được chọn không hợp lệ hoặc đang bị khóa.'];
        }

        // Đóng phân công đang hoạt động cũ (nếu có) để thỏa mãn khóa duy nhất uq_active_order_assignment
        pdo_execute(
            "UPDATE order_assignments SET status = 'ket_thuc', ended_at = NOW() WHERE order_id = ? AND status = 'dang_xu_ly'",
            (int) $orderId
        );

        // Tạo phân công mới
        pdo_execute(
            "INSERT INTO order_assignments (order_id, employee_id, assigned_by_id, status, note)
             VALUES (?, ?, ?, 'dang_xu_ly', ?)",
            (int) $orderId,
            (int) $employeeId,
            (int) $adminId,
            $note !== '' ? $note : null
        );

        $conn->commit();
        return ['success' => true, 'message' => 'Phân công nhân viên xử lý đơn hàng thành công!'];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi phân công nhân viên: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Không thể phân công nhân viên. Vui lòng thử lại.'];
    }
}
