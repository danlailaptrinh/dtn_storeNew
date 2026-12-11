<?php
/**
 * Model Trả lời đánh giá khách hàng phía Nhân viên (Employee)
 * Bảng sử dụng: reviews, order_details, orders, order_assignments, products, users
 *
 * Quy tắc nghiệp vụ bắt buộc:
 * - Đơn hàng liên kết với đánh giá phải ở trạng thái 'delivered'
 * - Chỉ Employee cuối cùng phụ trách đơn hàng (bản ghi MAX(assignment_id)) mới có quyền trả lời
 * - Không cho phép Employee sửa hoặc xóa câu trả lời của Employee/người dùng khác
 */
require_once __DIR__ . '/../../config/pdo.php';

/**
 * Xây dựng điều kiện lọc danh sách đánh giá thuộc các đơn hàng đã giao của nhân viên
 */
function buildEmployeeReviewWhere($employeeId, $keyword, $replyStatus)
{
    $where  = "WHERE o.status = 'delivered' AND oa.employee_id = ?";
    $params = [(int) $employeeId];

    if ($keyword !== '') {
        $where   .= " AND (o.order_code LIKE ? OR p.product_name LIKE ? OR u_cust.full_name LIKE ? OR r.content LIKE ?)";
        $like     = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($replyStatus === 'replied') {
        $where .= " AND r.reply_content IS NOT NULL AND TRIM(r.reply_content) <> ''";
    } elseif ($replyStatus === 'unreplied') {
        $where .= " AND (r.reply_content IS NULL OR TRIM(r.reply_content) = '')";
    }

    return [$where, $params];
}

/**
 * Lấy danh sách đánh giá của khách hàng thuộc các đơn hàng 'delivered'
 * mà nhân viên này là người phụ trách cuối cùng
 */
function getEmployeeOrderReviews($employeeId, $keyword = '', $replyStatus = '', $limit = 10, $offset = 0)
{
    $limit  = max(1, (int) $limit);
    $offset = max(0, (int) $offset);

    [$where, $params] = buildEmployeeReviewWhere($employeeId, $keyword, $replyStatus);

    $sql = "SELECT
                r.review_id AS id,
                r.rating,
                r.content AS comment,
                CASE WHEN r.status IN ('1', 'da_duyet') THEN 1 ELSE 0 END AS status,
                r.reviewed_at AS created_at,
                r.reply_content,
                r.replied_by_id,
                r.replied_at,
                u_cust.full_name AS customer_name,
                u_rep.full_name AS replied_by_name,
                p.product_id,
                p.product_name,
                COALESCE(NULLIF(p.slug, ''), CAST(p.product_id AS CHAR)) AS product_slug,
                o.order_id,
                o.order_code
            FROM reviews r
            INNER JOIN order_details od ON od.order_detail_id = r.order_detail_id
            INNER JOIN orders o ON o.order_id = od.order_id
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            INNER JOIN products p ON p.product_id = r.product_id
            INNER JOIN users u_cust ON u_cust.user_id = r.user_id
            LEFT JOIN users u_rep ON u_rep.user_id = r.replied_by_id
            $where
            ORDER BY CASE WHEN r.reply_content IS NULL OR TRIM(r.reply_content) = '' THEN 0 ELSE 1 END ASC,
                     r.reviewed_at DESC,
                     r.review_id DESC
            LIMIT $limit OFFSET $offset";

    return pdo_query($sql, $params);
}

/**
 * Đếm tổng số đánh giá thuộc quyền trả lời của nhân viên theo bộ lọc
 */
function countEmployeeOrderReviews($employeeId, $keyword = '', $replyStatus = '')
{
    [$where, $params] = buildEmployeeReviewWhere($employeeId, $keyword, $replyStatus);

    $sql = "SELECT COUNT(r.review_id)
            FROM reviews r
            INNER JOIN order_details od ON od.order_detail_id = r.order_detail_id
            INNER JOIN orders o ON o.order_id = od.order_id
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            INNER JOIN products p ON p.product_id = r.product_id
            INNER JOIN users u_cust ON u_cust.user_id = r.user_id
            $where";

    return (int) pdo_query_value($sql, $params);
}

/**
 * Lấy danh sách đánh giá khách hàng thuộc 1 đơn hàng cụ thể (đã delivered)
 * mà nhân viên này là người phụ trách cuối cùng
 */
function getEmployeeReviewsByOrderId($orderId, $employeeId)
{
    $sql = "SELECT
                r.review_id AS id,
                r.rating,
                r.content AS comment,
                CASE WHEN r.status IN ('1', 'da_duyet') THEN 1 ELSE 0 END AS status,
                r.reviewed_at AS created_at,
                r.reply_content,
                r.replied_by_id,
                r.replied_at,
                u_cust.full_name AS customer_name,
                u_rep.full_name AS replied_by_name,
                p.product_name
            FROM reviews r
            INNER JOIN order_details od ON od.order_detail_id = r.order_detail_id
            INNER JOIN orders o ON o.order_id = od.order_id
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            INNER JOIN products p ON p.product_id = r.product_id
            INNER JOIN users u_cust ON u_cust.user_id = r.user_id
            LEFT JOIN users u_rep ON u_rep.user_id = r.replied_by_id
            WHERE o.order_id = ?
              AND o.status = 'delivered'
              AND oa.employee_id = ?
            ORDER BY r.reviewed_at DESC, r.review_id DESC";

    return pdo_query($sql, (int) $orderId, (int) $employeeId);
}

/**
 * Nhân viên gửi mới hoặc chỉnh sửa câu trả lời của chính mình cho đánh giá khách hàng
 * Sử dụng Transaction + SELECT ... FOR UPDATE để bảo đảm kiểm tra phân quyền an toàn
 */
function saveReviewReplyByEmployee($reviewId, $employeeId, $replyContent)
{
    $replyContent = trim((string) $replyContent);
    $len          = mb_strlen($replyContent, 'UTF-8');

    if ($len < 5 || $len > 1000) {
        return ['success' => false, 'message' => 'Nội dung trả lời phải từ 5 đến 1000 ký tự.'];
    }

    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        // Khóa bản ghi đánh giá kèm kiểm tra đơn hàng đã delivered và đúng nhân viên phụ trách cuối cùng
        $stmt = $conn->prepare("
            SELECT
                r.review_id,
                r.replied_by_id,
                o.status AS order_status,
                oa.employee_id AS final_employee_id
            FROM reviews r
            INNER JOIN order_details od ON od.order_detail_id = r.order_detail_id
            INNER JOIN orders o ON o.order_id = od.order_id
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            WHERE r.review_id = ?
            FOR UPDATE
        ");
        $stmt->execute([(int) $reviewId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không tìm thấy đánh giá hoặc đánh giá không gắn với đơn hàng được phân công.'];
        }

        if ($row['order_status'] !== 'delivered') {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Chỉ được trả lời đánh giá của đơn hàng đã giao thành công.'];
        }

        if ((int) $row['final_employee_id'] !== (int) $employeeId) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Bạn không có quyền trả lời đánh giá của đơn hàng không thuộc quyền phụ trách cuối cùng của mình.'];
        }

        // Không cho phép Employee sửa câu trả lời của người khác
        if ($row['replied_by_id'] !== null && (int) $row['replied_by_id'] !== (int) $employeeId) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Bạn không có quyền chỉnh sửa câu trả lời của nhân viên khác.'];
        }

        $isEdit     = ($row['replied_by_id'] !== null);
        $stmtUpdate = $conn->prepare("
            UPDATE reviews
            SET reply_content = ?,
                replied_by_id = ?,
                replied_at = NOW()
            WHERE review_id = ?
              AND (replied_by_id IS NULL OR replied_by_id = ?)
        ");
        $stmtUpdate->execute([$replyContent, (int) $employeeId, (int) $reviewId, (int) $employeeId]);

        if ($stmtUpdate->rowCount() < 1) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không thể lưu câu trả lời lúc này.'];
        }

        $conn->commit();
        return [
            'success' => true,
            'message' => $isEdit ? 'Đã cập nhật câu trả lời đánh giá thành công!' : 'Đã gửi câu trả lời cho đánh giá khách hàng!',
        ];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi nhân viên trả lời đánh giá: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Không thể lưu câu trả lời đánh giá. Vui lòng thử lại.'];
    }
}

