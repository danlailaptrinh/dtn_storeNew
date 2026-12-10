<?php
/**
 * Controller Trang chủ phía Khách hàng (Client)
 */
include_once __DIR__ . '/../model/Category.php';
include_once __DIR__ . '/../model/Product.php';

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

        $pageTitle = APP_NAME . ' - Hệ thống bán lẻ điện thoại chính hãng';

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/home.php';
        include APP_PATH . '/client/layout/footer.php';
    }
}
