<?php
/**
 * Controller Trang chủ phía Khách hàng (Client)
 */
include_once __DIR__ . '/../model/Category.php';
include_once __DIR__ . '/../model/Product.php';
include_once __DIR__ . '/../model/Review.php';

class HomeController
{
    /**
     * Hiển thị Trang chủ (danh mục, sản phẩm nổi bật, khuyến mãi, mới nhất, bán chạy)
     */
    public function index()
    {
        $navCategories       = getVisibleCategories();
        $featuredProducts    = getFeaturedProducts(8);
        $promoProducts       = getPromoProducts(8);
        $newestProducts      = getNewestProducts(8);
        $bestSellingProducts = getBestSellingProducts(8);

        // Kiểm tra sản phẩm từ đơn đã giao thành công mà khách hàng chưa đánh giá
        $pendingReviewProducts = [];
        if (isLoggedIn()) {
            $sessionUser = viewGetUser();
            $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
            if ($userId > 0) {
                $pendingReviewProducts = getPendingReviewProductsByUserId($userId);
            }
        }

        $pageTitle = APP_NAME . ' - Hệ thống bán lẻ điện thoại chính hãng';

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/home.php';
        include APP_PATH . '/client/layout/footer.php';
    }
}