/**
 * Nhân viên xóa câu trả lời của chính mình (không được xóa câu trả lời của người khác)
 */
function deleteReviewReplyByEmployee($reviewId, $employeeId)
{
    $conn = pdo_get_connection();

    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare("
            SELECT
                r.review_id,
                r.replied_by_id,
                r.reply_content,
                o.status AS order_status,
                oa.employee_id AS final_employee_id
            FROM reviews r
            INNER JOIN order_details od ON od.order_detail_id = r.order_detail_id
            INNER JOIN orders o ON o.order_id = od.order_id
            INNER JOIN order_assignments oa ON oa.assignment_id = (
                SELECT MAX(oa2.assignment_id)
                FROM order_assignments oa2
                WHERE oa2.order_id = o.order_id
            )
            WHERE r.review_id = ?
            FOR UPDATE
        ");
        $stmt->execute([(int) $reviewId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['order_status'] !== 'delivered' || (int) $row['final_employee_id'] !== (int) $employeeId) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Bạn không có quyền thao tác trên đánh giá này.'];
        }

        if ($row['reply_content'] === null || trim((string) $row['reply_content']) === '') {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Đánh giá này chưa có câu trả lời để xóa.'];
        }

        if ((int) ($row['replied_by_id'] ?? 0) !== (int) $employeeId) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Bạn không có quyền xóa câu trả lời của nhân viên khác.'];
        }

        $stmtUpdate = $conn->prepare("
            UPDATE reviews
            SET reply_content = NULL,
                replied_by_id = NULL,
                replied_at = NULL
            WHERE review_id = ?
              AND replied_by_id = ?
        ");
        $stmtUpdate->execute([(int) $reviewId, (int) $employeeId]);

        if ($stmtUpdate->rowCount() !== 1) {
            $conn->rollBack();
            return ['success' => false, 'message' => 'Không thể xóa câu trả lời lúc này.'];
        }

        $conn->commit();
        return ['success' => true, 'message' => 'Đã xóa câu trả lời của bạn.'];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Lỗi nhân viên xóa câu trả lời đánh giá: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Không thể xóa câu trả lời đánh giá. Vui lòng thử lại.'];
    }
}
