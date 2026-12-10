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
     * Ẩn hoặc hiện lại 1 đánh giá (/admin/reviews/toggle-status)
     */
    public function toggleStatus()
    {
        $returnQuery = trim((string) ($_POST['return_query'] ?? ''));
        $redirectUrl = viewUrl('/admin/reviews' . ($returnQuery !== '' ? '?' . $returnQuery : ''));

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
        $returnQuery = trim((string) ($_POST['return_query'] ?? ''));
        $redirectUrl = viewUrl('/admin/reviews' . ($returnQuery !== '' ? '?' . $returnQuery : ''));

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

        deleteAdminReview($reviewId);
        setFlash('success', 'Đã xóa đánh giá thành công!');

        header('Location: ' . $redirectUrl);
        exit;
    }
}
