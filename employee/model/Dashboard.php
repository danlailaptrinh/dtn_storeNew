<?php
/**
 * Model Tổng quan công việc phía Nhân viên (Employee)
 * Bảng sử dụng: orders, order_assignments, payments
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Lấy thống kê các đơn hàng thuộc trách nhiệm xử lý của nhân viên
 */
function getEmployeeDashboardStats($employeeId)
{
    $employeeId = (int) $employeeId;

    $sql = "SELECT
                SUM(CASE WHEN oa.status = 'dang_xu_ly' AND o.status IN ('pending', 'cho_xac_nhan', 'confirmed', 'shipping') THEN 1 ELSE 0 END) AS total_assigned,
                SUM(CASE WHEN oa.status = 'dang_xu_ly' AND o.status IN ('pending', 'cho_xac_nhan') THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN oa.status = 'dang_xu_ly' AND o.status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
                SUM(CASE WHEN oa.status = 'dang_xu_ly' AND o.status = 'shipping' THEN 1 ELSE 0 END) AS shipping_count,
                SUM(CASE WHEN o.status = 'delivered' THEN 1 ELSE 0 END) AS delivered_count
            FROM orders o
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            WHERE oa.employee_id = ?";

    $row = pdo_query_one($sql, $employeeId);

    return [
        'total_assigned'  => (int) ($row['total_assigned'] ?? 0),
        'pending_count'   => (int) ($row['pending_count'] ?? 0),
        'confirmed_count' => (int) ($row['confirmed_count'] ?? 0),
        'shipping_count'  => (int) ($row['shipping_count'] ?? 0),
        'delivered_count' => (int) ($row['delivered_count'] ?? 0),
    ];
}

/**
 * Lấy danh sách đơn hàng được phân công gần đây nhất cho nhân viên
 */
function getEmployeeRecentOrders($employeeId, $limit = 8)
{
    $limit = max(1, (int) $limit);

    $sql = "SELECT
                o.order_id AS id,
                o.order_code,
                o.recipient_name AS receiver_name,
                o.recipient_phone AS receiver_phone,
                o.total_amount,
                o.status,
                oa.assigned_at,
                oa.status AS assignment_status,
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
            WHERE oa.employee_id = ?
            ORDER BY CASE WHEN oa.status = 'dang_xu_ly' THEN 0 ELSE 1 END ASC, oa.assigned_at DESC, o.order_id DESC
            LIMIT $limit";

    return pdo_query($sql, (int) $employeeId);
}
