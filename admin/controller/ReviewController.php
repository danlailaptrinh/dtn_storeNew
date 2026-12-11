<?php
/**
 * Controller Quản lý Đánh giá & Bình luận phía Admin
 */
include_once __DIR__ . '/../model/Review.php';

class ReviewController
{
    /**
     * Hiển thị danh sách đánh giá kèm lọc theo từ khóa, số sao, trạng thái & phân trang
     */
    public function index()
    {
        $filters = [
            'keyword' => trim((string) ($_GET['keyword'] ?? '')),
            'rating'  => trim((string) ($_GET['rating'] ?? '')),
            'status'  => trim((string) ($_GET['status'] ?? '')),
        ];

        $limit       = 10;
        $totalItems  = countAdminReviews($filters['keyword'], $filters['rating'], $filters['status']);
        $totalPages  = max(1, (int) ceil($totalItems / $limit));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $limit;

        $reviews     = getAdminReviews($filters['keyword'], $filters['rating'], $filters['status'], $limit, $offset);
        $pageTitle   = 'Quản lý đánh giá & Bình luận | ' . APP_NAME;
        $activeMenu  = 'reviews';
        $currentUser = viewGetUser();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/reviews/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xây dựng đường dẫn quay lại danh sách đánh giá an toàn (chỉ giữ tham số lọc hợp lệ)
     */
    private function buildReturnUrl($rawQuery)
    {
        $parsed = [];
        parse_str((string) $rawQuery, $parsed);

        $safe = array_filter([
            'keyword' => isset($parsed['keyword']) ? trim((string) $parsed['keyword']) : '',
            'rating'  => isset($parsed['rating']) ? trim((string) $parsed['rating']) : '',
            'status'  => isset($parsed['status']) ? trim((string) $parsed['status']) : '',
            'page'    => isset($parsed['page']) && (int) $parsed['page'] > 1 ? (int) $parsed['page'] : null,
        ], fn($v) => $v !== '' && $v !== null);

        return viewUrl('/admin/reviews' . (!empty($safe) ? '?' . http_build_query($safe) : ''));
    }

    /**
     * Ẩn hoặc hiện lại 1 đánh giá (/admin/reviews/toggle-status)
     */
    public function toggleStatus()
    {
        $redirectUrl = $this->buildReturnUrl($_POST['return_query'] ?? '');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $reviewId  = (int) ($_POST['review_id'] ?? 0);
        $newStatus = ($reviewId > 0) ? toggleAdminReviewStatus($reviewId) : null;

        if ($newStatus === null) {
            setFlash('danger', 'Không tìm thấy đánh giá.');
        } else {
            setFlash('success', $newStatus === '1' ? 'Đã hiển thị lại đánh giá.' : 'Đã ẩn đánh giá khỏi trang sản phẩm.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Xóa vĩnh viễn 1 đánh giá (/admin/reviews/delete)
     */
    public function delete()
    {
        $redirectUrl = $this->buildReturnUrl($_POST['return_query'] ?? '');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $reviewId = (int) ($_POST['review_id'] ?? 0);
        if ($reviewId <= 0 || !getAdminReviewById($reviewId)) {
            setFlash('danger', 'Không tìm thấy đánh giá.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (deleteAdminReview($reviewId)) {
            setFlash('success', 'Đã xóa đánh giá thành công!');
        } else {
            setFlash('danger', 'Không thể xóa đánh giá.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Admin chỉnh sửa / kiểm duyệt nội dung câu trả lời (/admin/reviews/reply-update)
     */
    public function updateReply()
    {
        $redirectUrl = $this->buildReturnUrl($_POST['return_query'] ?? '');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $reviewId     = (int) ($_POST['review_id'] ?? 0);
        $replyContent = trim((string) ($_POST['reply_content'] ?? ''));
        $len          = mb_strlen($replyContent, 'UTF-8');

        if ($reviewId <= 0 || !getAdminReviewById($reviewId)) {
            setFlash('danger', 'Không tìm thấy đánh giá.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if ($len < 5 || $len > 1000) {
            setFlash('danger', 'Nội dung câu trả lời phải từ 5 đến 1000 ký tự.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $currentUser = viewGetUser();
        $adminId     = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        if (updateAdminReviewReply($reviewId, $replyContent, $adminId)) {
            setFlash('success', 'Đã cập nhật nội dung câu trả lời đánh giá!');
        } else {
            setFlash('danger', 'Không thể cập nhật câu trả lời.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Admin xóa câu trả lời đánh giá để kiểm duyệt (/admin/reviews/reply-delete)
     */
    public function deleteReply()
    {
        $redirectUrl = $this->buildReturnUrl($_POST['return_query'] ?? '');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $reviewId = (int) ($_POST['review_id'] ?? 0);
        if ($reviewId <= 0 || !getAdminReviewById($reviewId)) {
            setFlash('danger', 'Không tìm thấy đánh giá.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if (deleteAdminReviewReply($reviewId)) {
            setFlash('success', 'Đã xóa câu trả lời đánh giá thành công!');
        } else {
            setFlash('warning', 'Đánh giá này chưa có câu trả lời để xóa.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }
}
