<?php
/**
 * Controller Sản phẩm phía Khách hàng (Client)
 * Xử lý: danh sách, tìm kiếm, lọc theo danh mục/giá, sắp xếp, chi tiết sản phẩm
 */
include_once __DIR__ . '/../model/Category.php';
include_once __DIR__ . '/../model/Product.php';
include_once __DIR__ . '/../model/ProductVariant.php';
include_once __DIR__ . '/../model/Review.php';

class ProductController
{
    /**
     * Hiển thị danh sách sản phẩm kèm tìm kiếm, lọc và phân trang (/products)
     */
    public function index()
    {
        $keyword       = trim((string) ($_GET['keyword'] ?? ''));
        $selectedCatId = max(0, (int) ($_GET['category'] ?? 0));
        $priceRange    = trim((string) ($_GET['price_range'] ?? ''));
        $sort          = trim((string) ($_GET['sort'] ?? 'newest'));

        $allowedSorts = ['newest', 'price_asc', 'price_desc'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'newest';
        }

        $navCategories  = getVisibleCategories();
        $activeCategory = ($selectedCatId > 0) ? getCategoryById($selectedCatId) : null;

        // Nếu người dùng truyền mã danh mục không tồn tại thì bỏ lọc danh mục
        if ($selectedCatId > 0 && !$activeCategory) {
            $selectedCatId = 0;
        }

        // Phân trang (12 sản phẩm / trang)
        $perPage     = 12;
        $totalItems  = countSearchProducts($keyword, $selectedCatId, $priceRange);
        $totalPages  = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $perPage;

        $products = searchProducts($keyword, $selectedCatId, $priceRange, $sort, $perPage, $offset);

        $pageTitle = $activeCategory
            ? ('Điện thoại ' . $activeCategory['name'] . ' | ' . APP_NAME)
            : ('Danh sách điện thoại | ' . APP_NAME);

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/products/index.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Hiển thị sản phẩm theo slug danh mục (/category/{slug})
     */
    public function category($slug)
    {
        $activeCategory = getCategoryBySlug($slug);
        if (!$activeCategory) {
            http_response_code(404);
            include APP_PATH . '/errors/404.php';
            return;
        }

        $keyword       = trim((string) ($_GET['keyword'] ?? ''));
        $selectedCatId = (int) $activeCategory['id'];
        $priceRange    = trim((string) ($_GET['price_range'] ?? ''));
        $sort          = trim((string) ($_GET['sort'] ?? 'newest'));

        $allowedSorts = ['newest', 'price_asc', 'price_desc'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'newest';
        }

        $navCategories = getVisibleCategories();

        // Phân trang
        $perPage     = 12;
        $totalItems  = countSearchProducts($keyword, $selectedCatId, $priceRange);
        $totalPages  = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $perPage;

        $products  = searchProducts($keyword, $selectedCatId, $priceRange, $sort, $perPage, $offset);
        $pageTitle = 'Điện thoại ' . $activeCategory['name'] . ' | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/products/index.php';
        include APP_PATH . '/client/layout/footer.php';
    }

    /**
     * Hiển thị chi tiết sản phẩm, chọn biến thể và danh sách đánh giá (/product/{slug})
     */
    public function detail($slugOrId)
    {
        $product = getProductDetail($slugOrId);
        if (!$product) {
            http_response_code(404);
            include APP_PATH . '/errors/404.php';
            return;
        }

        $productId       = (int) $product['id'];
        $navCategories   = getVisibleCategories();
        $variants        = getVariantsByProductId($productId);
        $reviews         = getPublicReviewsByProductId($productId);
        $relatedProducts = getRelatedProducts((int) $product['category_id'], $productId, 4);

        // Danh sách hình ảnh sản phẩm
        $imagePaths = extractProductImages($product['image_list'] ?? '[]');
        $images     = [];
        foreach ($imagePaths as $path) {
            $images[] = ['image_path' => $path];
        }

        // Các tùy chọn RAM, Dung lượng, Màu sắc duy nhất để người dùng bấm chọn
        $ramOptions     = array_values(array_unique(array_column($variants, 'ram')));
        $storageOptions = array_values(array_unique(array_column($variants, 'storage')));
        $colorOptions   = array_values(array_unique(array_column($variants, 'color')));

        // Chuẩn hóa danh sách thông số kỹ thuật
        $specsList = [];
        $rawSpecs  = trim((string) ($product['technical_specs'] ?? ''));
        if ($rawSpecs !== '') {
            $parts = preg_split('/[|\r\n]+/', $rawSpecs) ?: [];
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '') {
                    continue;
                }
                if (str_contains($part, ':')) {
                    [$label, $val] = explode(':', $part, 2);
                    $specsList[]   = ['label' => trim($label), 'value' => trim($val)];
                } else {
                    $specsList[] = ['label' => 'Thông số', 'value' => $part];
                }
            }
        } else {
            if (!empty($product['screen'])) {
                $specsList[] = ['label' => 'Màn hình', 'value' => (string) $product['screen']];
            }
            if (!empty($product['chip'])) {
                $specsList[] = ['label' => 'Chip xử lý', 'value' => (string) $product['chip']];
            }
            if (!empty($product['brand'])) {
                $specsList[] = ['label' => 'Thương hiệu', 'value' => (string) $product['brand']];
            }
        }

        // Kiểm tra điều kiện gửi đánh giá cho khách hàng đang đăng nhập
        $isLoggedIn = isLoggedIn();
        $userReview = null;
        $canReview  = false;

        if ($isLoggedIn) {
            $currentUser = viewGetUser();
            $userId      = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);
            $userReview  = getUserReviewForProduct($userId, $productId);
            if (!$userReview) {
                $canReview = findDeliveredOrderDetailForReview($userId, $productId) !== null;
            }
        }

        $pageTitle = $product['name'] . ' | ' . APP_NAME;

        include APP_PATH . '/client/layout/header.php';
        include APP_PATH . '/client/products/detail.php';
        include APP_PATH . '/client/layout/footer.php';
    }
}
