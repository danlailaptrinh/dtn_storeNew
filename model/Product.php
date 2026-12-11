<?php
/**
 * Model Sản phẩm phía Khách hàng (Client)
 * Bảng sử dụng: products, categories, product_variants, order_details, reviews
 */
require_once __DIR__ . '/../config/pdo.php';

/**
 * Lấy danh sách ảnh từ cột image_list (JSON) của sản phẩm
 */
function extractProductImages($imageListJson)
{
    $decoded = json_decode((string) ($imageListJson ?? '[]'), true);
    if (!is_array($decoded)) {
        return [];
    }

    $paths  = $decoded['anh_san_pham'] ?? $decoded;
    $result = [];

    if (is_array($paths)) {
        foreach ($paths as $path) {
            $path = trim((string) $path);
            if ($path === '') {
                continue;
            }
            if (!str_contains($path, '/')) {
                $path = 'assets/images/products/' . $path;
            }
            $result[] = $path;
        }
    }

    return $result;
}

/**
 * Chuẩn hóa dữ liệu 1 sản phẩm để hiển thị trên thẻ sản phẩm (product_card.php)
 */
function formatProductCard($row)
{
    $images  = extractProductImages($row['image_list'] ?? '[]');
    $primary = $images[0] ?? '';

    // Giá gốc ưu tiên theo giá thấp nhất của biến thể, nếu chưa có thì lấy list_price
    $basePrice = ($row['min_variant_price'] !== null)
        ? (float) $row['min_variant_price']
        : (float) ($row['list_price'] ?? 0);

    $oldPrice      = ($row['old_price'] !== null) ? (float) $row['old_price'] : 0.0;
    $discountPrice = ($row['min_discount_price'] !== null) ? (float) $row['min_discount_price'] : null;

    if ($discountPrice !== null && $discountPrice > 0 && $discountPrice < $basePrice) {
        $row['display_original_price'] = $basePrice;
        $row['display_sale_price']     = $discountPrice;
    } elseif ($oldPrice > $basePrice && $basePrice > 0) {
        $row['display_original_price'] = $oldPrice;
        $row['display_sale_price']     = $basePrice;
    } else {
        $row['display_original_price'] = $basePrice;
        $row['display_sale_price']     = null;
    }

    $row['primary_image'] = $primary;
    $row['slug']          = !empty($row['slug']) ? (string) $row['slug'] : (string) $row['id'];
    $row['category_name'] = (string) ($row['category_name'] ?? $row['brand'] ?? '');

    return $row;
}

/**
 * Chuẩn hóa danh sách nhiều sản phẩm
 */
function formatProductList($rows)
{
    $result = [];
    foreach ($rows as $row) {
        $result[] = formatProductCard($row);
    }
    return $result;
}

/**
 * Lấy danh sách sản phẩm nổi bật (hiển thị ở Trang chủ)
 */
function getFeaturedProducts($limit = 8)
{
    $limit = max(1, (int) $limit);

    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.slug,
                p.brand,
                p.image_list,
                p.list_price,
                p.old_price,
                p.promotion_label,
                p.is_featured,
                c.category_name,
                MIN(v.sale_price) AS min_variant_price,
                MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE NULL END) AS min_discount_price,
                AVG(CASE WHEN r.status IN ('1', 'da_duyet') THEN r.rating ELSE NULL END) AS avg_rating,
                COUNT(DISTINCT CASE WHEN r.status IN ('1', 'da_duyet') THEN r.review_id ELSE NULL END) AS review_count
            FROM products p
            INNER JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN product_variants v ON p.product_id = v.product_id
            LEFT JOIN reviews r ON p.product_id = r.product_id
            WHERE p.status = 'dang_ban' AND c.is_visible = 1 AND p.is_featured = 1
            GROUP BY p.product_id, c.category_name
            ORDER BY p.product_id DESC
            LIMIT $limit";

    return formatProductList(pdo_query($sql));
}

