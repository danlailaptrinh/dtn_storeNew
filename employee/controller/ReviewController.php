<?php
/**
 * Controller Trả lời đánh giá khách hàng phía Nhân viên (Employee)
 */
include_once __DIR__ . '/../model/Review.php';

class ReviewController
{
    /**
     * Hiển thị danh sách đánh giá thuộc các đơn đã giao thành công do nhân viên phụ trách cuối cùng
     */
    public function index()
    {
        $currentUser = viewGetUser();
        $employeeId  = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);

        $replyStatus = trim((string) ($_GET['reply_status'] ?? ''));
        if (!in_array($replyStatus, ['', 'unreplied', 'replied'], true)) {
            $replyStatus = '';
        }

        $filters = [
            'keyword'      => trim((string) ($_GET['keyword'] ?? '')),
            'reply_status' => $replyStatus,
        ];

        $limit       = 10;
        $totalItems  = countEmployeeOrderReviews($employeeId, $filters['keyword'], $filters['reply_status']);
        $totalPages  = max(1, (int) ceil($totalItems / $limit));
        $currentPage = max(1, (int) ($_GET['page'] ?? 1));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $limit;

        $reviews    = getEmployeeOrderReviews($employeeId, $filters['keyword'], $filters['reply_status'], $limit, $offset);
        $pageTitle  = 'Đánh giá khách hàng | ' . APP_NAME;
        $activeMenu = 'reviews';

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/reviews/index.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Tạo đường dẫn quay lại sau khi nhân viên trả lời/xóa phản hồi
     */
    private function resolveRedirectUrl()
    {
        $redirectOrderId = (int) ($_POST['redirect_order_id'] ?? 0);
        if ($redirectOrderId > 0) {
            return viewUrl('/employee/orders/' . $redirectOrderId);
        }

        return viewUrl('/employee/reviews');
    }

    /**
     * Nhân viên gửi hoặc cập nhật câu trả lời cho đánh giá (/employee/reviews/reply)
     */
    public function reply()
    {
        $redirectUrl = $this->resolveRedirectUrl();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $currentUser  = viewGetUser();
        $employeeId   = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);
        $reviewId     = (int) ($_POST['review_id'] ?? 0);
        $replyContent = trim((string) ($_POST['reply_content'] ?? ''));

        if ($reviewId <= 0) {
            setFlash('danger', 'Đánh giá không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $result = saveReviewReplyByEmployee($reviewId, $employeeId, $replyContent);
        setFlash($result['success'] ? 'success' : 'danger', $result['message']);

        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * Nhân viên xóa câu trả lời của chính mình (/employee/reviews/reply-delete)
     */
    public function deleteReply()
    {
        $redirectUrl = $this->resolveRedirectUrl();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Yêu cầu không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $currentUser = viewGetUser();
        $employeeId  = (int) ($currentUser['user_id'] ?? $currentUser['id'] ?? 0);
        $reviewId    = (int) ($_POST['review_id'] ?? 0);

        if ($reviewId <= 0) {
            setFlash('danger', 'Đánh giá không hợp lệ.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $result = deleteReviewReplyByEmployee($reviewId, $employeeId);
        setFlash($result['success'] ? 'success' : 'danger', $result['message']);

        header('Location: ' . $redirectUrl);
        exit;
    }
}
