<?php
/**
 * Model Tổng quan & Thống kê phía Admin
 * Bảng sử dụng: products, categories, orders, users, payments, order_assignments
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Lấy 6 chỉ số thống kê tổng quan cho trang Dashboard Admin
 */
function getDashboardStats()
{
    return [
        'total_products'   => (int) pdo_query_value("SELECT COUNT(*) FROM products"),
        'total_categories' => (int) pdo_query_value("SELECT COUNT(*) FROM categories"),
        'total_orders'     => (int) pdo_query_value("SELECT COUNT(*) FROM orders"),
        'total_customers'  => (int) pdo_query_value("SELECT COUNT(*) FROM users WHERE role_id = 3"),
        'total_employees'  => (int) pdo_query_value("SELECT COUNT(*) FROM users WHERE role_id = 2"),
        'total_revenue'    => (float) (pdo_query_value("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered'") ?? 0),
    ];
}

/**
 * Lấy doanh thu theo ngày của các đơn hàng đã giao (phục vụ biểu đồ Chart.js)
 */
function getRevenueByDay($days = 7)
{
    $days = max(1, (int) $days);

    $sql = "SELECT
                DATE(ordered_at) AS order_date,
                COALESCE(SUM(total_amount), 0) AS daily_revenue
            FROM orders
            WHERE status = 'delivered'
              AND ordered_at >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
            GROUP BY DATE(ordered_at)
            ORDER BY order_date ASC";

    return pdo_query($sql);
}

/**
 * Lấy danh sách đơn hàng mới nhất kèm thanh toán và nhân viên đang phụ trách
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
            LEFT JOIN order_assignments oa
                ON oa.order_id = o.order_id AND oa.status = 'dang_xu_ly'
            LEFT JOIN users u
                ON u.user_id = oa.employee_id
            ORDER BY o.ordered_at DESC, o.order_id DESC
            LIMIT $limit";

    return pdo_query($sql);
}
