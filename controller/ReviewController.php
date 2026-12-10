<?php
/**
 * Controller Đánh giá sản phẩm phía Khách hàng (Client)
 */
include_once __DIR__ . '/../model/Product.php';
include_once __DIR__ . '/../model/Review.php';

class ReviewController
{
    /**
     * Xử lý gửi đánh giá sản phẩm (/product/{slug}/review)
     */
    public function store($slugOrId)
    {
        requireClientLogin();

        $product = getProductDetail($slugOrId);
        if (!$product) {
            http_response_code(404);
            include APP_PATH . '/errors/404.php';
            return;
        }

        $productId  = (int) $product['id'];
        $productUrl = viewUrl('/product/' . $product['slug']) . '#reviews';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Location: ' . $productUrl);
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            setFlash('danger', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            header('Location: ' . $productUrl);
            exit;
        }

        $sessionUser = viewGetUser();
        $userId      = (int) ($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);

        // Kiểm tra khách hàng đã đánh giá sản phẩm này trước đó chưa
        if (getUserReviewForProduct($userId, $productId)) {
            setFlash('warning', 'Bạn đã gửi đánh giá cho sản phẩm này rồi.');
            header('Location: ' . $productUrl);
            exit;
        }

        // Kiểm tra khách hàng đã mua và nhận hàng thành công sản phẩm này chưa
        $orderDetailId = findDeliveredOrderDetailForReview($userId, $productId);
        if ($orderDetailId === null) {
            setFlash('danger', 'Chỉ khách hàng đã mua và có đơn hàng ở trạng thái Đã giao hàng mới có thể gửi đánh giá.');
            header('Location: ' . $productUrl);
            exit;
        }

        // Kiểm tra số sao và nội dung đánh giá
        $rating  = (int) ($_POST['rating'] ?? 0);
        $comment = trim((string) ($_POST['comment'] ?? ''));

        if ($rating < 1 || $rating > 5) {
            setFlash('danger', 'Vui lòng chọn số sao từ 1 đến 5.');
            header('Location: ' . $productUrl);
            exit;
        }

        $commentLen = mb_strlen($comment, 'UTF-8');
        if ($commentLen < 5 || $commentLen > 1000) {
            setFlash('danger', 'Nội dung đánh giá phải từ 5 đến 1000 ký tự.');
            header('Location: ' . $productUrl);
            exit;
        }

        try {
            createReview($userId, $productId, $orderDetailId, $rating, $comment);
            setFlash('success', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
        } catch (PDOException $e) {
            error_log('Lỗi lưu đánh giá: ' . $e->getMessage());
            setFlash('danger', 'Không thể gửi đánh giá lúc này. Vui lòng thử lại.');
        }

        header('Location: ' . $productUrl);
        exit;
    }
}
