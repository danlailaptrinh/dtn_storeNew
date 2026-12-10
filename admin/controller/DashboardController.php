<?php
/**
 * Controller Trang Tổng quan (Dashboard) phía Admin
 */
include_once __DIR__ . '/../model/Dashboard.php';

class DashboardController
{
    /**
     * Hiển thị các thẻ thống kê, biểu đồ doanh thu và danh sách đơn hàng mới nhất
     */
    public function index()
    {
        $stats        = getDashboardStats();
        $revenueChart = getRevenueByDay(14);
        $latestOrders = getLatestOrders(8);

        $pageTitle   = 'Tổng quan hệ thống | ' . APP_NAME;
        $activeMenu  = 'dashboard';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/dashboard.php';
        include __DIR__ . '/../view/layout/footer.php';
    }
}