/**
 * Lấy danh sách sản phẩm đang khuyến mãi (hiển thị ở Trang chủ)
 */
function getPromoProducts($limit = 8)
{
    $limit = max(1, (int) $limit);

    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.slug,
                p.brand,
                p.image_list,
                p.list_price,
                p.old_price,
                p.promotion_label,
                p.is_featured,
                c.category_name,
                MIN(v.sale_price) AS min_variant_price,
                MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE NULL END) AS min_discount_price,
                AVG(CASE WHEN r.status IN ('1', 'da_duyet') THEN r.rating ELSE NULL END) AS avg_rating,
                COUNT(DISTINCT CASE WHEN r.status IN ('1', 'da_duyet') THEN r.review_id ELSE NULL END) AS review_count
            FROM products p
            INNER JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN product_variants v ON p.product_id = v.product_id
            LEFT JOIN reviews r ON p.product_id = r.product_id
            WHERE p.status = 'dang_ban'
              AND c.is_visible = 1
              AND (
                  (p.old_price IS NOT NULL AND p.list_price IS NOT NULL AND p.old_price > p.list_price)
                  OR (p.promotion_label IS NOT NULL AND p.promotion_label <> '')
                  OR EXISTS (
                      SELECT 1
                      FROM product_variants pv
                      WHERE pv.product_id = p.product_id
                        AND pv.discount_price IS NOT NULL
                        AND pv.discount_price > 0
                        AND pv.discount_price < pv.sale_price
                  )
              )
            GROUP BY p.product_id, c.category_name
            ORDER BY p.product_id DESC
            LIMIT $limit";

    return formatProductList(pdo_query($sql));
}

/**
 * Lấy danh sách sản phẩm mới nhất (hiển thị ở Trang chủ)
 */
function getNewestProducts($limit = 8)
{
    $limit = max(1, (int) $limit);

    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.slug,
                p.brand,
                p.image_list,
                p.list_price,
                p.old_price,
                p.promotion_label,
                p.is_featured,
                c.category_name,
                MIN(v.sale_price) AS min_variant_price,
                MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE NULL END) AS min_discount_price,
                AVG(CASE WHEN r.status IN ('1', 'da_duyet') THEN r.rating ELSE NULL END) AS avg_rating,
                COUNT(DISTINCT CASE WHEN r.status IN ('1', 'da_duyet') THEN r.review_id ELSE NULL END) AS review_count
            FROM products p
            INNER JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN product_variants v ON p.product_id = v.product_id
            LEFT JOIN reviews r ON p.product_id = r.product_id
            WHERE p.status = 'dang_ban' AND c.is_visible = 1
            GROUP BY p.product_id, c.category_name
            ORDER BY p.product_id DESC
            LIMIT $limit";

    return formatProductList(pdo_query($sql));
}

/**
 * Lấy danh sách sản phẩm bán chạy nhất theo tổng số lượng đã đặt mua
 */
function getBestSellingProducts($limit = 8)
{
    $limit = max(1, (int) $limit);

    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.slug,
                p.brand,
                p.image_list,
                p.list_price,
                p.old_price,
                p.promotion_label,
                p.is_featured,
                c.category_name,
                MIN(v.sale_price) AS min_variant_price,
                MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE NULL END) AS min_discount_price,
                AVG(CASE WHEN r.status IN ('1', 'da_duyet') THEN r.rating ELSE NULL END) AS avg_rating,
                COUNT(DISTINCT CASE WHEN r.status IN ('1', 'da_duyet') THEN r.review_id ELSE NULL END) AS review_count,
                COALESCE((
                    SELECT SUM(od.quantity)
                    FROM order_details od
                    INNER JOIN product_variants pv2 ON pv2.variant_id = od.variant_id
                    INNER JOIN orders o2 ON o2.order_id = od.order_id
                    WHERE pv2.product_id = p.product_id AND o2.status <> 'cancelled'
                ), 0) AS sold_qty
            FROM products p
            INNER JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN product_variants v ON p.product_id = v.product_id
            LEFT JOIN reviews r ON p.product_id = r.product_id
            WHERE p.status = 'dang_ban' AND c.is_visible = 1
            GROUP BY p.product_id, c.category_name
            ORDER BY sold_qty DESC, p.product_id DESC
            LIMIT $limit";

    return formatProductList(pdo_query($sql));
}

