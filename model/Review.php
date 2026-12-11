<?php
/**
 * Model Đánh giá sản phẩm phía Khách hàng (Client)
 * Bảng sử dụng: reviews, users, orders, order_details, product_variants
 */
require_once __DIR__ . '/../config/pdo.php';

/**
 * Lấy danh sách đánh giá công khai (đang hiển thị) của 1 sản phẩm
 */
function getPublicReviewsByProductId($productId)
{
    $sql = "SELECT
                r.review_id AS id,
                r.rating,
                r.content AS comment,
                r.status,
                r.reviewed_at AS created_at,
                r.reply_content,
                r.replied_at,
                u.full_name,
                u_rep.full_name AS replied_by_name,
                role_rep.role_name AS replied_by_role
            FROM reviews r
            INNER JOIN users u ON r.user_id = u.user_id
            LEFT JOIN users u_rep ON u_rep.user_id = r.replied_by_id
            LEFT JOIN roles role_rep ON role_rep.role_id = u_rep.role_id
            WHERE r.product_id = ?
              AND r.status IN ('1', 'da_duyet')
            ORDER BY r.reviewed_at DESC";

    return pdo_query($sql, (int) $productId);
}

/**
 * Kiểm tra và lấy đánh giá mà khách hàng đã gửi cho sản phẩm này (nếu có)
 */
function getUserReviewForProduct($userId, $productId)
{
    $sql = "SELECT
                r.review_id AS id,
                r.rating,
                r.content AS comment,
                CASE WHEN r.status IN ('1', 'da_duyet') THEN 1 ELSE 0 END AS status,
                r.reviewed_at AS created_at,
                r.reply_content,
                r.replied_at,
                u_rep.full_name AS replied_by_name,
                role_rep.role_name AS replied_by_role
            FROM reviews r
            LEFT JOIN users u_rep ON u_rep.user_id = r.replied_by_id
            LEFT JOIN roles role_rep ON role_rep.role_id = u_rep.role_id
            WHERE r.user_id = ? AND r.product_id = ?
            LIMIT 1";

    return pdo_query_one($sql, (int) $userId, (int) $productId);
}

/**
 * Kiểm tra khách hàng đã mua và nhận hàng thành công (delivered) sản phẩm này hay chưa
 * Trả về order_detail_id nếu đủ điều kiện đánh giá, ngược lại trả về null
 */
function findDeliveredOrderDetailForReview($userId, $productId)
{
    $sql = "SELECT od.order_detail_id
            FROM order_details od
            INNER JOIN orders o ON od.order_id = o.order_id
            INNER JOIN product_variants pv ON od.variant_id = pv.variant_id
            WHERE o.user_id = ?
              AND pv.product_id = ?
              AND o.status = 'delivered'
            ORDER BY o.ordered_at DESC
            LIMIT 1";

    $detailId = pdo_query_value($sql, (int) $userId, (int) $productId);
    return $detailId !== null ? (int) $detailId : null;
}

/**
 * Thêm đánh giá mới của khách hàng cho sản phẩm
 * Mặc định status = '1' (hiển thị công khai, Admin có thể ẩn/xóa)
 */
function createReview($userId, $productId, $orderDetailId, $rating, $content)
{
    $sql = "INSERT INTO reviews
                (user_id, product_id, order_detail_id, rating, content, status)
            VALUES
                (?, ?, ?, ?, ?, '1')";

    return pdo_execute_return_id(
        $sql,
        (int) $userId,
        (int) $productId,
        $orderDetailId ? (int) $orderDetailId : null,
        (int) $rating,
        $content
    );
}

/**
 * Lấy danh sách sản phẩm thuộc các đơn hàng đã giao thành công (delivered)
 * mà khách hàng chưa gửi đánh giá (đọc trực tiếp từ database)
 */
function getPendingReviewProductsByUserId($userId)
{
    $userId = (int) $userId;
    if ($userId <= 0) {
        return [];
    }

    $sql = "SELECT
                p.product_id,
                p.slug AS product_slug,
                od.product_name,
                od.product_image,
                o.order_id,
                o.order_code,
                o.ordered_at
            FROM orders o
            INNER JOIN order_details od ON od.order_id = o.order_id
            INNER JOIN product_variants pv ON pv.variant_id = od.variant_id
            INNER JOIN products p ON p.product_id = pv.product_id
            INNER JOIN categories c ON c.category_id = p.category_id
            LEFT JOIN reviews r
                ON r.user_id = o.user_id
               AND r.product_id = p.product_id
            WHERE o.user_id = ?
              AND o.status = 'delivered'
              AND p.status = 'dang_ban'
              AND c.is_visible = 1
              AND r.review_id IS NULL
            ORDER BY o.ordered_at DESC, o.order_id DESC, od.order_detail_id ASC";

    $rows = pdo_query($sql, $userId);

    // Gộp theo product_id vì mỗi khách hàng chỉ đánh giá 1 lần cho mỗi sản phẩm
    $pendingProducts = [];
    foreach ($rows as $row) {
        $productId = (int) $row['product_id'];
        if (!isset($pendingProducts[$productId])) {
            $row['product_id']   = $productId;
            $row['product_slug'] = !empty($row['product_slug'])
                ? (string) $row['product_slug']
                : (string) $productId;
            $pendingProducts[$productId] = $row;
        }
    }

    return array_values($pendingProducts);
}

/**
 * Lấy danh sách product_id mà khách hàng đã đánh giá (dạng mảng [product_id => true])
 */
function getReviewedProductIdsByUserId($userId)
{
    $userId = (int) $userId;
    if ($userId <= 0) {
        return [];
    }

    $sql  = "SELECT product_id FROM reviews WHERE user_id = ?";
    $rows = pdo_query($sql, $userId);

    $reviewedMap = [];
    foreach ($rows as $row) {
        $reviewedMap[(int) $row['product_id']] = true;
    }

    return $reviewedMap;
}
