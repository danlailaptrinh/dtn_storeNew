<?php
/**
 * Model Quản lý Đánh giá & Bình luận phía Admin
 * Bảng sử dụng: reviews, users, products
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Xây dựng mệnh đề WHERE cho lọc đánh giá
 */
function buildAdminReviewWhere($keyword, $rating, $status)
{
    $where  = "WHERE 1 = 1";
    $params = [];

    if ($keyword !== '') {
        $where   .= " AND (p.product_name LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR r.content LIKE ? OR r.reply_content LIKE ?)";
        $like     = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($rating !== '' && ctype_digit((string) $rating) && (int) $rating >= 1 && (int) $rating <= 5) {
        $where   .= " AND r.rating = ?";
        $params[] = (int) $rating;
    }

    if ($status === '1') {
        $where .= " AND r.status IN ('1', 'da_duyet')";
    } elseif ($status === '0') {
        $where .= " AND r.status NOT IN ('1', 'da_duyet')";
    }

    return [$where, $params];
}

/**
 * Lấy danh sách đánh giá phía Admin (có tìm kiếm, lọc số sao, trạng thái & phân trang)
 */
function getAdminReviews($keyword = '', $rating = '', $status = '', $limit = 10, $offset = 0)
{
    $limit  = max(1, (int) $limit);
    $offset = max(0, (int) $offset);

    [$where, $params] = buildAdminReviewWhere($keyword, $rating, $status);

    $sql = "SELECT
                r.review_id AS id,
                r.rating,
                r.content AS comment,
                CASE WHEN r.status IN ('1', 'da_duyet') THEN 1 ELSE 0 END AS status,
                r.reviewed_at AS created_at,
                r.reply_content,
                r.replied_by_id,
                r.replied_at,
                u.full_name AS user_name,
                u.email AS user_email,
                u_rep.full_name AS replied_by_name,
                p.product_id,
                p.product_name,
                COALESCE(NULLIF(p.slug, ''), CAST(p.product_id AS CHAR)) AS product_slug,
                CASE WHEN p.status = 'dang_ban' AND COALESCE(c.is_visible, 0) = 1 THEN 1 ELSE 0 END AS product_status,
                o.order_code
            FROM reviews r
            INNER JOIN users u ON r.user_id = u.user_id
            INNER JOIN products p ON r.product_id = p.product_id
            LEFT JOIN categories c ON c.category_id = p.category_id
            LEFT JOIN users u_rep ON u_rep.user_id = r.replied_by_id
            LEFT JOIN order_details od ON od.order_detail_id = r.order_detail_id
            LEFT JOIN orders o ON o.order_id = od.order_id
            $where
            ORDER BY r.reviewed_at DESC, r.review_id DESC
            LIMIT $limit OFFSET $offset";

    return pdo_query($sql, $params);
}

/**
 * Đếm tổng số đánh giá khớp bộ lọc
 */
function countAdminReviews($keyword = '', $rating = '', $status = '')
{
    [$where, $params] = buildAdminReviewWhere($keyword, $rating, $status);

    $sql = "SELECT COUNT(r.review_id)
            FROM reviews r
            INNER JOIN users u ON r.user_id = u.user_id
            INNER JOIN products p ON r.product_id = p.product_id
            $where";

    return (int) pdo_query_value($sql, $params);
}

/**
 * Lấy thông tin 1 đánh giá theo ID
 */
function getAdminReviewById($reviewId)
{
    $sql = "SELECT * FROM reviews WHERE review_id = ? LIMIT 1";
    return pdo_query_one($sql, (int) $reviewId);
}

/**
 * Đảo trạng thái hiển thị <-> ẩn cho đánh giá ('1' = hiển thị, '0' = ẩn)
 * Trả về trạng thái mới ('1' hoặc '0'), hoặc null nếu không tìm thấy
 */
function toggleAdminReviewStatus($reviewId)
{
    $review = getAdminReviewById($reviewId);
    if (!$review) {
        return null;
    }

    $isVisible = in_array((string) $review['status'], ['1', 'da_duyet'], true);
    $newStatus = $isVisible ? '0' : '1';

    pdo_execute("UPDATE reviews SET status = ? WHERE review_id = ?", $newStatus, (int) $reviewId);

    return $newStatus;
}

/**
 * Xóa vĩnh viễn 1 đánh giá theo ID (trả về true nếu có đúng 1 dòng bị xóa)
 */
function deleteAdminReview($reviewId)
{
    $conn = pdo_get_connection();
    $stmt = $conn->prepare("DELETE FROM reviews WHERE review_id = ? LIMIT 1");
    $stmt->execute([(int) $reviewId]);

    return $stmt->rowCount() > 0;
}

/**
 * Admin chỉnh sửa / kiểm duyệt nội dung câu trả lời đánh giá
 * Nếu đánh giá đã có người trả lời thì giữ nguyên replied_by_id gốc; nếu chưa có thì lưu adminId
 */
function updateAdminReviewReply($reviewId, $replyContent, $adminId)
{
    $review = getAdminReviewById($reviewId);
    if (!$review) {
        return false;
    }

    $repliedById = !empty($review['replied_by_id']) ? (int) $review['replied_by_id'] : (int) $adminId;

    return pdo_execute(
        "UPDATE reviews
         SET reply_content = ?,
             replied_by_id = ?,
             replied_at = COALESCE(replied_at, NOW())
         WHERE review_id = ?",
        trim((string) $replyContent),
        $repliedById,
        (int) $reviewId
    );
}

/**
 * Admin xóa câu trả lời đánh giá (giữ nguyên đánh giá gốc của khách hàng)
 */
function deleteAdminReviewReply($reviewId)
{
    $conn = pdo_get_connection();
    $stmt = $conn->prepare("
        UPDATE reviews
        SET reply_content = NULL,
            replied_by_id = NULL,
            replied_at = NULL
        WHERE review_id = ?
          AND reply_content IS NOT NULL
    ");
    $stmt->execute([(int) $reviewId]);

    return $stmt->rowCount() > 0;
}
