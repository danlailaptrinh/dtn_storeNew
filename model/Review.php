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
                u.full_name
            FROM reviews r
            INNER JOIN users u ON r.user_id = u.user_id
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
                review_id AS id,
                rating,
                content AS comment,
                CASE WHEN status IN ('1', 'da_duyet') THEN 1 ELSE 0 END AS status,
                reviewed_at AS created_at
            FROM reviews
            WHERE user_id = ? AND product_id = ?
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