/**
 * Tìm kiếm và lọc sản phẩm phía Client (từ khóa, danh mục, khoảng giá, sắp xếp, phân trang)
 */
function searchProducts($keyword = '', $categoryId = 0, $priceRange = '', $sort = 'newest', $limit = 12, $offset = 0)
{
    $limit  = max(1, (int) $limit);
    $offset = max(0, (int) $offset);

    $where  = "WHERE p.status = 'dang_ban' AND c.is_visible = 1";
    $params = [];

    // Lọc theo từ khóa tên sản phẩm hoặc thương hiệu
    if ($keyword !== '') {
        $where   .= " AND (p.product_name LIKE ? OR p.brand LIKE ?)";
        $like     = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
    }

    // Lọc theo danh mục
    if ((int) $categoryId > 0) {
        $where   .= " AND p.category_id = ?";
        $params[] = (int) $categoryId;
    }

    // Lọc theo khoảng giá (dựa trên giá hiển thị thấp nhất của sản phẩm)
    $having = '';
    if ($priceRange === 'under_20') {
        $having = " HAVING effective_price < 20000000";
    } elseif ($priceRange === '20_to_30') {
        $having = " HAVING effective_price >= 20000000 AND effective_price <= 30000000";
    } elseif ($priceRange === '30_to_40') {
        $having = " HAVING effective_price > 30000000 AND effective_price <= 40000000";
    } elseif ($priceRange === 'over_40') {
        $having = " HAVING effective_price > 40000000";
    }

    // Sắp xếp kết quả
    if ($sort === 'price_asc') {
        $orderBy = "ORDER BY effective_price ASC, p.product_id DESC";
    } elseif ($sort === 'price_desc') {
        $orderBy = "ORDER BY effective_price DESC, p.product_id DESC";
    } else {
        $orderBy = "ORDER BY p.product_id DESC";
    }

    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.slug,
                p.brand,
                p.image_list,
                p.list_price,
                p.old_price,
                p.promotion_label,
                p.is_featured,
                c.category_name,
                MIN(v.sale_price) AS min_variant_price,
                MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE NULL END) AS min_discount_price,
                COALESCE(
                    MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE v.sale_price END),
                    p.list_price,
                    0
                ) AS effective_price,
                AVG(CASE WHEN r.status IN ('1', 'da_duyet') THEN r.rating ELSE NULL END) AS avg_rating,
                COUNT(DISTINCT CASE WHEN r.status IN ('1', 'da_duyet') THEN r.review_id ELSE NULL END) AS review_count
            FROM products p
            INNER JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN product_variants v ON p.product_id = v.product_id
            LEFT JOIN reviews r ON p.product_id = r.product_id
            $where
            GROUP BY p.product_id, c.category_name
            $having
            $orderBy
            LIMIT $limit OFFSET $offset";

    return formatProductList(pdo_query($sql, $params));
}

/**
 * Đếm tổng số sản phẩm khớp bộ lọc để phục vụ phân trang
 */
