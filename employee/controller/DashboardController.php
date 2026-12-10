<?php
/**
 * Controller Tổng quan công việc phía Nhân viên (Employee)
 */
include_once __DIR__ . '/../model/Dashboard.php';

class DashboardController
{
    /**
     * Hiển thị thống kê đơn hàng đang phụ trách và danh sách đơn mới được giao
     */
    public function index()
    {
        $currentUser  = viewGetUser();
        $employeeId   = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);
        $stats        = getEmployeeDashboardStats($employeeId);
        $recentOrders = getEmployeeRecentOrders($employeeId, 8);

        $pageTitle  = 'Tổng quan công việc | ' . APP_NAME;
        $activeMenu = 'dashboard';

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/dashboard.php';
        include __DIR__ . '/../view/layout/footer.php';
    }
}
