<?php
/**
 * Model Quản lý Đơn hàng phía Nhân viên (Employee)
 * Bảng sử dụng: orders, order_details, order_assignments, order_status_history, payments, users, product_variants
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Xây dựng điều kiện lọc đơn hàng thuộc quyền xử lý của nhân viên
 */
function buildEmployeeOrderWhere($employeeId, $keyword, $status)
{
    $where  = "WHERE oa.employee_id = ?";
    $params = [(int) $employeeId];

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

    return [$where, $params];
}

/**
 * Lấy danh sách đơn hàng được phân công cho nhân viên (có lọc và phân trang)
 */
function getEmployeeOrders($employeeId, $keyword = '', $status = '', $limit = 10, $offset = 0)
{
    $limit  = max(1, (int) $limit);
    $offset = max(0, (int) $offset);

    [$where, $params] = buildEmployeeOrderWhere($employeeId, $keyword, $status);

    $sql = "SELECT
                o.order_id AS id,
                o.order_code,
                o.recipient_name AS receiver_name,
                o.recipient_phone AS receiver_phone,
                o.total_amount,
                o.status,
                oa.assigned_at,
                COALESCE(p.method, 'cod') AS payment_method,
                COALESCE(p.status, 'unpaid') AS payment_status
            FROM orders o
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            LEFT JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
            $where
            ORDER BY oa.assigned_at DESC, o.order_id DESC
            LIMIT $limit OFFSET $offset";

    return pdo_query($sql, $params);
}

/**
 * Đếm tổng số đơn hàng được phân công cho nhân viên theo bộ lọc
 */
function countEmployeeOrders($employeeId, $keyword = '', $status = '')
{
    [$where, $params] = buildEmployeeOrderWhere($employeeId, $keyword, $status);

    $sql = "SELECT COUNT(o.order_id)
            FROM orders o
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            $where";

    return (int) pdo_query_value($sql, $params);
}

/**
 * Lấy chi tiết 1 đơn hàng thuộc quyền xử lý của nhân viên
 * Nếu đơn không thuộc nhân viên này sẽ trả về null
 */
function getEmployeeOrderDetail($orderId, $employeeId)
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
                    oa.assigned_at,
                    oa.note AS assignment_note,
                    oa.status AS assignment_status,
                    u_admin.full_name AS assigned_by_name,
                    COALESCE(p.method, 'cod') AS payment_method,
                    COALESCE(p.status, 'unpaid') AS payment_status,
                    p.qr_content AS transfer_content
                 FROM orders o
                 INNER JOIN order_assignments oa ON oa.assignment_id = (
                     SELECT MAX(oa2.assignment_id)
                     FROM order_assignments oa2
                     WHERE oa2.order_id = o.order_id
                 )
                 INNER JOIN users u_admin ON u_admin.user_id = oa.assigned_by_id
                 LEFT JOIN payments p ON p.payment_id = (
                     SELECT MAX(p2.payment_id)
                     FROM payments p2
                     WHERE p2.order_id = o.order_id
                 )
                 WHERE o.order_id = ? AND oa.employee_id = ?
                 LIMIT 1";

    $order = pdo_query_one($sqlOrder, (int) $orderId, (int) $employeeId);
    if (!$order) {
        return null;
    }

    // Danh sách sản phẩm cần giao trong đơn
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

    return [
        'order'   => $order,
        'details' => $details,
    ];
}

/**
 * Nhân viên cập nhật tiến độ xử lý đơn hàng được phân công
 * Quy tắc:
 * - Chỉ cập nhật được đơn đang phân công (status = 'dang_xu_ly') cho chính mình
 * - Chỉ được chuyển tiến độ đi tiếp: pending -> confirmed/shipping/delivered, confirmed -> shipping/delivered, shipping -> delivered
 * - Không được phép hủy đơn (cancelled)
 */
function updateOrderStatusByEmployee($orderId, $employeeId, $newStatus, $note = '')
{
    $allowedNextMap = [
        'pending'   => ['confirmed', 'shipping', 'delivered'],
        'confirmed' => ['shipping', 'delivered'],
        'shipping'  => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        // Kiểm tra đơn hàng và xác minh đúng nhân viên đang phụ trách
        $stmt = $conn->prepare("
            SELECT o.order_id, o.status, oa.assignment_id
            FROM orders o
            INNER JOIN order_assignments oa
                ON oa.order_id = o.order_id
               AND oa.employee_id = ?
               AND oa.status = 'dang_xu_ly'
            WHERE o.order_id = ?
            FOR UPDATE
        ");
        $stmt->execute([(int) $employeeId, (int) $orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Bạn không có quyền cập nhật đơn hàng này.'];
        }

        $oldStatus = $row['status'];
        $allowed   = $allowedNextMap[$oldStatus] ?? [];

        if (!in_array($newStatus, $allowed, true)) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Trạng thái chuyển đổi không hợp lệ đối với nhân viên.'];
        }

        // Cập nhật trạng thái mới cho đơn hàng
        pdo_execute("UPDATE orders SET status = ? WHERE order_id = ?", $newStatus, (int) $orderId);

        // Nếu đã giao hàng thành công thì kết thúc lượt phân công
        if ($newStatus === 'delivered') {
            pdo_execute(
                "UPDATE order_assignments SET status = 'ket_thuc', ended_at = NOW() WHERE assignment_id = ?",
                (int) $row['assignment_id']
            );
        }

        // Ghi lịch sử thay đổi trạng thái
        pdo_execute(
            "INSERT INTO order_status_history (order_id, updated_by_id, old_status, new_status, note)
             VALUES (?, ?, ?, ?, ?)",
            (int) $orderId,
            (int) $employeeId,
            $oldStatus,
            $newStatus,
            $note !== '' ? $note : 'Nhân viên cập nhật tiến độ xử lý'
        );

        $conn->commit();
        return ['success' => true, 'message' => 'Cập nhật tiến độ đơn hàng thành công!'];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi cập nhật trạng thái đơn hàng (Employee): ' . $e->getMessage());
        return ['success' => false, 'message' => 'Không thể cập nhật trạng thái đơn hàng.'];
    }
}