function countSearchProducts($keyword = '', $categoryId = 0, $priceRange = '')
{
    $where  = "WHERE p.status = 'dang_ban' AND c.is_visible = 1";
    $params = [];

    if ($keyword !== '') {
        $where   .= " AND (p.product_name LIKE ? OR p.brand LIKE ?)";
        $like     = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
    }

    if ((int) $categoryId > 0) {
        $where   .= " AND p.category_id = ?";
        $params[] = (int) $categoryId;
    }

    $having = '';
    if ($priceRange === 'under_20') {
        $having = " HAVING effective_price < 20000000";
    } elseif ($priceRange === '20_to_30') {
        $having = " HAVING effective_price >= 20000000 AND effective_price <= 30000000";
    } elseif ($priceRange === '30_to_40') {
        $having = " HAVING effective_price > 30000000 AND effective_price <= 40000000";
    } elseif ($priceRange === 'over_40') {
        $having = " HAVING effective_price > 40000000";
    }

    $sql = "SELECT COUNT(*) FROM (
                SELECT
                    p.product_id,
                    COALESCE(
                        MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE v.sale_price END),
                        p.list_price,
                        0
                    ) AS effective_price
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                LEFT JOIN product_variants v ON p.product_id = v.product_id
                $where
                GROUP BY p.product_id
                $having
            ) AS filtered_products";

    return (int) pdo_query_value($sql, $params);
}

/**
 * Lấy thông tin chi tiết 1 sản phẩm đang bán theo slug hoặc ID
 */
function getProductDetail($slugOrId)
{
    $idNumber = ctype_digit((string) $slugOrId) ? (int) $slugOrId : 0;

    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.slug,
                p.brand,
                p.description,
                p.technical_specs,
                p.screen,
                p.chip,
                p.image_list,
                p.category_id,
                c.category_name,
                c.slug AS category_slug,
                AVG(CASE WHEN r.status IN ('1', 'da_duyet') THEN r.rating ELSE NULL END) AS avg_rating,
                COUNT(DISTINCT CASE WHEN r.status IN ('1', 'da_duyet') THEN r.review_id ELSE NULL END) AS review_count
            FROM products p
            INNER JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN reviews r ON p.product_id = r.product_id
            WHERE p.status = 'dang_ban'
              AND c.is_visible = 1
              AND (p.slug = ? OR p.product_id = ?)
            GROUP BY p.product_id, c.category_name, c.slug
            LIMIT 1";

    $row = pdo_query_one($sql, $slugOrId, $idNumber);
    if (!$row) {
        return null;
    }

    $row['slug']          = !empty($row['slug']) ? (string) $row['slug'] : (string) $row['id'];
    $row['category_name'] = (string) ($row['category_name'] ?? $row['brand'] ?? '');
    $row['category_slug'] = (string) ($row['category_slug'] ?? '');

    return $row;
}

/**
 * Lấy các sản phẩm liên quan cùng danh mục (trừ sản phẩm hiện tại)
 */
function getRelatedProducts($categoryId, $excludeProductId, $limit = 4)
{
    $limit = max(1, (int) $limit);

    $sql = "SELECT
                p.product_id AS id,
                p.product_name AS name,
                p.slug,
                p.brand,
                p.image_list,
                p.list_price,
                p.old_price,
                p.promotion_label,
                p.is_featured,
                c.category_name,
                MIN(v.sale_price) AS min_variant_price,
                MIN(CASE WHEN v.discount_price IS NOT NULL AND v.discount_price > 0 THEN v.discount_price ELSE NULL END) AS min_discount_price,
                AVG(CASE WHEN r.status IN ('1', 'da_duyet') THEN r.rating ELSE NULL END) AS avg_rating,
                COUNT(DISTINCT CASE WHEN r.status IN ('1', 'da_duyet') THEN r.review_id ELSE NULL END) AS review_count
            FROM products p
            INNER JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN product_variants v ON p.product_id = v.product_id
            LEFT JOIN reviews r ON p.product_id = r.product_id
            WHERE p.status = 'dang_ban'
              AND c.is_visible = 1
              AND p.category_id = ?
              AND p.product_id <> ?
            GROUP BY p.product_id, c.category_name
            ORDER BY p.product_id DESC
            LIMIT $limit";

    return formatProductList(pdo_query($sql, (int) $categoryId, (int) $excludeProductId));
}
