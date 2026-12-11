<?php
/**
 * Model Tổng quan & Thống kê phía Admin
 * Bảng sử dụng: products, categories, orders, users, roles, payments, order_assignments
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Lấy 6 chỉ số thống kê tổng quan cho trang Dashboard Admin
 * Quy tắc tính Tổng doanh thu (đồng nhất với biểu đồ doanh thu theo ngày):
 * - Chỉ tính đơn hàng đã giao thành công (status = 'delivered'), không tính đơn đã hủy
 * - Chỉ tính đơn có bản ghi thanh toán mới nhất ở trạng thái đã thanh toán ('paid' hoặc 'simulated_confirmed')
 * - Join đúng 1 bản ghi thanh toán mới nhất để không bao giờ tính trùng doanh thu
 */
function getDashboardStats()
{
    $sqlRevenue = "SELECT COALESCE(SUM(o.total_amount), 0)
                   FROM orders o
                   INNER JOIN payments p ON p.payment_id = (
                       SELECT MAX(p2.payment_id)
                       FROM payments p2
                       WHERE p2.order_id = o.order_id
                   )
                   WHERE o.status = 'delivered'
                     AND p.status IN ('paid', 'simulated_confirmed')";

    $sqlCustomers = "SELECT COUNT(*)
                     FROM users u
                     INNER JOIN roles r ON r.role_id = u.role_id
                     WHERE r.role_name = 'customer'";

    $sqlEmployees = "SELECT COUNT(*)
                     FROM users u
                     INNER JOIN roles r ON r.role_id = u.role_id
                     WHERE r.role_name = 'employee'";

    return [
        'total_products'   => (int) pdo_query_value("SELECT COUNT(*) FROM products"),
        'total_categories' => (int) pdo_query_value("SELECT COUNT(*) FROM categories"),
        'total_orders'     => (int) pdo_query_value("SELECT COUNT(*) FROM orders"),
        'total_customers'  => (int) pdo_query_value($sqlCustomers),
        'total_employees'  => (int) pdo_query_value($sqlEmployees),
        'total_revenue'    => (float) (pdo_query_value($sqlRevenue) ?? 0),
    ];
}

/**
 * Lấy doanh thu thực thu theo ngày thanh toán thực tế (dùng cùng quy tắc thực thu với getDashboardStats)
 * - Ưu tiên nhóm theo ngày xác nhận thanh toán (p.paid_at), dự phòng o.ordered_at nếu bản ghi cũ chưa có paid_at
 * - Không tính đơn đã hủy và không tính trùng khi 1 đơn có nhiều bản ghi thanh toán
 */
function getRevenueByDay($days = 7)
{
    $days = max(1, (int) $days);

    $sql = "SELECT
                DATE(COALESCE(p.paid_at, o.ordered_at)) AS order_date,
                COALESCE(SUM(o.total_amount), 0) AS daily_revenue
            FROM orders o
            INNER JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
            WHERE o.status = 'delivered'
              AND p.status IN ('paid', 'simulated_confirmed')
              AND COALESCE(p.paid_at, o.ordered_at) >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
            GROUP BY DATE(COALESCE(p.paid_at, o.ordered_at))
            ORDER BY order_date ASC";

    return pdo_query($sql);
}

/**
 * Lấy danh sách đơn hàng mới nhất kèm thanh toán và nhân viên phụ trách mới nhất
 */
function getLatestOrders($limit = 8)
{
    $limit = max(1, (int) $limit);

    $sql = "SELECT
                o.order_id AS id,
                o.order_code,
                o.recipient_name AS receiver_name,
                o.total_amount,
                o.status,
                o.ordered_at AS created_at,
                COALESCE(p.status, 'unpaid') AS payment_status,
                u.full_name AS employee_name
            FROM orders o
            LEFT JOIN payments p ON p.payment_id = (
                SELECT MAX(p2.payment_id)
                FROM payments p2
                WHERE p2.order_id = o.order_id
            )
            LEFT JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            LEFT JOIN users u ON u.user_id = oa.employee_id
            ORDER BY o.ordered_at DESC, o.order_id DESC
            LIMIT $limit";

    return pdo_query($sql);
}
